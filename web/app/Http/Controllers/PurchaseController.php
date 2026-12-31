<?php

namespace App\Http\Controllers;

use App\Support\Api;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        return view('po.index', [
            'orders' => Api::get('purchase-orders', $request->only('status')),
            'status' => $request->query('status'),
        ]);
    }

    public function create(Request $request)
    {
        return view('po.create', [
            'suppliers' => Api::get('suppliers', ['active' => 1]),
            'warehouses' => Api::get('warehouses', ['active' => 1]),
            'items' => Api::get('items', ['active' => 1]),
            'preselect' => $request->integer('item'),
        ]);
    }

    public function store(Request $request)
    {
        $res = Api::post('purchase-orders', [
            'supplier_id' => $request->integer('supplier_id'),
            'warehouse_id' => $request->integer('warehouse_id'),
            'note' => (string) $request->input('note'),
            'lines' => TransactionController::lines($request),
        ]);

        return redirect()->route('po.show', $res['id'])->with('ok', 'PO disimpan sebagai draf. Periksa, lalu tandai sudah dipesan.');
    }

    public function show(int $id)
    {
        return view('po.show', ['po' => Api::get("purchase-orders/$id")]);
    }

    public function status(int $id, string $action)
    {
        Api::post("purchase-orders/$id/$action");

        return back()->with('ok', $action === 'order' ? 'PO ditandai sudah dipesan.' : 'PO dibatalkan.');
    }

    public function receive(Request $request, int $id)
    {
        $lines = array_values(array_filter(TransactionController::lines($request), fn ($l) => $l['qty'] != 0));
        Api::post("purchase-orders/$id/receive", ['note' => (string) $request->input('note'), 'lines' => $lines]);

        return back()->with('ok', 'Barang diterima dan stok sudah bertambah.');
    }
}
