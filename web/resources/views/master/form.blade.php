@extends('layout')
@section('title', ($row ? 'Ubah ' : 'Tambah ').strtolower($c['title']))
@section('content')
<h1>{{ $row ? 'Ubah' : 'Tambah' }} {{ strtolower($c['title']) }}</h1>
<form method="post" action="{{ $row ? route('master.update', [$type, $row['id']]) : route('master.store', $type) }}" class="panel stack narrow" data-once>
    @csrf @if ($row) @method('put') @endif
    @foreach ($c['fields'] as $name => $f)
        @php $value = old($name, $row[$name] ?? ($f[1] === 'number' ? 0 : '')); @endphp
        <label>{{ $f[0] }}{{ $f[2] ? ' *' : '' }}
            @if ($f[1] === 'select')
                <select name="{{ $name }}" required><option value="">Pilih</option>
                    @foreach ($f[4] as $k => $v)<option value="{{ $k }}" @selected($value === $k)>{{ $v }}</option>@endforeach
                </select>
            @else
                <input type="{{ $f[1] }}" name="{{ $name }}" value="{{ $f[1] === 'password' ? '' : $value }}" @required($f[2] || ($f[1] === 'password' && ! $row))
                    @if ($f[1] === 'number') min="0" step="0.001" @endif @if ($f[1] === 'password') minlength="8" autocomplete="new-password" @endif>
            @endif
            @if ($f[3])<small>{{ $f[3] }}</small>@endif
        </label>
    @endforeach
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('_token') ? old('is_active') : ($row['is_active'] ?? true))> Aktif (bisa dipilih di transaksi)</label>
    <div class="pager"><button class="btn primary">Simpan</button><a class="btn" href="{{ route('master.index', $type) }}">Batal</a></div>
</form>
@endsection
