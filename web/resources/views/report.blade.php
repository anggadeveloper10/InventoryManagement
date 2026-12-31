@extends('layout')
@use('App\Support\Ui')
@section('title', 'Laporan')
@section('content')
<h1>Laporan</h1>
<form method="get" action="{{ route('report.stock') }}" class="panel filters">
    <h2>Stok saat ini</h2>
    <label>Gudang <select name="warehouse_id"><option value="">Semua gudang</option>
        @foreach ($warehouses as $w)<option value="{{ $w['id'] }}">{{ $w['name'] }}</option>@endforeach
    </select></label>
    <button class="btn primary">Unduh CSV stok</button>
</form>
<form method="get" class="panel filters">
    <h2>Pergerakan barang</h2>
    <label>Dari tanggal <input type="date" name="from" value="{{ $from }}" required></label>
    <label>Sampai tanggal <input type="date" name="to" value="{{ $to }}" required></label>
    <button class="btn">Tampilkan</button>
    <button class="btn primary" formaction="{{ route('report.movements') }}">Unduh CSV</button>
</form>
@if ($moves !== null)
    <div class="table"><table>
        <thead><tr><th>Waktu</th><th>Dokumen</th><th>Barang</th><th>Gudang</th><th class="num">Perubahan</th><th class="num">Sisa</th></tr></thead>
        <tbody>
        @forelse ($moves as $m)
            <tr><td>{{ $m['created_at'] }}</td><td><a href="{{ route('trx.show', $m['transaction_id']) }}">{{ $m['number'] }}</a><small>{{ Ui::reason($m['reason']) }}</small></td>
                <td>{{ $m['name'] }}<small>{{ $m['sku'] }}</small></td><td>{{ $m['warehouse'] }}</td>
                <td class="num {{ $m['qty'] > 0 ? 'plus' : 'minus' }}">{{ $m['qty'] > 0 ? '+' : '' }}{{ Ui::num($m['qty']) }} {{ $m['unit'] }}</td><td class="num">{{ Ui::num($m['balance']) }}</td></tr>
        @empty
            <tr><td colspan="6" class="empty">Tidak ada pergerakan pada rentang tanggal ini.</td></tr>
        @endforelse
        </tbody>
    </table></div>
@endif
@endsection
