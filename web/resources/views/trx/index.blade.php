@extends('layout')
@use('App\Support\Ui')
@section('title', 'Riwayat transaksi')
@section('content')
<h1>Riwayat transaksi</h1>
<nav class="tabs" aria-label="Saring jenis transaksi">
    <a href="{{ route('trx.index') }}" @if (! $kind) aria-current="page" @endif>Semua</a>
    @foreach (Ui::TRX as $k => $v)<a href="{{ route('trx.index', ['kind' => $k]) }}" @if ($kind === $k) aria-current="page" @endif>{{ $v }}</a>@endforeach
</nav>
<div class="table"><table>
    <thead><tr><th>Waktu</th><th>No. dokumen</th><th>Keperluan</th><th>Gudang</th><th class="num">Jenis barang</th><th>Dicatat oleh</th></tr></thead>
    <tbody>
    @forelse ($data as $t)
        <tr><td>{{ $t['created_at'] }}</td><td><a href="{{ route('trx.show', $t['id']) }}">{{ $t['number'] }}</a></td><td>{{ Ui::reason($t['reason']) }}</td>
            <td>{{ $t['warehouse'] }}{{ $t['to_warehouse'] ? ' ke '.$t['to_warehouse'] : '' }}</td><td class="num">{{ $t['item_count'] }}</td><td>{{ $t['created_by'] }}</td></tr>
    @empty
        <tr><td colspan="6" class="empty">Belum ada transaksi.</td></tr>
    @endforelse
    </tbody>
</table></div>
<div class="pager">
    @if ($page > 1)<a class="btn" href="{{ route('trx.index', ['kind' => $kind, 'page' => $page - 1]) }}">Lebih baru</a>@endif
    @if ($more)<a class="btn" href="{{ route('trx.index', ['kind' => $kind, 'page' => $page + 1]) }}">Lebih lama</a>@endif
</div>
@endsection
