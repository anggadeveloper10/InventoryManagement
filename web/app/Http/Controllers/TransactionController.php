<?php

namespace App\Http\Controllers;

use App\Support\Api;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        return view('trx.index', Api::get('transactions', $request->only('kind', 'page')) + ['kind' => $request->query('kind')]);
    }

    public function create(string $kind)
    {
        $warehouses = Api::get('warehouses', ['active' => 1]);

        // Stok tiap gudang, supaya jumlah tersedia terlihat saat mengisi.
        $available = [];
        if ($kind !== 'masuk') {
            foreach ($warehouses as $w) {
                foreach (Api::get('stock', ['warehouse_id' => $w['id']]) as $s) {
                    $available[$w['id']][$s['id']] = $s['qty'];
                }
            }
        }

        return view('trx.create', [
            'kind' => $kind,
            'warehouses' => $warehouses,
            'items' => Api::get('items', ['active' => 1]),
            'available' => $available,
        ]);
    }

    public function store(Request $request)
    {
        $res = Api::post('transactions', [
            'kind' => (string) $request->input('kind'),
            'reason' => (string) $request->input('reason'),
            'warehouse_id' => $request->integer('warehouse_id'),
            'to_warehouse_id' => $request->integer('to_warehouse_id'),
            'note' => (string) $request->input('note'),
            'lines' => self::lines($request),
        ]);

        return redirect()->route('trx.show', $res['id'])->with('ok', 'Transaksi disimpan dan stok sudah diperbarui.');
    }

    public function show(int $id)
    {
        return view('trx.show', ['doc' => Api::get("transactions/$id")]);
    }

    /** Baris kosong diabaikan; sisanya divalidasi oleh API. */
    public static function lines(Request $request): array
    {
        $lines = [];
        foreach ((array) $request->input('lines') as $l) {
            if (empty($l['item_id']) && empty($l['qty'])) {
                continue;
            }
            $lines[] = [
                'item_id' => (int) ($l['item_id'] ?? 0),
                'qty' => (float) ($l['qty'] ?? 0),
                'price' => (float) ($l['price'] ?? 0),
            ];
        }

        return $lines;
    }
}
