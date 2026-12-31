@extends('layout')
@section('title', 'Buat PO')
@section('content')
<h1>Buat PO</h1>
<form method="post" action="{{ route('po.store') }}" class="panel stack trx" data-once>
    @csrf
    <div class="pair">
        <label>Supplier <select name="supplier_id" required><option value="">Pilih supplier</option>
            @foreach ($suppliers as $s)<option value="{{ $s['id'] }}" @selected(old('supplier_id') == $s['id'])>{{ $s['name'] }}</option>@endforeach
        </select></label>
        <label>Dikirim ke gudang <select name="warehouse_id" required><option value="">Pilih gudang</option>
            @foreach ($warehouses as $w)<option value="{{ $w['id'] }}" @selected(old('warehouse_id') == $w['id'])>{{ $w['name'] }}</option>@endforeach
        </select></label>
    </div>
    @include('partials.lines', ['withPrice' => true])
    <label>Catatan (boleh kosong) <input type="text" name="note" value="{{ old('note') }}" maxlength="300"></label>
    <div><button class="btn primary">Simpan draf PO</button></div>
</form>
@endsection
