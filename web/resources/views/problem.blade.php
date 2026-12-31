@extends('layout')
@section('title', 'Ada masalah')
@section('content')
<div class="panel">
    <h1>Halaman tidak bisa dibuka</h1>
    <p>{{ $message }}</p>
    <a class="btn" href="{{ route('dashboard') }}">Kembali ke beranda</a>
</div>
@endsection
