@extends('layout')
@section('title', 'Masuk')
@section('content')
<div class="login panel">
    <h1>{{ config('app.name') }}</h1>
    <p class="muted">Masuk dengan akun yang diberikan admin.</p>
    @if (session('error'))<div class="flash err" role="alert">{{ session('error') }}</div>@endif
    <form method="post" action="{{ route('login.submit') }}" class="stack">
        @csrf
        <label>Email <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
        <label>Kata sandi <input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn primary">Masuk</button>
    </form>
</div>
@endsection
