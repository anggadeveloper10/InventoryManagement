<?php

namespace App\Http\Controllers;

use App\Support\Api;
use App\Support\Ui;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function dashboard()
    {
        return view('dashboard', Api::get('dashboard'));
    }

    public function index(Request $request)
    {
        $filter = $request->only('q', 'kind', 'warehouse_id', 'low');

        return view('stock.index', [
            'items' => Api::get('stock', $filter),
            'warehouses' => Api::get('warehouses', ['active' => 1]),
            'filter' => $filter,
        ]);
    }

    public function card(int $id)
    {
        return view('stock.card', ['item' => Api::get("items/$id/card")]);
    }

    public function report(Request $request)
    {
        [$from, $to] = $this->range($request);
        $moves = $request->has('from') ? Api::get('movements', compact('from', 'to')) : null;

        return view('report', compact('from', 'to', 'moves') + ['warehouses' => Api::get('warehouses')]);
    }

    public function stockCsv(Request $request)
    {
        $items = Api::get('stock', $request->only('warehouse_id'));

        return $this->csv('stok-'.date('Y-m-d').'.csv',
            ['Kode', 'Nama barang', 'Jenis', 'Stok', 'Satuan', 'Stok minimum (semua gudang)'],
            array_map(fn ($i) => [$i['sku'], $i['name'], Ui::KINDS[$i['kind']], $i['qty'], $i['unit'], $i['min_stock']], $items));
    }

    public function movementCsv(Request $request)
    {
        [$from, $to] = $this->range($request);
        $moves = Api::get('movements', compact('from', 'to'));

        return $this->csv("pergerakan-$from-sd-$to.csv",
            ['Waktu', 'No. dokumen', 'Keperluan', 'Gudang', 'Kode', 'Nama barang', 'Perubahan', 'Saldo', 'Satuan', 'Dicatat oleh'],
            array_map(fn ($m) => [$m['created_at'], $m['number'], Ui::reason($m['reason']), $m['warehouse'], $m['sku'], $m['name'], $m['qty'], $m['balance'], $m['unit'], $m['created_by']], $moves));
    }

    private function range(Request $request): array
    {
        return [(string) $request->query('from', date('Y-m-01')), (string) $request->query('to', date('Y-m-d'))];
    }

    private function csv(string $name, array $head, array $rows)
    {
        return response()->streamDownload(function () use ($head, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // agar Excel membaca UTF-8
            foreach ([$head, ...$rows] as $row) {
                // Cegah teks dijalankan sebagai rumus oleh Excel.
                $row = array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row);
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
