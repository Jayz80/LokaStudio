@extends('layouts.app')

@section('title', 'Halaman sudah kedaluwarsa')

@section('content')
<div class="wrap err-page">
    <div class="err-code">419</div>
    <h1 style="font-size:clamp(1.8rem,1.4rem + 1.6vw,2.6rem)">Halaman sudah kedaluwarsa</h1>
    <p>Formulir yang kamu kirim sudah terlalu lama terbuka. Muat ulang halamannya, lalu coba lagi.</p>
    <div style="display:flex;gap:.6rem;flex-wrap:wrap">
        <a class="btn btn-primary" href="javascript:history.back()">Kembali dan muat ulang</a><a class="btn btn-ghost" href="{{ route('home') }}">Ke beranda</a>
    </div>
</div>
@endsection
