@extends('layouts.app')

@section('title', 'Kamu tidak punya akses')

@section('content')
<div class="wrap err-page">
    <div class="err-code">403</div>
    <h1 style="font-size:clamp(1.8rem,1.4rem + 1.6vw,2.6rem)">Kamu tidak punya akses</h1>
    <p>Halaman ini hanya bisa dibuka oleh pemilik pesanan atau pemilik studionya.</p>
    <div style="display:flex;gap:.6rem;flex-wrap:wrap">
        <a class="btn btn-primary" href="{{ route('home') }}">Ke beranda</a><a class="btn btn-ghost" href="{{ route('studio.index') }}">Jelajah studio</a>
    </div>
</div>
@endsection
