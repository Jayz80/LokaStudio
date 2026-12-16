@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
<section class="bg-gradient-to-br from-brand-800 to-brand-500 text-white">
    <div class="max-w-6xl mx-auto px-4 py-14 sm:py-20 grid lg:grid-cols-2 gap-10 items-center">
        <div>
            <p class="text-brand-200 font-medium mb-3">Sewa studio kreatif di sekitarmu</p>
            <h1 class="text-4xl sm:text-5xl font-bold leading-tight">Every Studio, One Click Away</h1>
            <p class="mt-4 text-brand-100 max-w-xl">
                Cari studio foto, konten, musik, atau gerak. Lihat jadwal yang masih kosong, pesan, dan bayar lewat QR dalam satu tempat.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="#" class="bg-white text-brand-700 font-semibold px-5 py-3 rounded-lg hover:bg-brand-50">Jelajahi Studio</a>
                @guest
                    <a href="{{ route('register') }}" class="border border-white/60 font-semibold px-5 py-3 rounded-lg hover:bg-white/10">Daftarkan Studiomu</a>
                @else
                    <a href="#" class="border border-white/60 font-semibold px-5 py-3 rounded-lg hover:bg-white/10">Daftarkan Studiomu</a>
                @endguest
            </div>
        </div>

        <div class="hidden lg:flex justify-center">
            <div class="bg-white rounded-3xl shadow-2xl p-10">
                <img src="{{ asset('images/logo.png') }}" alt="LokaStudio" class="h-72 w-auto">
            </div>
        </div>
    </div>
</section>

<section class="max-w-6xl mx-auto px-4 py-12">
    <h2 class="text-2xl font-bold">Pilih kategori</h2>
    <p class="text-slate-500 mt-1">Empat kategori studio untuk memulai.</p>

    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ([
            ['Visual & Foto', 'Studio foto komersial, self-photo, green screen, foto produk.'],
            ['Konten & Live', 'Live streaming, podcast, studio YouTube dan kreator konten.'],
            ['Musik & Audio', 'Latihan band, rekaman, voice over, mixing dan mastering.'],
            ['Gerak & Kreatif', 'Dance, yoga dan pilates, ruang workshop, mini screening.'],
        ] as [$nama, $deskripsi])
            <a href="#" class="block bg-white border border-slate-200 rounded-xl p-5 hover:border-brand-400 hover:shadow-sm transition">
                <div class="w-10 h-10 rounded-lg bg-brand-100 text-brand-700 flex items-center justify-center font-bold mb-3">
                    {{ mb_substr($nama, 0, 1) }}
                </div>
                <h3 class="font-semibold">{{ $nama }}</h3>
                <p class="text-sm text-slate-500 mt-1">{{ $deskripsi }}</p>
            </a>
        @endforeach
    </div>
</section>
@endsection
