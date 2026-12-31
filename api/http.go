package main

import (
	"context"
	"encoding/json"
	"errors"
	"log"
	"net/http"
	"strconv"

	"github.com/jackc/pgx/v5"
	"github.com/jackc/pgx/v5/pgconn"
)

type apiError struct {
	status int
	msg    string
}

func (e apiError) Error() string { return e.msg }

func bad(msg string) error { return apiError{http.StatusUnprocessableEntity, msg} }

var errNotFound = apiError{http.StatusNotFound, "Data tidak ditemukan."}

type handler func(w http.ResponseWriter, r *http.Request, u user) (any, error)

func (s *server) routes() http.Handler {
	mux := http.NewServeMux()
	public := func(pattern string, h handler) {
		mux.HandleFunc(pattern, func(w http.ResponseWriter, r *http.Request) {
			data, err := h(w, r, user{})
			respond(w, data, err)
		})
	}
	auth := func(pattern string, h handler, roles ...string) {
		mux.HandleFunc(pattern, func(w http.ResponseWriter, r *http.Request) {
			u, err := s.authenticate(r)
			if err == nil && len(roles) > 0 && !u.is(roles...) {
				err = apiError{http.StatusForbidden, "Peran Anda tidak punya akses untuk tindakan ini."}
			}
			if err != nil {
				respond(w, nil, err)
				return
			}
			data, err := h(w, r, u)
			respond(w, data, err)
		})
	}
	const admin, manager = "admin", "manajer"

	public("POST /api/login", s.login)
	auth("GET /api/me", func(_ http.ResponseWriter, _ *http.Request, u user) (any, error) { return u, nil })
	auth("PUT /api/me/password", s.changePassword)

	for _, res := range masterData {
		auth("GET /api/"+res.path, s.list(res))
		auth("GET /api/"+res.path+"/{id}", s.get(res))
		auth("POST /api/"+res.path, s.save(res), admin, manager)
		auth("PUT /api/"+res.path+"/{id}", s.save(res), admin, manager)
	}

	auth("GET /api/users", s.listUsers, admin)
	auth("POST /api/users", s.saveUser, admin)
	auth("PUT /api/users/{id}", s.saveUser, admin)

	auth("GET /api/dashboard", s.dashboard)
	auth("GET /api/stock", s.stock)
	auth("GET /api/items/{id}/card", s.stockCard)
	auth("GET /api/movements", s.movements)
	auth("GET /api/transactions", s.listTransactions)
	auth("GET /api/transactions/{id}", s.getTransaction)
	auth("POST /api/transactions", s.createTransaction)

	auth("GET /api/purchase-orders", s.listPO)
	auth("GET /api/purchase-orders/{id}", s.getPO)
	auth("POST /api/purchase-orders", s.createPO, admin, manager)
	auth("POST /api/purchase-orders/{id}/order", s.setPOStatus("dipesan"), admin, manager)
	auth("POST /api/purchase-orders/{id}/cancel", s.setPOStatus("batal"), admin, manager)
	auth("POST /api/purchase-orders/{id}/receive", s.receivePO)
	return mux
}

func respond(w http.ResponseWriter, data any, err error) {
	w.Header().Set("Content-Type", "application/json")
	if err != nil {
		status, msg := classify(err)
		if status == http.StatusInternalServerError {
			log.Println("error:", err)
		}
		w.WriteHeader(status)
		data = map[string]string{"error": msg}
	}
	json.NewEncoder(w).Encode(data)
}

// classify mengubah error database menjadi pesan yang bisa dipahami pengguna.
func classify(err error) (int, string) {
	var ae apiError
	if errors.As(err, &ae) {
		return ae.status, ae.msg
	}
	if errors.Is(err, pgx.ErrNoRows) {
		return errNotFound.status, errNotFound.msg
	}
	var pe *pgconn.PgError
	if errors.As(err, &pe) {
		switch pe.Code {
		case "P0001":
			return 422, pe.Message
		case "23505":
			return 422, "Kode atau email tersebut sudah dipakai."
		case "23503":
			return 422, "Data yang dipilih tidak ditemukan."
		case "23514", "22003", "22P02":
			return 422, "Ada nilai yang tidak valid. Periksa angka dan pilihan Anda."
		}
	}
	return 500, "Terjadi gangguan di server. Coba lagi sebentar."
}

func decode(w http.ResponseWriter, r *http.Request, v any) error {
	r.Body = http.MaxBytesReader(w, r.Body, 1<<20)
	if err := json.NewDecoder(r.Body).Decode(v); err != nil {
		return bad("Isian tidak bisa dibaca.")
	}
	return nil
}

func pathID(r *http.Request) (int64, error) {
	id, err := strconv.ParseInt(r.PathValue("id"), 10, 64)
	if err != nil {
		return 0, errNotFound
	}
	return id, nil
}

type querier interface {
	Query(ctx context.Context, sql string, args ...any) (pgx.Rows, error)
}

func rows(ctx context.Context, q querier, sql string, args ...any) ([]map[string]any, error) {
	r, err := q.Query(ctx, sql, args...)
	if err != nil {
		return nil, err
	}
	out, err := pgx.CollectRows(r, pgx.RowToMap)
	if out == nil {
		out = []map[string]any{}
	}
	return out, err
}

func one(ctx context.Context, q querier, sql string, args ...any) (map[string]any, error) {
	out, err := rows(ctx, q, sql, args...)
	if err != nil {
		return nil, err
	}
	if len(out) == 0 {
		return nil, errNotFound
	}
	return out[0], nil
}
