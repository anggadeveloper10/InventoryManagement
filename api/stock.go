// Transaksi stok, kartu stok, dan ringkasan.
package main

import (
	"cmp"
	"context"
	"net/http"
	"slices"
	"strconv"
	"strings"
	"time"

	"github.com/jackc/pgx/v5"
)

var reasons = map[string]map[string]bool{ // true = hanya admin/manajer
	"masuk":    {"hasil_produksi": false, "pembelian_langsung": false, "retur": false, "stok_awal": true, "penyesuaian_tambah": true},
	"keluar":   {"pemakaian_produksi": false, "penjualan": false, "rusak": false, "penyesuaian_kurang": true},
	"transfer": {"pindah": false},
}

type line struct {
	ItemID int64   `json:"item_id"`
	Qty    float64 `json:"qty"`
}

type document struct {
	Kind        string `json:"kind"`
	Reason      string `json:"reason"`
	WarehouseID int64  `json:"warehouse_id"`
	ToID        int64  `json:"to_warehouse_id"`
	Note        string `json:"note"`
	Lines       []line `json:"lines"`
	poID        *int64
}

func checkLines(lines []line) error {
	if len(lines) == 0 || len(lines) > 200 {
		return bad("Isi minimal satu barang (maksimal 200).")
	}
	seen := map[int64]bool{}
	for _, l := range lines {
		if l.ItemID <= 0 || l.Qty < 0.001 {
			return bad("Setiap baris perlu barang dan jumlah lebih dari 0.")
		}
		if seen[l.ItemID] {
			return bad("Barang yang sama diisi dua kali. Gabungkan jumlahnya.")
		}
		seen[l.ItemID] = true
	}
	return nil
}

// post menyimpan dokumen beserta pergerakan stoknya dalam satu transaksi DB.
func post(ctx context.Context, tx pgx.Tx, d document, userID int64) (int64, error) {
	prefix := map[string]string{"masuk": "BM", "keluar": "BK", "transfer": "TR"}[d.Kind]
	var to *int64
	warehouses := []int64{d.WarehouseID}
	if d.Kind == "transfer" {
		if d.ToID == 0 || d.ToID == d.WarehouseID {
			return 0, bad("Pilih gudang tujuan yang berbeda dari gudang asal.")
		}
		to = &d.ToID
		warehouses = append(warehouses, d.ToID)
	}
	for _, w := range warehouses {
		var ok bool
		if err := tx.QueryRow(ctx, `select exists(select 1 from warehouses where id=$1 and is_active)`, w).Scan(&ok); err != nil {
			return 0, err
		}
		if !ok {
			return 0, bad("Pilih gudang yang masih aktif.")
		}
	}

	var id int64
	err := tx.QueryRow(ctx, `insert into transactions (number,kind,reason,warehouse_id,to_warehouse_id,po_id,note,created_by)
		values ($1||'-'||to_char(now(),'YYYY')||'-'||lpad(nextval('doc_number_seq')::text,6,'0'),$2,$3,$4,$5,$6,$7,$8) returning id`,
		prefix, d.Kind, d.Reason, d.WarehouseID, to, d.poID, strings.TrimSpace(d.Note), userID).Scan(&id)
	if err != nil {
		return 0, err
	}

	type move struct {
		item, warehouse int64
		qty             float64
	}
	var moves []move
	for _, l := range d.Lines {
		var ok bool
		if err := tx.QueryRow(ctx, `select exists(select 1 from items where id=$1 and is_active)`, l.ItemID).Scan(&ok); err != nil {
			return 0, err
		}
		if !ok {
			return 0, bad("Ada barang yang tidak ditemukan atau sudah nonaktif.")
		}
		if d.Kind == "masuk" {
			moves = append(moves, move{l.ItemID, d.WarehouseID, l.Qty})
			continue
		}
		moves = append(moves, move{l.ItemID, d.WarehouseID, -l.Qty})
		if d.Kind == "transfer" {
			moves = append(moves, move{l.ItemID, d.ToID, l.Qty})
		}
	}
	// Urutan tetap mencegah deadlock antar transaksi yang bersamaan.
	slices.SortFunc(moves, func(a, b move) int {
		return cmp.Or(cmp.Compare(a.item, b.item), cmp.Compare(a.warehouse, b.warehouse))
	})
	for _, m := range moves {
		if _, err := tx.Exec(ctx, `insert into movements (transaction_id,item_id,warehouse_id,qty) values ($1,$2,$3,$4)`,
			id, m.item, m.warehouse, m.qty); err != nil {
			return 0, err
		}
	}
	return id, nil
}

func (s *server) createTransaction(w http.ResponseWriter, r *http.Request, u user) (any, error) {
	var d document
	if err := decode(w, r, &d); err != nil {
		return nil, err
	}
	restricted, ok := reasons[d.Kind][d.Reason]
	if !ok {
		return nil, bad("Pilih jenis dan keperluan transaksi.")
	}
	if restricted && !u.is("admin", "manajer") {
		return nil, apiError{403, "Stok awal dan penyesuaian hanya boleh dilakukan manajer atau admin."}
	}
	if err := checkLines(d.Lines); err != nil {
		return nil, err
	}
	tx, err := s.db.Begin(r.Context())
	if err != nil {
		return nil, err
	}
	defer tx.Rollback(r.Context())
	id, err := post(r.Context(), tx, d, u.ID)
	if err != nil {
		return nil, err
	}
	return map[string]int64{"id": id}, tx.Commit(r.Context())
}

const trxSelect = `select t.id,t.number,t.kind,t.reason,t.note,w.name as warehouse,
	coalesce(w2.name,'') as to_warehouse,u.name as created_by,
	to_char(t.created_at at time zone $1,'DD/MM/YYYY HH24:MI') as created_at,
	(select count(distinct m.item_id) from movements m where m.transaction_id=t.id) as item_count
	from transactions t join warehouses w on w.id=t.warehouse_id
	left join warehouses w2 on w2.id=t.to_warehouse_id join users u on u.id=t.created_by`

func (s *server) listTransactions(_ http.ResponseWriter, r *http.Request, _ user) (any, error) {
	page, _ := strconv.Atoi(r.URL.Query().Get("page"))
	page = max(page, 1)
	out, err := rows(r.Context(), s.db, trxSelect+` where ($2='' or t.kind=$2) order by t.id desc limit 26 offset $3`,
		s.tz, r.URL.Query().Get("kind"), (page-1)*25)
	if err != nil {
		return nil, err
	}
	more := len(out) > 25
	return map[string]any{"data": out[:min(len(out), 25)], "page": page, "more": more}, nil
}

func (s *server) getTransaction(_ http.ResponseWriter, r *http.Request, _ user) (any, error) {
	id, err := pathID(r)
	if err != nil {
		return nil, err
	}
	doc, err := one(r.Context(), s.db, trxSelect+` where t.id=$2`, s.tz, id)
	if err != nil {
		return nil, err
	}
	doc["lines"], err = rows(r.Context(), s.db, `select i.sku,i.name,i.unit,abs(m.qty)::float8 as qty
		from movements m join items i on i.id=m.item_id join transactions t on t.id=m.transaction_id
		where m.transaction_id=$1 and (t.kind<>'transfer' or m.qty>0) order by i.sku`, id)
	return doc, err
}

// stock: saldo per barang, total atau untuk satu gudang.
// Stok minimum dibandingkan dengan total seluruh gudang.
func (s *server) stock(_ http.ResponseWriter, r *http.Request, _ user) (any, error) {
	q := r.URL.Query()
	wh, _ := strconv.ParseInt(q.Get("warehouse_id"), 10, 64)
	sql := `select * from (select i.id,i.sku,i.name,i.kind,i.unit,i.min_stock::float8 as min_stock,
		coalesce(sum(b.qty) filter (where $1=0 or b.warehouse_id=$1),0)::float8 as qty,
		coalesce(sum(b.qty),0)::float8 as total
		from items i left join stock_balances b on b.item_id=i.id
		where i.is_active and (i.name ilike $2 or i.sku ilike $2) and ($3='' or i.kind=$3)
		group by i.id) x`
	if q.Get("low") == "1" {
		sql += ` where total<=min_stock and min_stock>0`
	}
	return rows(r.Context(), s.db, sql+` order by sku`, wh, "%"+q.Get("q")+"%", q.Get("kind"))
}

const moveSelect = `select t.id as transaction_id,t.number,t.kind,t.reason,i.sku,i.name,i.unit,w.name as warehouse,
	m.qty::float8 as qty,m.balance_after::float8 as balance,u.name as created_by,
	to_char(m.created_at at time zone $1,'DD/MM/YYYY HH24:MI') as created_at
	from movements m join transactions t on t.id=m.transaction_id join items i on i.id=m.item_id
	join warehouses w on w.id=m.warehouse_id join users u on u.id=t.created_by`

func (s *server) stockCard(_ http.ResponseWriter, r *http.Request, _ user) (any, error) {
	id, err := pathID(r)
	if err != nil {
		return nil, err
	}
	item, err := one(r.Context(), s.db, `select id,sku,name,kind,unit,min_stock::float8 as min_stock,is_active,
		(select coalesce(sum(qty),0)::float8 from stock_balances where item_id=items.id) as total
		from items where id=$1`, id)
	if err != nil {
		return nil, err
	}
	item["warehouses"], err = rows(r.Context(), s.db, `select w.name,b.qty::float8 as qty from stock_balances b
		join warehouses w on w.id=b.warehouse_id where b.item_id=$1 and b.qty>0 order by w.name`, id)
	if err != nil {
		return nil, err
	}
	item["movements"], err = rows(r.Context(), s.db, moveSelect+` where m.item_id=$2 order by m.id desc limit 100`, s.tz, id)
	return item, err
}

func (s *server) movements(_ http.ResponseWriter, r *http.Request, _ user) (any, error) {
	from, to := r.URL.Query().Get("from"), r.URL.Query().Get("to")
	a, err1 := time.Parse(time.DateOnly, from)
	b, err2 := time.Parse(time.DateOnly, to)
	if err1 != nil || err2 != nil || b.Before(a) || b.Sub(a) > 366*24*time.Hour {
		return nil, bad("Pilih rentang tanggal yang benar, paling lama satu tahun.")
	}
	return rows(r.Context(), s.db, moveSelect+` where m.created_at >= ($2::date)::timestamp at time zone $1
		and m.created_at < ($3::date + 1)::timestamp at time zone $1 order by m.id`, s.tz, from, to)
}

func (s *server) dashboard(_ http.ResponseWriter, r *http.Request, _ user) (any, error) {
	ctx := r.Context()
	low, err := rows(ctx, s.db, `select i.id,i.sku,i.name,i.kind,i.unit,i.min_stock::float8 as min_stock,
		coalesce(sum(b.qty),0)::float8 as qty from items i left join stock_balances b on b.item_id=i.id
		where i.is_active and i.min_stock>0 group by i.id
		having coalesce(sum(b.qty),0)<=i.min_stock
		order by coalesce(sum(b.qty),0)/i.min_stock, i.sku limit 8`)
	if err != nil {
		return nil, err
	}
	pos, err := rows(ctx, s.db, poSelect+` where p.status in ('dipesan','sebagian') order by p.id limit 5`, s.tz)
	if err != nil {
		return nil, err
	}
	recent, err := rows(ctx, s.db, trxSelect+` order by t.id desc limit 6`, s.tz)
	if err != nil {
		return nil, err
	}
	counts, err := one(ctx, s.db, `select (select count(*) from items where is_active) as items,
		(select count(*) from warehouses where is_active) as warehouses`)
	return map[string]any{"low": low, "orders": pos, "recent": recent, "counts": counts}, err
}
