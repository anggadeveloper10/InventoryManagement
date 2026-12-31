@use('App\Support\Ui')
{{-- Baris barang. $withPrice untuk PO. --}}
@php $rows = old('lines', [['item_id' => $preselect ?? '']]); @endphp
<fieldset class="lines" data-available='@json($available ?? (object) [])'>
    <legend>Daftar barang</legend>
    <div class="line-list">
        @foreach (array_values($rows) as $n => $row)
            @include('partials.line', ['n' => $n, 'row' => $row])
        @endforeach
    </div>
    <template>@include('partials.line', ['n' => '__N__', 'row' => []])</template>
    <button type="button" class="btn add-line">Tambah barang lain</button>
</fieldset>
