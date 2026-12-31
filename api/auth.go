package main

import (
	"net/http"
	"slices"
	"strconv"
	"strings"
	"sync"
	"time"

	"github.com/golang-jwt/jwt/v5"
	"golang.org/x/crypto/bcrypt"
)

type user struct {
	ID    int64  `json:"id"`
	Name  string `json:"name"`
	Email string `json:"email"`
	Role  string `json:"role"`
}

func (u user) is(roles ...string) bool { return slices.Contains(roles, u.Role) }

// limiter membatasi percobaan login: 5 kali gagal per email per 5 menit.
type limiter struct {
	mu    sync.Mutex
	fails map[string][]time.Time
}

func newLimiter() *limiter { return &limiter{fails: map[string][]time.Time{}} }

func (l *limiter) blocked(key string) bool {
	l.mu.Lock()
	defer l.mu.Unlock()
	cutoff := time.Now().Add(-5 * time.Minute)
	l.fails[key] = slices.DeleteFunc(l.fails[key], func(t time.Time) bool { return t.Before(cutoff) })
	return len(l.fails[key]) >= 5
}

func (l *limiter) fail(key string) {
	l.mu.Lock()
	defer l.mu.Unlock()
	l.fails[key] = append(l.fails[key], time.Now())
}

func (s *server) login(w http.ResponseWriter, r *http.Request, _ user) (any, error) {
	var in struct{ Email, Password string }
	if err := decode(w, r, &in); err != nil {
		return nil, err
	}
	email := strings.ToLower(strings.TrimSpace(in.Email))
	if s.logins.blocked(email) {
		return nil, apiError{429, "Terlalu banyak percobaan. Coba lagi dalam 5 menit."}
	}
	var u user
	var hash string
	err := s.db.QueryRow(r.Context(),
		`select id,name,email,role,password_hash from users where email=$1 and is_active`, email).
		Scan(&u.ID, &u.Name, &u.Email, &u.Role, &hash)
	if err != nil || bcrypt.CompareHashAndPassword([]byte(hash), []byte(in.Password)) != nil {
		s.logins.fail(email)
		return nil, apiError{401, "Email atau kata sandi salah."}
	}
	token, err := jwt.NewWithClaims(jwt.SigningMethodHS256, jwt.RegisteredClaims{
		Subject:   strconv.FormatInt(u.ID, 10),
		ExpiresAt: jwt.NewNumericDate(time.Now().Add(8 * time.Hour)),
	}).SignedString(s.secret)
	return map[string]any{"token": token, "user": u}, err
}

// authenticate membaca ulang pengguna dari database, sehingga akun yang
// dinonaktifkan atau berganti peran langsung terkena dampaknya.
func (s *server) authenticate(r *http.Request) (user, error) {
	fail := apiError{401, "Sesi berakhir. Silakan masuk lagi."}
	var claims jwt.RegisteredClaims
	raw := strings.TrimPrefix(r.Header.Get("Authorization"), "Bearer ")
	_, err := jwt.ParseWithClaims(raw, &claims, func(*jwt.Token) (any, error) { return s.secret, nil },
		jwt.WithValidMethods([]string{"HS256"}), jwt.WithExpirationRequired())
	if err != nil {
		return user{}, fail
	}
	var u user
	err = s.db.QueryRow(r.Context(), `select id,name,email,role from users where id=$1::bigint and is_active`, claims.Subject).
		Scan(&u.ID, &u.Name, &u.Email, &u.Role)
	if err != nil {
		return user{}, fail
	}
	return u, nil
}

func (s *server) changePassword(w http.ResponseWriter, r *http.Request, u user) (any, error) {
	var in struct {
		Current string `json:"current"`
		New     string `json:"new"`
	}
	if err := decode(w, r, &in); err != nil {
		return nil, err
	}
	var hash string
	if err := s.db.QueryRow(r.Context(), `select password_hash from users where id=$1`, u.ID).Scan(&hash); err != nil {
		return nil, err
	}
	if bcrypt.CompareHashAndPassword([]byte(hash), []byte(in.Current)) != nil {
		return nil, bad("Kata sandi lama salah.")
	}
	newHash, err := hashPassword(in.New)
	if err != nil {
		return nil, err
	}
	_, err = s.db.Exec(r.Context(), `update users set password_hash=$1 where id=$2`, newHash, u.ID)
	return map[string]bool{"ok": true}, err
}

func hashPassword(p string) (string, error) {
	if len(p) < 8 || len(p) > 72 {
		return "", bad("Kata sandi harus 8 sampai 72 karakter.")
	}
	h, err := bcrypt.GenerateFromPassword([]byte(p), bcrypt.DefaultCost)
	return string(h), err
}
