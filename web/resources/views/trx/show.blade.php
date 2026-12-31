@extends('layout')
@use('App\Support\Ui')
@section('title', $doc['number'])
@section('content')
<h1 class="kind {{ $doc['kind'] }}">{{ Ui::TRX[$doc['kind']] }} {{ $doc['number'] }}</h1>
<dl class="meta">
    <div><dt>Keperluan</dt><dd>{{ Ui::reason($doc['reason']) }}</dd></div>
    <div><dt>Gudang</dt><dd>{{ $doc['warehouse'] }}{{ $doc['to_warehouse'] ? ' ke '.$doc['to_warehouse'] : '' }}</dd></div>
    <div><dt>Waktu</dt><dd>{{ $doc['created_at'] }}</dd></div>
    <div><dt>Dicatat oleh</dt><dd>{{ $doc['created_by'] }}</dd></div>
    @if ($doc['note'])<div><dt>Catatan</dt><dd>{{ $doc['note'] }}</dd></div>@endif
</dl>
<div class="table"><table>
    <thead><tr><th>Kode</th><th>Barang</th><th class="num">Jumlah</th></tr></thead>
    <tbody>@foreach ($doc['lines'] as $l)<tr><td>{{ $l['sku'] }}</td><td>{{ $l['name'] }}</td><td class="num"><b>{{ Ui::num($l['qty']) }}</b> {{ $l['unit'] }}</td></tr>@endforeach</tbody>
</table></div>
<div class="pager"><button type="button" class="btn print">Cetak</button><a class="btn" href="{{ route('trx.create', $doc['kind']) }}">Catat lagi</a></div>
@endsection
