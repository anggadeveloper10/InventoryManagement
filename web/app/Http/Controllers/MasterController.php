<?php

namespace App\Http\Controllers;

use App\Support\Api;
use App\Support\Ui;
use Illuminate\Http\Request;

/** Satu controller untuk barang, gudang, supplier, dan pengguna. */
class MasterController extends Controller
{
    private function config(string $type): array
    {
        return match ($type) {
            'barang' => ['api' => 'items', 'title' => 'Barang', 'fields' => [
                'sku' => ['Kode barang', 'text', true, 'Contoh: BB-001'],
                'name' => ['Nama barang', 'text', true, ''],
                'kind' => ['Jenis', 'select', true, '', Ui::KINDS],
                'unit' => ['Satuan', 'text', true, 'pcs, kg, lembar, meter'],
                'min_stock' => ['Stok minimum', 'number', false, 'Peringatan muncul bila total stok sama atau di bawah angka ini. Isi 0 bila tidak perlu.'],
            ]],
            'gudang' => ['api' => 'warehouses', 'title' => 'Gudang', 'fields' => [
                'code' => ['Kode gudang', 'text', true, 'Contoh: GBB'],
                'name' => ['Nama gudang', 'text', true, ''],
                'address' => ['Lokasi', 'text', false, ''],
            ]],
            'supplier' => ['api' => 'suppliers', 'title' => 'Supplier', 'fields' => [
                'code' => ['Kode supplier', 'text', true, 'Contoh: SUP-01'],
                'name' => ['Nama supplier', 'text', true, ''],
                'contact' => ['Nama kontak', 'text', false, ''],
                'phone' => ['Telepon', 'text', false, ''],
                'address' => ['Alamat', 'text', false, ''],
            ]],
            'pengguna' => ['api' => 'users', 'title' => 'Pengguna', 'fields' => [
                'name' => ['Nama', 'text', true, ''],
                'email' => ['Email', 'email', true, ''],
                'role' => ['Peran', 'select', true, 'Staf mencatat stok. Manajer juga mengelola data dan PO. Admin juga mengelola pengguna.', Ui::ROLES],
                'password' => ['Kata sandi', 'password', false, 'Minimal 8 karakter. Saat mengubah, kosongkan bila tidak diganti.'],
            ]],
        };
    }

    private function authorizeWrite(string $type): void
    {
        abort_unless($type === 'pengguna' ? session('user.role') === 'admin' : Ui::isManager(), 403);
    }

    public function index(Request $request, string $type)
    {
        $c = $this->config($type);
        $rows = Api::get($c['api'], $request->only('q'));

        return view('master.index', compact('type', 'c', 'rows') + ['q' => $request->query('q')]);
    }

    public function create(string $type)
    {
        $this->authorizeWrite($type);

        return view('master.form', ['type' => $type, 'c' => $this->config($type), 'row' => null]);
    }

    public function edit(string $type, int $id)
    {
        $this->authorizeWrite($type);
        $c = $this->config($type);
        // Daftar pengguna kecil, jadi cukup dicari dari daftarnya.
        $row = $type === 'pengguna'
            ? collect(Api::get('users'))->firstWhere('id', $id)
            : Api::get("{$c['api']}/$id");
        abort_unless($row, 404);

        return view('master.form', compact('type', 'c', 'row'));
    }

    public function store(Request $request, string $type)
    {
        Api::post($this->config($type)['api'], $this->payload($request, $type));

        return redirect()->route('master.index', $type)->with('ok', $this->config($type)['title'].' disimpan.');
    }

    public function update(Request $request, string $type, int $id)
    {
        Api::put($this->config($type)['api']."/$id", $this->payload($request, $type));

        return redirect()->route('master.index', $type)->with('ok', 'Perubahan disimpan.');
    }

    private function payload(Request $request, string $type): array
    {
        $data = [];
        foreach ($this->config($type)['fields'] as $name => $f) {
            $data[$name] = $f[1] === 'number' ? (float) $request->input($name) : (string) $request->input($name);
        }
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
