@extends('layouts.app')

@section('title', 'Pesanan saya')

@section('content')
<div class="wrap">
    <div class="page-head">
        <h1 style="font-size:clamp(2rem,1.5rem + 2vw,3rem)">Pesanan saya</h1>
        <p>Pesanan yang menunggu pembayaran punya batas waktu. Setelah lewat, jadwal dilepas otomatis.</p>
    </div>

    @if ($berjalan->isEmpty() && $riwayat->isEmpty())
        <div class="empty" style="margin-bottom:3rem">
            <x-ico name="ticket" class="ico-lg"/>
            <h3>Belum ada pesanan</h3>
            <p>Pilih studio, tentukan jam yang masih kosong, dan pesananmu akan muncul di sini.</p>
            <a class="btn btn-primary" href="{{ route('studio.index') }}">Jelajah studio</a>
        </div>
    @else
        @if ($berjalan->isNotEmpty())
            <h2 style="font-size:1.35rem;margin-bottom:.9rem">Sedang berjalan</h2>
            <div class="orders">
                @foreach ($berjalan as $b)
                    @include('bookings._row', ['b' => $b])
                @endforeach
            </div>
        @endif
        @if ($riwayat->isNotEmpty())
            <h2 style="font-size:1.35rem;margin:1.4rem 0 .9rem">Riwayat</h2>
            <div class="orders">
                @foreach ($riwayat as $b)
                    @include('bookings._row', ['b' => $b])
                @endforeach
            </div>
        @endif
    @endif
</div>
@endsection
