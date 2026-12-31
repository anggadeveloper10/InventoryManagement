@extends('layout')
@use('App\Support\Ui')
@section('title', 'Beranda')
@section('content')
<h1>Halo, {{ session('user.name') }}. Mau mencatat apa?</h1>
<div class="actions">
    <a class="action in" href="{{ route('trx.create', 'masuk') }}"><strong>Barang masuk</strong><span>Hasil produksi atau retur</span></a>
    <a class="action out" href="{{ route('trx.create', 'keluar') }}"><strong>Barang keluar</strong><span>Dipakai produksi atau dikirim</span></a>
    <a class="action move" href="{{ route('trx.create', 'transfer') }}"><strong>Pindah gudang</strong><span>Dari satu gudang ke gudang lain</span></a>
    <a class="action po" href="{{ route('po.index') }}"><strong>Terima pesanan</strong><span>Barang datang dari supplier</span></a>
</div>

@if ($counts['warehouses'] == 0 || $counts['items'] == 0)
    <div class="panel">
        <h2>Siapkan data dulu</h2>
        <ol>
            <li><a href="{{ route('master.index', 'gudang') }}">Tambahkan gudang</a></li>
            <li><a href="{{ route('master.index', 'barang') }}">Tambahkan barang</a></li>
            <li><a href="{{ route('trx.create', 'masuk') }}">Catat stok awal</a> lewat Barang masuk</li>
        </ol>
    </div>
@endif

<div class="columns">
    <section class="panel">
        <h2>Stok habis atau menipis</h2>
        @forelse ($low as $i)
            <div class="reorder">
                <a href="{{ route('stock.card', $i['id']) }}">{{ $i['name'] }}<small>{{ $i['sku'] }}</small></a>
                <b class="num">{{ Ui::num($i['qty']) }} {{ $i['unit'] }}</b>
                @include('partials.gauge', ['qty' => $i['qty'], 'min' => $i['min_stock']])
                @if (Ui::isManager() && in_array($i['kind'], ['bahan_baku', 'suku_cadang']))<a class="btn small" href="{{ route('po.create', ['item' => $i['id']]) }}">Buat PO</a>@endif
            </div>
        @empty
            <p class="muted">Semua stok di atas batas minimum.</p>
        @endforelse
    </section>
    <div>
        <section class="panel">
            <h2>Menunggu barang datang</h2>
            @forelse ($orders as $o)
                <a class="row" href="{{ route('po.show', $o['id']) }}"><span>{{ $o['supplier'] }}<small>{{ $o['number'] }} ke {{ $o['warehouse'] }}</small></span><span class="badge {{ $o['status'] }}">{{ Ui::PO[$o['status']] }}</span></a>
            @empty
                <p class="muted">Tidak ada pesanan yang ditunggu.</p>
            @endforelse
        </section>
        <section class="panel">
            <h2>Baru saja dicatat</h2>
            @forelse ($recent as $t)
                <a class="row" href="{{ route('trx.show', $t['id']) }}"><span>{{ Ui::reason($t['reason']) }}<small>{{ $t['warehouse'] }}, oleh {{ $t['created_by'] }}</small></span><small>{{ $t['created_at'] }}</small></a>
            @empty
                <p class="muted">Belum ada transaksi.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
