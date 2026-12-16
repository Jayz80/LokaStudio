@extends('layouts.app')

@section('title', 'Halaman tidak ditemukan')

@section('content')
<div class="wrap err-page">
    <div class="err-code">404</div>
    <h1 style="font-size:clamp(1.8rem,1.4rem + 1.6vw,2.6rem)">Halaman tidak ditemukan</h1>
    <p>Alamatnya mungkin salah, atau studio ini sudah dinonaktifkan oleh pemiliknya.</p>
    <div style="display:flex;gap:.6rem;flex-wrap:wrap">
        <a class="btn btn-primary" href="{{ route('home') }}">Ke beranda</a><a class="btn btn-ghost" href="{{ route('studio.index') }}">Jelajah studio</a>
    </div>
</div>
@endsection
