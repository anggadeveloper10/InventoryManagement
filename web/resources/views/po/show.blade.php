@extends('layout')
@use('App\Support\Ui')
@section('title', $po['number'])
@section('content')
@php $open = in_array($po['status'], ['dipesan', 'sebagian']); @endphp
<div class="head"><h1>{{ $po['number'] }}</h1><span class="badge {{ $po['status'] }}">{{ Ui::PO[$po['status']] }}</span></div>
<ol class="steps">
    @foreach (['Draf dibuat', 'Dipesan ke supplier', 'Barang diterima'] as $n => $step)
        @php $done = ['draf' => 1, 'dipesan' => 2, 'sebagian' => 2, 'selesai' => 3, 'batal' => 0][$po['status']]; @endphp
        <li class="{{ $n < $done ? 'done' : '' }}">{{ $step }}</li>
    @endforeach
</ol>
<dl class="meta">
    <div><dt>Supplier</dt><dd>{{ $po['supplier'] }}</dd></div>
    <div><dt>Gudang tujuan</dt><dd>{{ $po['warehouse'] }}</dd></div>
    <div><dt>Dibuat</dt><dd>{{ $po['created_at'] }} oleh {{ $po['created_by'] }}</dd></div>
    @if ($po['note'])<div><dt>Catatan</dt><dd>{{ $po['note'] }}</dd></div>@endif
</dl>
<form method="post" action="{{ route('po.receive', $po['id']) }}" data-once>
    @csrf
    <div class="table"><table>
        <thead><tr><th>Barang</th><th class="num">Dipesan</th><th class="num">Diterima</th><th class="num">Harga</th><th class="num">Jumlah</th>@if ($open)<th>Datang sekarang</th>@endif</tr></thead>
        <tbody>
        @foreach ($po['lines'] as $n => $l)
            <tr>
                <td>{{ $l['name'] }}<small>{{ $l['sku'] }}</small></td>
                <td class="num">{{ Ui::num($l['qty']) }} {{ $l['unit'] }}</td>
                <td class="num">{{ Ui::num($l['qty_received']) }}</td>
                <td class="num">{{ Ui::rupiah($l['price']) }}</td>
                <td class="num">{{ Ui::rupiah($l['price'] * $l['qty']) }}</td>
                @if ($open)<td>
                    @if ($l['remaining'] > 0)
                        <input type="hidden" name="lines[{{ $n }}][item_id]" value="{{ $l['item_id'] }}">
                        <input type="number" class="short" name="lines[{{ $n }}][qty]" min="0" max="{{ $l['remaining'] }}" step="0.001" value="{{ old("lines.$n.qty", $l['remaining']) }}" aria-label="Jumlah {{ $l['name'] }} yang datang">
                    @else Lengkap @endif
                </td>@endif
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr><td colspan="4">Total nilai</td><td class="num"><b>{{ Ui::rupiah($po['total']) }}</b></td>@if ($open)<td></td>@endif</tr></tfoot>
    </table></div>
    @if ($open)
        <div class="panel stack">
            <p>Angka di kolom "Datang sekarang" sudah diisi sisa pesanan. Ubah bila yang datang lebih sedikit, isi 0 bila belum datang.</p>
            <label>No. surat jalan atau catatan <input type="text" name="note" value="{{ old('note') }}" maxlength="300"></label>
            <div><button class="btn primary">Terima barang</button></div>
        </div>
    @endif
</form>
@if (Ui::isManager())
    <div class="pager">
        @if ($po['status'] === 'draf')
            <form method="post" action="{{ route('po.status', [$po['id'], 'order']) }}" data-once>@csrf<button class="btn primary">Tandai sudah dipesan</button></form>
        @endif
        @if (in_array($po['status'], ['draf', 'dipesan']))
            <form method="post" action="{{ route('po.status', [$po['id'], 'cancel']) }}" data-confirm="Batalkan {{ $po['number'] }}?">@csrf<button class="btn danger">Batalkan PO</button></form>
        @endif
        <button type="button" class="btn print">Cetak</button>
    </div>
@endif
@endsection
