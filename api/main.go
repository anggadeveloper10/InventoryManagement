// API inventory: seluruh aturan stok ada di sini dan di database.
package main

import (
	"context"
	"errors"
	"fmt"
	"log"
	"net/http"
	"os"
	"strings"
	"time"

	"github.com/jackc/pgx/v5"
	"github.com/jackc/pgx/v5/pgxpool"
	"golang.org/x/crypto/bcrypt"
)

type server struct {
	db     *pgxpool.Pool
	secret []byte
	tz     string
	logins *limiter
}

func main() {
	loadEnv(".env")
	ctx := context.Background()

	cfg, err := pgxpool.ParseConfig(os.Getenv("DATABASE_URL"))
	if err != nil || os.Getenv("DATABASE_URL") == "" {
		log.Fatal("DATABASE_URL belum diisi atau tidak valid")
	}
	// Mode ini aman dipakai lewat connection pooler Supabase.
	cfg.ConnConfig.DefaultQueryExecMode = pgx.QueryExecModeExec
	cfg.ConnConfig.RuntimeParams["search_path"] = "inventory"
	cfg.MaxConns = 10
	db, err := pgxpool.NewWithConfig(ctx, cfg)
	if err != nil {
		log.Fatal(err)
	}
	defer db.Close()
	if err := db.Ping(ctx); err != nil {
		log.Fatal("tidak bisa terhubung ke database: ", err)
	}

	if len(os.Args) > 1 && os.Args[1] == "create-admin" {
		if err := createAdmin(ctx, db, os.Args[2:]); err != nil {
			log.Fatal(err)
		}
		fmt.Println("Admin dibuat.")
		return
	}
	if len(os.Args) > 1 && os.Args[1] == "reset-admin" {
		if err := resetAdmin(ctx, db, os.Args[2:]); err != nil {
			log.Fatal(err)
		}
		fmt.Println("Kata sandi admin diperbarui.")
		return
	}
	if len(os.Args) > 1 && os.Args[1] == "replace-admins" {
		if err := replaceAdmins(ctx, db, os.Args[2:]); err != nil {
			log.Fatal(err)
		}
		fmt.Println("Semua admin lama telah dihapus dan admin baru telah dibuat.")
		return
	}

	secret := os.Getenv("JWT_SECRET")
	if len(secret) < 32 {
		log.Fatal("JWT_SECRET minimal 32 karakter")
	}
	s := &server{db: db, secret: []byte(secret), tz: env("APP_TIMEZONE", "Asia/Jakarta"), logins: newLimiter()}
	srv := &http.Server{
		Addr:         env("LISTEN_ADDR", "127.0.0.1:8080"),
		Handler:      s.routes(),
		ReadTimeout:  15 * time.Second,
		WriteTimeout: 30 * time.Second,
	}
	log.Println("API berjalan di", srv.Addr)
	log.Fatal(srv.ListenAndServe())
}

func createAdmin(ctx context.Context, db *pgxpool.Pool, args []string) error {
	pass := os.Getenv("ADMIN_PASSWORD")
	if len(args) != 2 || len(pass) < 8 {
		return errors.New(`pakai: ADMIN_PASSWORD=minimal8karakter go run . create-admin "Nama" email@perusahaan.com`)
	}
	hash, err := bcrypt.GenerateFromPassword([]byte(pass), bcrypt.DefaultCost)
	if err != nil {
		return err
	}
	_, err = db.Exec(ctx, `insert into users (name,email,password_hash,role) values ($1,$2,$3,'admin')`,
		args[0], strings.ToLower(args[1]), string(hash))
	return err
}

func resetAdmin(ctx context.Context, db *pgxpool.Pool, args []string) error {
	pass := os.Getenv("ADMIN_PASSWORD")
	if len(args) != 1 || len(pass) < 8 {
		return errors.New(`pakai: ADMIN_PASSWORD=minimal8karakter go run . reset-admin email@perusahaan.com`)
	}
	hash, err := bcrypt.GenerateFromPassword([]byte(pass), bcrypt.DefaultCost)
	if err != nil {
		return err
	}
	result, err := db.Exec(ctx,
		`update users set password_hash=$1, is_active=true where email=$2 and role='admin'`,
		string(hash), strings.ToLower(strings.TrimSpace(args[0])))
	if err != nil {
		return err
	}
	if result.RowsAffected() == 0 {
		return errors.New("akun admin dengan email tersebut tidak ditemukan")
	}
	return nil
}

func replaceAdmins(ctx context.Context, db *pgxpool.Pool, args []string) error {
	pass := os.Getenv("ADMIN_PASSWORD")
	if len(args) != 2 || len(pass) < 8 {
		return errors.New(`pakai: ADMIN_PASSWORD=minimal8karakter go run . replace-admins "Nama" email@perusahaan.com`)
	}
	hash, err := bcrypt.GenerateFromPassword([]byte(pass), bcrypt.DefaultCost)
	if err != nil {
		return err
	}

	tx, err := db.Begin(ctx)
	if err != nil {
		return err
	}
	defer tx.Rollback(ctx)

	email := strings.ToLower(strings.TrimSpace(args[1]))
	var newID int64
	err = tx.QueryRow(ctx, `
		insert into users (name,email,password_hash,role,is_active)
		values ($1,$2,$3,'admin',true)
		on conflict (email) do update set
			name=excluded.name,
			password_hash=excluded.password_hash,
			role='admin',
			is_active=true
		returning id`, args[0], email, string(hash)).Scan(&newID)
	if err != nil {
		return err
	}

	_, err = tx.Exec(ctx, `
		update purchase_orders set created_by=$1
		where created_by in (select id from users where role='admin' and id<>$1)`, newID)
	if err != nil {
		return err
	}
	_, err = tx.Exec(ctx, `
		update transactions set created_by=$1
		where created_by in (select id from users where role='admin' and id<>$1)`, newID)
	if err != nil {
		return err
	}
	_, err = tx.Exec(ctx, `delete from users where role='admin' and id<>$1`, newID)
	if err != nil {
		return err
	}
	return tx.Commit(ctx)
}

func env(key, def string) string {
	if v := os.Getenv(key); v != "" {
		return v
	}
	return def
}

func loadEnv(path string) {
	data, err := os.ReadFile(path)
	if err != nil {
		return
	}
	for _, line := range strings.Split(string(data), "\n") {
		k, v, ok := strings.Cut(strings.TrimSpace(line), "=")
		if ok && !strings.HasPrefix(k, "#") && os.Getenv(k) == "" {
			os.Setenv(k, v)
		}
	}
}
