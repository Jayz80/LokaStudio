@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="wrap">
    <div class="page-head">
        <h1 style="font-size:clamp(2rem,1.5rem + 2vw,3rem)">Notifikasi</h1>
    </div>
    <div class="orders">
        @forelse ($daftar as $n)
            <a class="order-row" style="grid-template-columns:1fr" href="{{ parse_url($n->link ?? '', PHP_URL_PATH) ?: route('notifikasi.index') }}">
                <div>
                    <h3>{{ $n->title }} @unless ($n->read_at)<span class="badge badge-promo">Baru</span>@endunless</h3>
                    <p class="muted">{{ $n->body }}</p>
                    <div class="xs muted">{{ $n->created_at->diffForHumans() }}</div>
                </div>
            </a>
        @empty
            <div class="empty"><h3>Belum ada notifikasi</h3><p>Kabar soal pesananmu akan muncul di sini.</p></div>
        @endforelse
    </div>
</div>
@endsection
