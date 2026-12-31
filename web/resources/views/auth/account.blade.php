@extends('layout')
@section('title', 'Akun saya')
@section('content')
<h1>Akun saya</h1>
<form method="post" action="{{ route('account.password') }}" class="panel stack narrow">
    @csrf @method('put')
    <h2>Ganti kata sandi</h2>
    <label>Kata sandi lama <input type="password" name="current" required autocomplete="current-password"></label>
    <label>Kata sandi baru <input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
    <label>Ulangi kata sandi baru <input type="password" name="new_confirmation" required autocomplete="new-password"></label>
    <div><button class="btn primary">Ganti kata sandi</button></div>
</form>
@endsection
