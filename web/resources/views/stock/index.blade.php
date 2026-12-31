@extends('layout')
@use('App\Support\Ui')
@section('title', 'Stok barang')
@section('content')
<h1>Stok barang</h1>
<form class="filters" method="get">
    <label>Cari <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Nama atau kode"></label>
    <label>Gudang <select name="warehouse_id"><option value="">Semua gudang</option>
        @foreach ($warehouses as $w)<option value="{{ $w['id'] }}" @selected(($filter['warehouse_id'] ?? '') == $w['id'])>{{ $w['name'] }}</option>@endforeach
    </select></label>
    <label>Jenis <select name="kind"><option value="">Semua jenis</option>
        @foreach (Ui::KINDS as $k => $v)<option value="{{ $k }}" @selected(($filter['kind'] ?? '') === $k)>{{ $v }}</option>@endforeach
    </select></label>
    <label class="check"><input type="checkbox" name="low" value="1" @checked($filter['low'] ?? false)> Hanya yang menipis</label>
    <button class="btn">Tampilkan</button>
</form>
<div class="table"><table>
    <thead><tr><th>Barang</th><th>Jenis</th><th class="num">Stok</th><th>Kondisi (semua gudang)</th></tr></thead>
    <tbody>
    @forelse ($items as $i)
        <tr>
            <td><a href="{{ route('stock.card', $i['id']) }}">{{ $i['name'] }}</a><small>{{ $i['sku'] }}</small></td>
            <td>{{ Ui::KINDS[$i['kind']] }}</td>
            <td class="num"><b>{{ Ui::num($i['qty']) }}</b> {{ $i['unit'] }}</td>
            <td>@include('partials.gauge', ['qty' => $i['total'], 'min' => $i['min_stock']])</td>
        </tr>
    @empty
        <tr><td colspan="4" class="empty">Tidak ada barang yang cocok. Ubah pencarian, atau tambahkan barang di Data barang.</td></tr>
    @endforelse
    </tbody>
</table></div>
@endsection
