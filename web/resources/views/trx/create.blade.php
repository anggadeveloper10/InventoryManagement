@extends('layout')
@use('App\Support\Ui')
@section('title', Ui::TRX[$kind])
@section('content')
<h1 class="kind {{ $kind }}">{{ Ui::TRX[$kind] }}</h1>
@if ($kind === 'masuk')<p class="muted">Barang dari supplier yang sudah punya PO diterima lewat menu <a href="{{ route('po.index') }}">Pembelian</a>.</p>@endif
<form method="post" action="{{ route('trx.store') }}" class="panel stack trx" data-once>
    @csrf
    <input type="hidden" name="kind" value="{{ $kind }}">
    <div class="pair">
        @if ($kind === 'transfer')
            <input type="hidden" name="reason" value="pindah">
        @else
            <label>Keperluan <select name="reason" required><option value="">Pilih keperluan</option>
                @foreach (Ui::REASONS[$kind] as $k => $v)
                    @continue(in_array($k, Ui::MANAGER_ONLY) && ! Ui::isManager())
                    <option value="{{ $k }}" @selected(old('reason') === $k)>{{ $v }}</option>
                @endforeach
            </select></label>
        @endif
        <label>{{ $kind === 'masuk' ? 'Masuk ke gudang' : 'Dari gudang' }} <select name="warehouse_id" class="source" required><option value="">Pilih gudang</option>
            @foreach ($warehouses as $w)<option value="{{ $w['id'] }}" @selected(old('warehouse_id') == $w['id'])>{{ $w['name'] }}</option>@endforeach
        </select></label>
        @if ($kind === 'transfer')
            <label>Ke gudang <select name="to_warehouse_id" required><option value="">Pilih gudang tujuan</option>
                @foreach ($warehouses as $w)<option value="{{ $w['id'] }}" @selected(old('to_warehouse_id') == $w['id'])>{{ $w['name'] }}</option>@endforeach
            </select></label>
        @endif
    </div>
    @include('partials.lines')
    <label>Catatan (boleh kosong) <input type="text" name="note" value="{{ old('note') }}" maxlength="300" placeholder="Contoh: nomor surat jalan"></label>
    <div><button class="btn primary">Simpan {{ strtolower(Ui::TRX[$kind]) }}</button></div>
</form>
@endsection
