# Inventory Pabrik

Aplikasi pengelolaan stok untuk perusahaan manufaktur.

    Browser  ->  Laravel (web/, port 8000)  ->  API Go (api/, port 8080)  ->  PostgreSQL di Supabase

Aturan stok (tidak boleh minus, kartu stok, penerimaan PO) berada di API Go dan database.

## Yang perlu terpasang
- Go 1.25 atau lebih baru
- PHP 8.2 atau lebih baru (ekstensi curl, mbstring, xml) dan Composer
- Akun Supabase

## 1. Database (Supabase)
1. Buat project baru di supabase.com.
2. Buka **SQL Editor**, tempel isi `database/01_schema.sql`, lalu **Run**.
3. Opsional: jalankan `database/02_contoh_data.sql` untuk data contoh.
4. Tekan tombol **Connect**, salin connection string **Session pooler**.

## 2. API Go
    cd api
    cp .env.example .env      # isi DATABASE_URL dan JWT_SECRET
    go mod tidy
    ADMIN_PASSWORD='ganti-kata-sandi-ini' go run . create-admin "Nama Anda" anda@perusahaan.com
    go run .

Di PowerShell (Windows), ganti baris create-admin dengan:

    $env:ADMIN_PASSWORD='ganti-kata-sandi-ini'; go run . create-admin "Nama Anda" anda@perusahaan.com

## 3. Web Laravel (terminal kedua)
    cd web
    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan serve

Buka http://localhost:8000 dan masuk dengan akun admin tadi.

## Urutan pemakaian pertama
1. **Gudang**, **Data barang**, **Supplier**: isi data induk.
2. **Barang masuk** dengan keperluan **Stok awal**: masukkan hasil hitung fisik.
3. **Pengguna**: buat akun untuk staf dan manajer.

## Hak akses
| Tindakan | Staf | Manajer | Admin |
|---|:-:|:-:|:-:|
| Lihat stok dan laporan, catat masuk/keluar/pindah, terima PO | ya | ya | ya |
| Data barang, gudang, supplier; buat dan batalkan PO | | ya | ya |
| Stok awal dan penyesuaian | | ya | ya |
| Kelola pengguna | | | ya |

## Cara kerja yang perlu diketahui
- Transaksi tidak bisa diubah atau dihapus. Koreksi dengan transaksi penyesuaian.
- Stok minimum dibandingkan dengan total stok semua gudang.
- Waktu ditampilkan sesuai `APP_TIMEZONE` di `api/.env` (bawaan Asia/Jakarta).
- Login memakai akun di tabel `inventory.users`, bukan Supabase Auth.

## Sebelum dipakai sungguhan (production)
- Set `APP_ENV=production`, `APP_DEBUG=false`, dan pasang HTTPS (nginx atau Caddy).
- Jangan buka port 8080 ke internet; cukup diakses oleh Laravel.
- Jangan pernah mengunggah file `.env` ke Git.
- Aktifkan backup database di Supabase.

## Belum termasuk di versi ini
Bill of materials / perintah produksi, barcode, dan stock opname massal.
