@use('App\Support\Ui')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
@if (session()->has('token'))
    <a class="skip" href="#isi">Langsung ke isi</a>
    <header class="topbar">
        <a class="brand" href="{{ route('dashboard') }}">{{ config('app.name') }}</a>
        <button type="button" class="menu-toggle" aria-expanded="false" aria-controls="menu">Menu</button>
    </header>
    <div class="shell">
        <nav id="menu" class="sidebar" aria-label="Menu utama">
            <a class="brand" href="{{ route('dashboard') }}">{{ config('app.name') }}</a>
            @php
                $link = fn ($url, $label, $on) => '<a href="'.e($url).'"'.($on ? ' aria-current="page"' : '').'>'.e($label).'</a>';
                $type = request()->route('type');
            @endphp
            {!! $link(route('dashboard'), 'Beranda', request()->routeIs('dashboard')) !!}
            {!! $link(route('stock'), 'Stok barang', request()->routeIs('stock*')) !!}
            <p>Catat</p>
            @foreach (['masuk' => 'Barang masuk', 'keluar' => 'Barang keluar', 'transfer' => 'Pindah gudang'] as $k => $label)
                {!! $link(route('trx.create', $k), $label, request()->route('kind') === $k) !!}
            @endforeach
            {!! $link(route('trx.index'), 'Riwayat transaksi', request()->routeIs('trx.index', 'trx.show')) !!}
            <p>Kelola</p>
            {!! $link(route('po.index'), 'Pembelian (PO)', request()->routeIs('po.*')) !!}
            {!! $link(route('report'), 'Laporan', request()->routeIs('report*')) !!}
            {!! $link(route('master.index', 'barang'), 'Data barang', $type === 'barang') !!}
            {!! $link(route('master.index', 'gudang'), 'Gudang', $type === 'gudang') !!}
            {!! $link(route('master.index', 'supplier'), 'Supplier', $type === 'supplier') !!}
            @if (session('user.role') === 'admin')
                {!! $link(route('master.index', 'pengguna'), 'Pengguna', $type === 'pengguna') !!}
            @endif
            <div class="who">
                <a href="{{ route('account') }}">{{ session('user.name') }}<small>{{ Ui::ROLES[session('user.role')] ?? '' }}</small></a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="linklike">Keluar dari akun</button></form>
            </div>
        </nav>
        <main id="isi">
            @if (session('ok'))<div class="flash ok" role="status">{{ session('ok') }}</div>@endif
            @if (session('error'))<div class="flash err" role="alert">{{ session('error') }}</div>@endif
            @if ($errors->any())<div class="flash err" role="alert">{{ $errors->first() }}</div>@endif
            @yield('content')
        </main>
    </div>
@else
    <main class="guest">@yield('content')</main>
@endif
</body>
</html>
