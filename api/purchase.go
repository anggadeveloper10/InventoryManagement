// Purchase order: draf -> dipesan -> sebagian -> selesai.
package main

import (
	"net/http"
	"strings"
)

const poSelect = `select p.id,p.number,p.status,p.note,p.supplier_id,p.warehouse_id,
	s.name as supplier,w.name as warehouse,u.name as created_by,
	to_char(p.created_at at time zone $1,'DD/MM/YYYY') as created_at,
	(select coalesce(sum(qty*price),0)::float8 from purchase_order_lines l where l.po_id=p.id) as total
	from purchase_orders p join suppliers s on s.id=p.supplier_id
	join warehouses w on w.id=p.warehouse_id join users u on u.id=p.created_by`

func (s *server) listPO(_ http.ResponseWriter, r *http.Request, _ user) (any, error) {
	return rows(r.Context(), s.db, poSelect+` where ($2='' or p.status=$2) order by p.id desc limit 200`,
		s.tz, r.URL.Query().Get("status"))
}

func (s *server) getPO(_ http.ResponseWriter, r *http.Request, _ user) (any, error) {
	id, err := pathID(r)
	if err != nil {
		return nil, err
	}
	po, err := one(r.Context(), s.db, poSelect+` where p.id=$2`, s.tz, id)
	if err != nil {
		return nil, err
	}
	po["lines"], err = rows(r.Context(), s.db, `select l.item_id,i.sku,i.name,i.unit,l.qty::float8 as qty,
		l.price::float8 as price,l.qty_received::float8 as qty_received,(l.qty-l.qty_received)::float8 as remaining
		from purchase_order_lines l join items i on i.id=l.item_id where l.po_id=$1 order by i.sku`, id)
	return po, err
}

func (s *server) createPO(w http.ResponseWriter, r *http.Request, u user) (any, error) {
	var in struct {
		SupplierID  int64  `json:"supplier_id"`
		WarehouseID int64  `json:"warehouse_id"`
		Note        string `json:"note"`
		Lines       []struct {
			line
			Price float64 `json:"price"`
		} `json:"lines"`
	}
	if err := decode(w, r, &in); err != nil {
		return nil, err
	}
	var plain []line
	for _, l := range in.Lines {
		if l.Price < 0 {
			return nil, bad("Harga tidak boleh negatif.")
		}
		plain = append(plain, l.line)
	}
	if err := checkLines(plain); err != nil {
		return nil, err
	}
	ctx := r.Context()
	tx, err := s.db.Begin(ctx)
	if err != nil {
		return nil, err
	}
	defer tx.Rollback(ctx)
	var ok bool
	if err := tx.QueryRow(ctx, `select exists(select 1 from suppliers where id=$1 and is_active)
		and exists(select 1 from warehouses where id=$2 and is_active)`, in.SupplierID, in.WarehouseID).Scan(&ok); err != nil {
		return nil, err
	}
	if !ok {
		return nil, bad("Pilih supplier dan gudang tujuan.")
	}
	var id int64
	err = tx.QueryRow(ctx, `insert into purchase_orders (number,supplier_id,warehouse_id,note,created_by)
		values ('PO-'||to_char(now(),'YYYY')||'-'||lpad(nextval('doc_number_seq')::text,6,'0'),$1,$2,$3,$4) returning id`,
		in.SupplierID, in.WarehouseID, strings.TrimSpace(in.Note), u.ID).Scan(&id)
	if err != nil {
		return nil, err
	}
	for _, l := range in.Lines {
		if _, err := tx.Exec(ctx, `insert into purchase_order_lines (po_id,item_id,qty,price) values ($1,$2,$3,$4)`,
			id, l.ItemID, l.Qty, l.Price); err != nil {
			return nil, err
		}
	}
	return map[string]int64{"id": id}, tx.Commit(ctx)
}

func (s *server) setPOStatus(to string) handler {
	// Yang sudah menerima barang tidak bisa dibatalkan.
	from := map[string]string{"dipesan": "{draf}", "batal": "{draf,dipesan}"}[to]
	return func(_ http.ResponseWriter, r *http.Request, _ user) (any, error) {
		id, err := pathID(r)
		if err != nil {
			return nil, err
		}
		tag, err := s.db.Exec(r.Context(), `update purchase_orders set status=$1 where id=$2 and status=any($3::text[])`, to, id, from)
		if err == nil && tag.RowsAffected() == 0 {
			err = bad("Status PO sudah berubah. Muat ulang halaman.")
		}
		return map[string]bool{"ok": true}, err
	}
}

func (s *server) receivePO(w http.ResponseWriter, r *http.Request, u user) (any, error) {
	id, err := pathID(r)
	if err != nil {
		return nil, err
	}
	var in struct {
		Note  string `json:"note"`
		Lines []line `json:"lines"`
	}
	if err := decode(w, r, &in); err != nil {
		return nil, err
	}
	if err := checkLines(in.Lines); err != nil {
		return nil, err
	}
	ctx := r.Context()
	tx, err := s.db.Begin(ctx)
	if err != nil {
		return nil, err
	}
	defer tx.Rollback(ctx)

	var status string
	var warehouse int64
	if err := tx.QueryRow(ctx, `select status,warehouse_id from purchase_orders where id=$1 for update`, id).
		Scan(&status, &warehouse); err != nil {
		return nil, err
	}
	if status != "dipesan" && status != "sebagian" {
		return nil, bad("PO ini tidak sedang menunggu barang.")
	}
	for _, l := range in.Lines {
		tag, err := tx.Exec(ctx, `update purchase_order_lines set qty_received=qty_received+$3::numeric(14,3)
			where po_id=$1 and item_id=$2 and qty_received+$3::numeric(14,3)<=qty`, id, l.ItemID, l.Qty)
		if err != nil {
			return nil, err
		}
		if tag.RowsAffected() == 0 {
			return nil, bad("Jumlah diterima melebihi sisa pesanan.")
		}
	}
	trx, err := post(ctx, tx, document{Kind: "masuk", Reason: "pembelian", WarehouseID: warehouse,
		Note: in.Note, Lines: in.Lines, poID: &id}, u.ID)
	if err != nil {
		return nil, err
	}
	if _, err := tx.Exec(ctx, `update purchase_orders set status=case when exists(
		select 1 from purchase_order_lines where po_id=$1 and qty_received<qty)
		then 'sebagian' else 'selesai' end where id=$1`, id); err != nil {
		return nil, err
	}
	return map[string]int64{"id": trx}, tx.Commit(ctx)
}
