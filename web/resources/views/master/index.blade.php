@extends('layout')
@use('App\Support\Ui')
@section('title', $c['title'])
@section('content')
@php $canEdit = $type === 'pengguna' ? session('user.role') === 'admin' : Ui::isManager(); @endphp
<div class="head"><h1>{{ $type === 'barang' ? 'Data barang' : $c['title'] }}</h1>
    @if ($canEdit)<a class="btn primary" href="{{ route('master.create', $type) }}">Tambah {{ strtolower($c['title']) }}</a>@endif</div>
@if ($type !== 'pengguna')
    <form class="filters" method="get"><label>Cari <input type="search" name="q" value="{{ $q }}" placeholder="Nama atau kode"></label><button class="btn">Cari</button></form>
@endif
@php $cols = array_filter($c['fields'], fn ($f) => $f[1] !== 'password'); @endphp
<div class="table"><table>
    <thead><tr>@foreach ($cols as $f)<th>{{ $f[0] }}</th>@endforeach<th>Status</th>@if ($canEdit)<th><span class="sr">Tindakan</span></th>@endif</tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr class="{{ $r['is_active'] ? '' : 'inactive' }}">
            @foreach ($cols as $name => $f)
                <td>{{ $f[1] === 'select' ? ($f[4][$r[$name]] ?? $r[$name]) : ($f[1] === 'number' ? Ui::num($r[$name]) : $r[$name]) }}</td>
            @endforeach
            <td>{{ $r['is_active'] ? 'Aktif' : 'Nonaktif' }}</td>
            @if ($canEdit)<td><a href="{{ route('master.edit', [$type, $r['id']]) }}">Ubah</a></td>@endif
        </tr>
    @empty
        <tr><td colspan="{{ count($cols) + 2 }}" class="empty">Belum ada data. Tambahkan yang pertama.</td></tr>
    @endforelse
    </tbody>
</table></div>
@endsection
