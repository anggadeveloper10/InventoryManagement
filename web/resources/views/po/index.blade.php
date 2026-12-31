@extends('layout')
@use('App\Support\Ui')
@section('title', 'Pembelian')
@section('content')
<div class="head"><h1>Pembelian (PO)</h1>@if (Ui::isManager())<a class="btn primary" href="{{ route('po.create') }}">Buat PO</a>@endif</div>
<nav class="tabs" aria-label="Saring status">
    <a href="{{ route('po.index') }}" @if (! $status) aria-current="page" @endif>Semua</a>
    @foreach (Ui::PO as $k => $v)<a href="{{ route('po.index', ['status' => $k]) }}" @if ($status === $k) aria-current="page" @endif>{{ $v }}</a>@endforeach
</nav>
<div class="table"><table>
    <thead><tr><th>No. PO</th><th>Tanggal</th><th>Supplier</th><th>Gudang tujuan</th><th class="num">Nilai</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($orders as $o)
        <tr><td><a href="{{ route('po.show', $o['id']) }}">{{ $o['number'] }}</a></td><td>{{ $o['created_at'] }}</td><td>{{ $o['supplier'] }}</td><td>{{ $o['warehouse'] }}</td>
            <td class="num">{{ Ui::rupiah($o['total']) }}</td><td><span class="badge {{ $o['status'] }}">{{ Ui::PO[$o['status']] }}</span></td></tr>
    @empty
        <tr><td colspan="6" class="empty">Belum ada PO di daftar ini.</td></tr>
    @endforelse
    </tbody>
</table></div>
@endsection
