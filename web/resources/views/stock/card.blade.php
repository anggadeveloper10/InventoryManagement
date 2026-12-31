@extends('layout')
@use('App\Support\Ui')
@section('title', 'Kartu stok '.$item['name'])
@section('content')
<div class="tagcard">
    <div>
        <h1>{{ $item['name'] }}</h1>
        <p>{{ $item['sku'] }}, {{ Ui::KINDS[$item['kind']] }}</p>
    </div>
    <div class="total"><b class="num">{{ Ui::num($item['total']) }}</b> {{ $item['unit'] }}</div>
    @include('partials.gauge', ['qty' => $item['total'], 'min' => $item['min_stock']])
    <ul>
        @forelse ($item['warehouses'] as $w)<li>{{ $w['name'] }} <b class="num">{{ Ui::num($w['qty']) }}</b></li>
        @empty <li>Belum ada stok di gudang mana pun.</li>@endforelse
    </ul>
</div>
<h2>Kartu stok <small class="muted">100 pergerakan terakhir</small></h2>
<div class="table"><table>
    <thead><tr><th>Waktu</th><th>Keperluan</th><th>Gudang</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Sisa di gudang</th><th>Dicatat oleh</th></tr></thead>
    <tbody>
    @forelse ($item['movements'] as $m)
        <tr>
            <td>{{ $m['created_at'] }}</td>
            <td><a href="{{ route('trx.show', $m['transaction_id']) }}">{{ Ui::reason($m['reason']) }}</a><small>{{ $m['number'] }}</small></td>
            <td>{{ $m['warehouse'] }}</td>
            <td class="num plus">{{ $m['qty'] > 0 ? Ui::num($m['qty']) : '' }}</td>
            <td class="num minus">{{ $m['qty'] < 0 ? Ui::num(-$m['qty']) : '' }}</td>
            <td class="num"><b>{{ Ui::num($m['balance']) }}</b></td>
            <td>{{ $m['created_by'] }}</td>
        </tr>
    @empty
        <tr><td colspan="7" class="empty">Belum ada pergerakan untuk barang ini.</td></tr>
    @endforelse
    </tbody>
</table></div>
@endsection
