<?php

namespace App\Support;

class Ui
{
    public const KINDS = [
        'bahan_baku' => 'Bahan baku', 'setengah_jadi' => 'Setengah jadi',
        'barang_jadi' => 'Barang jadi', 'suku_cadang' => 'Suku cadang',
    ];

    public const TRX = ['masuk' => 'Barang masuk', 'keluar' => 'Barang keluar', 'transfer' => 'Pindah gudang'];

    public const REASONS = [
        'masuk' => ['hasil_produksi' => 'Hasil produksi', 'pembelian_langsung' => 'Pembelian tanpa PO', 'retur' => 'Retur', 'stok_awal' => 'Stok awal', 'penyesuaian_tambah' => 'Penyesuaian (tambah)'],
        'keluar' => ['pemakaian_produksi' => 'Dipakai produksi', 'penjualan' => 'Dikirim ke pelanggan', 'rusak' => 'Rusak atau dibuang', 'penyesuaian_kurang' => 'Penyesuaian (kurang)'],
        'transfer' => ['pindah' => 'Pindah gudang'],
    ];

    public const MANAGER_ONLY = ['stok_awal', 'penyesuaian_tambah', 'penyesuaian_kurang'];

    public const PO = ['draf' => 'Draf', 'dipesan' => 'Menunggu barang', 'sebagian' => 'Diterima sebagian', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'];

    public const ROLES = ['staf' => 'Staf gudang', 'manajer' => 'Manajer', 'admin' => 'Admin'];

    public static function reason(string $key): string
    {
        foreach (self::REASONS as $list) {
            if (isset($list[$key])) {
                return $list[$key];
            }
        }

        return $key === 'pembelian' ? 'Penerimaan PO' : $key;
    }

    public static function num(float|int $n): string
    {
        $s = number_format($n, 3, ',', '.');

        return rtrim(rtrim($s, '0'), ',');
    }

    public static function rupiah(float|int $n): string
    {
        return 'Rp '.number_format($n, 0, ',', '.');
    }

    public static function isManager(): bool
    {
        return in_array(session('user.role'), ['admin', 'manajer'], true);
    }
}
