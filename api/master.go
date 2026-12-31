// Data induk (barang, gudang, supplier) dan pengguna.
package main

import (
	"fmt"
	"net/http"
	"strconv"
	"strings"
)

type resource struct {
	path, table, code string
	columns           string   // kolom untuk ditampilkan
	required          []string // teks wajib
	optional          []string // teks boleh kosong
	extra             string   // kolom angka, atau ""
	stockColumn       string   // kolom di stock_balances, atau ""
}

var masterData = []resource{
	{path: "items", table: "items", code: "sku",
		columns:  "id,sku,name,kind,unit,min_stock::float8 as min_stock,is_active",
		required: []string{"sku", "name", "kind", "unit"}, extra: "min_stock", stockColumn: "item_id"},
	{path: "warehouses", table: "warehouses", code: "code",
		columns:  "id,code,name,address,is_active",
		required: []string{"code", "name"}, optional: []string{"address"}, stockColumn: "warehouse_id"},
	{path: "suppliers", table: "suppliers", code: "code",
		columns:  "id,code,name,contact,phone,address,is_active",
		required: []string{"code", "name"}, optional: []string{"contact", "phone", "address"}},
}

func (s *server) list(res resource) handler {
	return func(_ http.ResponseWriter, r *http.Request, _ user) (any, error) {
		q := r.URL.Query()
		sql := fmt.Sprintf(`select %s from %s where (name ilike $1 or %s ilike $1)`, res.columns, res.table, res.code)
		if q.Get("active") == "1" {
			sql += " and is_active"
		}
		return rows(r.Context(), s.db, sql+" order by is_active desc, "+res.code, "%"+q.Get("q")+"%")
	}
}

func (s *server) get(res resource) handler {
	return func(_ http.ResponseWriter, r *http.Request, _ user) (any, error) {
		id, err := pathID(r)
		if err != nil {
			return nil, err
		}
		return one(r.Context(), s.db, fmt.Sprintf(`select %s from %s where id=$1`, res.columns, res.table), id)
	}
}

func (s *server) save(res resource) handler {
	return func(w http.ResponseWriter, r *http.Request, _ user) (any, error) {
		var in map[string]any
		if err := decode(w, r, &in); err != nil {
			return nil, err
		}
		var cols []string
		var args []any
		add := func(c string, v any) { cols = append(cols, c); args = append(args, v) }
		text := func(k string) string { v, _ := in[k].(string); return strings.TrimSpace(v) }

		for _, f := range res.required {
			if text(f) == "" {
				return nil, bad("Kolom bertanda wajib harus diisi.")
			}
			add(f, text(f))
		}
		for _, f := range res.optional {
			add(f, text(f))
		}
		if res.extra != "" {
			n, _ := in[res.extra].(float64)
			if n < 0 {
				return nil, bad("Stok minimum tidak boleh negatif.")
			}
			add(res.extra, n)
		}
		active, ok := in["is_active"].(bool)
		add("is_active", active || !ok)

		ctx := r.Context()
		if r.PathValue("id") == "" {
			marks := make([]string, len(args))
			for i := range args {
				marks[i] = "$" + strconv.Itoa(i+1)
			}
			return one(ctx, s.db, fmt.Sprintf(`insert into %s (%s) values (%s) returning id`,
				res.table, strings.Join(cols, ","), strings.Join(marks, ",")), args...)
		}

		id, err := pathID(r)
		if err != nil {
			return nil, err
		}
		if ok && !active && res.stockColumn != "" {
			var has bool
			err := s.db.QueryRow(ctx, fmt.Sprintf(`select exists(select 1 from stock_balances where %s=$1 and qty>0)`, res.stockColumn), id).Scan(&has)
			if err != nil {
				return nil, err
			}
			if has {
				return nil, bad("Masih ada stok. Keluarkan atau pindahkan dulu sebelum menonaktifkan.")
			}
		}
		set := make([]string, len(cols))
		for i, c := range cols {
			set[i] = fmt.Sprintf("%s=$%d", c, i+1)
		}
		args = append(args, id)
		return one(ctx, s.db, fmt.Sprintf(`update %s set %s where id=$%d returning id`,
			res.table, strings.Join(set, ","), len(args)), args...)
	}
}

func (s *server) listUsers(_ http.ResponseWriter, r *http.Request, _ user) (any, error) {
	return rows(r.Context(), s.db, `select id,name,email,role,is_active from users order by is_active desc, name`)
}

func (s *server) saveUser(w http.ResponseWriter, r *http.Request, me user) (any, error) {
	var in struct {
		Name, Email, Role, Password string
		IsActive                    bool `json:"is_active"`
	}
	if err := decode(w, r, &in); err != nil {
		return nil, err
	}
	in.Name, in.Email = strings.TrimSpace(in.Name), strings.ToLower(strings.TrimSpace(in.Email))
	if in.Name == "" || !strings.Contains(in.Email, "@") {
		return nil, bad("Nama dan email wajib diisi.")
	}
	var hash string
	if in.Password != "" || r.PathValue("id") == "" {
		var err error
		if hash, err = hashPassword(in.Password); err != nil {
			return nil, err
		}
	}
	if r.PathValue("id") == "" {
		return one(r.Context(), s.db, `insert into users (name,email,role,password_hash,is_active)
			values ($1,$2,$3,$4,$5) returning id`, in.Name, in.Email, in.Role, hash, in.IsActive)
	}
	id, err := pathID(r)
	if err != nil {
		return nil, err
	}
	if id == me.ID && (!in.IsActive || in.Role != "admin") {
		return nil, bad("Anda tidak bisa menonaktifkan atau menurunkan peran akun sendiri.")
	}
	return one(r.Context(), s.db, `update users set name=$1,email=$2,role=$3,is_active=$4,
		password_hash=coalesce(nullif($5,''),password_hash) where id=$6 returning id`,
		in.Name, in.Email, in.Role, in.IsActive, hash, id)
}
