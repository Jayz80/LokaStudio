@extends('layouts.app')

@section('title', 'Sewa studio kreatif')

@section('content')
<section class="hero">
    <div class="wrap hero-grid">
        <div>
            <h1 style="max-width:14ch">Every Studio, One Click Away</h1>
            <p class="hero-lead">Cari studio foto, konten, musik, atau gerak. Lihat jam yang masih kosong, pesan, lalu bayar lewat QR.</p>

            <form class="searchbar" action="{{ route('studio.index') }}" method="get" role="search">
                <label class="fld">
                    <x-ico name="search"/><span class="sr-only">Cari studio</span>
                    <input type="search" name="q" placeholder="Nama studio atau daerah" autocomplete="off">
                </label>
                <label class="fld">
                    <x-ico name="compass"/><span class="sr-only">Kategori</span>
                    <select name="kategori">
                        <option value="">Semua kategori</option>
                        @foreach ($kategori as $k)<option value="{{ $k->slug }}">{{ $k->name }}</option>@endforeach
                    </select>
                </label>
                <button class="btn btn-primary btn-lg" type="submit">Cari studio</button>
            </form>

            <div class="hero-geo">
                <button type="button" class="btn btn-ghost btn-sm" data-geo-go="{{ route('studio.index') }}"><x-ico name="locate"/> Cari yang terdekat dari aku</button>
                <span class="small muted" data-geo-msg role="status"></span>
            </div>
        </div>

        @if ($live)
            <aside class="live-card" aria-label="Jadwal {{ $live->name }}">
                <div class="live-card-head">
                    <img src="{{ $live->coverUrl() }}" alt="" width="56" height="56">
                    <div>
                        <span class="live-dot">Jadwal {{ $liveTanggal->isToday() ? 'hari ini' : 'besok' }}</span>
                        <h3>{{ $live->name }}</h3>
                        <div class="small muted">{{ $live->city }}</div>
                    </div>
                </div>
                <div class="strip">
                    <div class="strip-scroll"><div class="strip-track">
                        @foreach ($liveFrames as $f)
                            @if ($f['status'] === 'open')
                                <a class="frame is-open" href="{{ route('studio.show', ['studio' => $live, 'tanggal' => $liveTanggal->format('Y-m-d'), 'mulai' => $f['hour']]) }}#pesan" title="Pesan mulai pukul {{ $f['label'] }}.00">
                                    <b>{{ $f['label'] }}</b><small>kosong</small>
                                </a>
                            @else
                                <span class="frame is-{{ $f['status'] }}"><b>{{ $f['label'] }}</b><small>{{ $f['note'] }}</small></span>
                            @endif
                        @endforeach
                    </div></div>
                </div>
                <div class="strip-legend"><span><i></i>Kosong, bisa dipesan</span><span><i class="t"></i>Terisi atau tutup</span></div>
                <div class="live-foot">
                    <div><strong style="font:700 1.3rem var(--f-display)">@rp($live->price_hour)</strong> <span class="muted small">per jam</span></div>
                    <a class="btn btn-primary btn-sm" href="{{ route('studio.show', $live) }}#pesan">Lihat jadwal lengkap</a>
                </div>
            </aside>
        @else
            <aside class="live-card">
                <h3>Belum ada studio yang tayang</h3>
                <p class="muted" style="margin:.5rem 0 1rem">Jadi yang pertama: daftarkan studiomu, atur harga dan jadwal sendiri.</p>
                <a class="btn btn-primary" href="{{ auth()->check() ? route('studio-saya.create') : route('register', ['next' => '/studio-saya/baru']) }}">Daftarkan studiomu</a>
            </aside>
        @endif
    </div>
</section>

<section class="section" style="padding-top:clamp(12px,2vw,24px)">
    <div class="wrap">
        <div class="section-head">
            <div>
                <h2>Mulai dari kebutuhanmu</h2>
                <p>Empat kategori studio. Pilih yang paling dekat dengan yang mau kamu kerjakan.</p>
            </div>
        </div>
        <div class="kat-list">
            @foreach ($kategori as $k)
                <a class="kat-row" href="{{ route('studio.index', ['kategori' => $k->slug]) }}">
                    <span class="ico-box"><x-ico :name="$k->icon()" class="ico-lg"/></span>
                    <span>
                        <h3>{{ $k->name }}</h3>
                        <span class="desc">{{ $k->contoh() }}</span>
                    </span>
                    <span class="count">{{ $k->studios_count }} studio <x-ico name="chevron-right"/></span>
                </a>
            @endforeach
        </div>
    </div>
</section>

@if ($pilihan->isNotEmpty())
<section class="section">
    <div class="wrap">
        <div class="section-head">
            <div>
                <h2>Studio pilihan</h2>
                <p>Urut dari penilaian terbaik dari penyewa sebelumnya.</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="{{ route('studio.index') }}">Lihat semua studio</a>
        </div>
        <div class="grid-cards">
            @foreach ($pilihan as $s)<x-studio-card :studio="$s"/>@endforeach
        </div>
    </div>
</section>
@endif

@if ($promo->isNotEmpty())
<section class="section" style="padding-top:0">
    <div class="wrap">
        <div class="section-head">
            <div>
                <h2>Sedang diskon</h2>
                <p>Harga sudah dipotong otomatis saat kamu memilih jam.</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="{{ route('studio.index', ['promo' => 1]) }}">Semua yang diskon</a>
        </div>
        <div class="grid-cards">
            @foreach ($promo as $s)<x-studio-card :studio="$s"/>@endforeach
        </div>
    </div>
</section>
@endif

<section class="section" style="padding-top:0">
    <div class="wrap">
        <div class="band">
            <div>
                <h2>Punya ruangan atau alat yang jarang terpakai?</h2>
                <p>Daftarkan dari akun yang sama. Kamu atur harga dan jam buka sendiri, penyewa memesan dan membayar lewat QR, jadwalmu terkunci otomatis.</p>
            </div>
            <a class="btn btn-flash btn-lg" href="{{ auth()->check() ? route('studio-saya.create') : route('register', ['next' => '/studio-saya/baru']) }}">Daftarkan studiomu</a>
            <span class="perf" aria-hidden="true"></span>
        </div>
    </div>
</section>
@endsection
