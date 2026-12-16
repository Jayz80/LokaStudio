@extends('layouts.app')

@section('title', $studio->name)
@section('description', \Illuminate\Support\Str::limit(strip_tags($studio->description), 150))
@section('body_class', 'has-sticky-cta')

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endpush

@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
@endpush

@section('content')
@php
    $fotos = $studio->photos;
    $fasilitas = $studio->fasilitasList();
    $aturan = $studio->aturanList();
    $harga = $studio->price_hour;
    $hargaAkhir = $promo ? $studio->hargaSetelahPromo($harga) : $harga;
    $tanggalAwal = request('tanggal');
    $mulaiAwal = request('mulai');
@endphp
<div class="wrap">
    <nav class="crumbs" aria-label="Jejak halaman">
        <a href="{{ route('home') }}">Beranda</a> <x-ico name="chevron-right" style="width:14px;height:14px"/>
        <a href="{{ route('studio.index') }}">Studio</a> <x-ico name="chevron-right" style="width:14px;height:14px"/>
        <a href="{{ route('studio.index', ['kategori' => $studio->category->slug]) }}">{{ $studio->category->name }}</a>
    </nav>

    @if ($studio->status !== 'aktif')
        <div class="flash flash-info" style="margin-top:1rem"><x-ico name="info"/><span>Studio ini belum tampil untuk publik. Status: <strong>{{ $studio->status }}</strong>. Hanya kamu dan admin yang bisa melihat halaman ini.</span></div>
    @endif

    <div class="detail">
        <div class="detail-head">
            <div class="gallery" data-gallery>
                <div class="gallery-main">
                    <img src="{{ $studio->coverUrl() }}" alt="Foto utama {{ $studio->name }}" data-gallery-main width="1200" height="750">
                    <div class="badges">
                        @if ($promo)<span class="badge badge-promo">Diskon {{ $promo->percent }}%</span>@endif
                        @if ($studio->type === 'alat')<span class="badge badge-type">Sewa alat</span>@endif
                    </div>
                </div>
                @if ($fotos->count() > 1)
                    <div class="gallery-thumbs" role="group" aria-label="Pilih foto">
                        @foreach ($fotos as $i => $foto)
                            <button type="button" data-gallery-thumb data-src="{{ $foto->url() }}" aria-label="Foto {{ $i + 1 }}" aria-current="{{ $i === 0 ? 'true' : 'false' }}">
                                <img src="{{ $foto->url() }}" alt="" loading="lazy" width="184" height="138">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="detail-title">
                <h1 style="font-size:clamp(1.9rem,1.4rem + 2vw,3rem)">{{ $studio->name }}</h1>
                <div class="s-meta">
                    <span><x-ico name="pin"/> {{ $studio->address }}, {{ $studio->city }}</span>
                    <span class="rating"><x-ico name="star"/> @if ($studio->review_count > 0){{ number_format($studio->avg_rating, 1, ',', '.') }} ({{ $studio->review_count }} ulasan)@else<span class="muted" style="font-weight:500">Belum ada ulasan</span>@endif</span>
                    @if ($studio->capacity)<span><x-ico name="users"/> Sampai {{ $studio->capacity }} orang</span>@endif
                    <span><x-ico name="clock"/> Buka {{ \App\Support\Fmt::jam($studio->openHour()) }} sampai {{ \App\Support\Fmt::jam($studio->closeHour()) }}</span>
                </div>
            </div>

        </div>

        <aside class="booking-panel" id="pesan" aria-labelledby="h-pesan">
            <div>
                <h2 id="h-pesan">Pilih jadwal</h2>
                <div class="bp-price" style="margin-top:.4rem">
                    <strong>@rp($hargaAkhir)</strong>
                    @if ($promo)<s>@rp($harga)</s>@endif
                    <span class="muted small">per jam</span>
                </div>
            </div>

            @if ($milikSendiri)
                <div class="flash flash-info"><x-ico name="info"/><span>Ini studio milikmu. Pesanan dari penyewa akan masuk di sini.</span></div>
                <a class="btn btn-primary btn-block" href="{{ route('studio-saya.edit', $studio) }}"><x-ico name="edit"/> Ubah studio</a>
            @elseif ($studio->status !== 'aktif')
                <div class="flash flash-info"><x-ico name="info"/><span>Pemesanan dibuka setelah studio aktif.</span></div>
            @else
                <form id="booking-form" method="POST" action="{{ route('pesanan.store') }}"
                      data-booking
                      data-jadwal-url="{{ route('studio.jadwal', $studio) }}"
                      data-harga-url="{{ route('studio.harga', $studio) }}"
                      data-open="{{ $studio->openHour() }}" data-close="{{ $studio->closeHour() }}"
                      data-pre-date="{{ $tanggalAwal }}" data-pre-start="{{ $mulaiAwal }}">
                    @csrf
                    <input type="hidden" name="studio_id" value="{{ $studio->id }}">
                    <input type="hidden" name="tanggal" data-f-tanggal>
                    <input type="hidden" name="mulai" data-f-mulai>
                    <input type="hidden" name="selesai" data-f-selesai>

                    <div class="bp-grid">
                        <div class="field">
                            <label class="label" for="tgl">Tanggal</label>
                            <div class="date-row">
                                <button type="button" class="btn btn-ghost btn-icon" data-day="-1" aria-label="Hari sebelumnya"><x-ico name="chevron-left"/></button>
                                <input class="input" type="date" id="tgl" data-date min="{{ $minTanggal }}" max="{{ $maksTanggal }}" value="{{ $minTanggal }}">
                                <button type="button" class="btn btn-ghost btn-icon" data-day="1" aria-label="Hari berikutnya"><x-ico name="chevron-right"/></button>
                            </div>
                            <div class="quick">
                                <button type="button" class="chip" data-today>Hari ini</button>
                                <button type="button" class="chip" data-tomorrow>Besok</button>
                                @if ($studio->price_12h)<button type="button" class="chip" data-quick="12">Paket 12 jam</button>@endif
                                @if ($studio->price_day)<button type="button" class="chip" data-quick="day">Sehari penuh</button>@endif
                            </div>
                        </div>

                        <div>
                            <div class="strip is-loading" data-strip>
                                <div class="strip-scroll"><div class="strip-track" data-track></div></div>
                            </div>
                            <div class="strip-legend"><span><i></i>Kosong</span><span><i class="p"></i>Dipilih</span><span><i class="t"></i>Terisi atau tutup</span></div>
                        </div>

                        <p class="strip-msg" data-msg role="status">Memuat jadwal...</p>

                        <div class="sum" data-summary hidden>
                            <div class="sum-row"><span>Tanggal</span><strong data-s-tanggal></strong></div>
                            <div class="sum-row"><span>Jam</span><strong data-s-jam></strong></div>
                            <div class="sum-row"><span data-s-paket></span><strong data-s-base></strong></div>
                            <div class="sum-row is-off" data-s-diskon-row hidden><span data-s-promo>Diskon</span><strong data-s-diskon></strong></div>
                            <div class="sum-total"><span>Total</span><strong data-s-total></strong></div>
                        </div>

                        @auth
                            <button class="btn btn-primary btn-lg btn-block" type="submit" data-submit disabled>Pesan sekarang</button>
                        @else
                            <a class="btn btn-primary btn-lg btn-block" href="{{ route('login', ['next' => request()->getRequestUri()]) }}">Masuk untuk memesan</a>
                        @endauth
                        <p class="help">Jadwal ditahan {{ config('lokastudio.hold_minutes') }} menit setelah kamu menekan pesan. Pembayaran lewat QR.</p>
                    </div>
                </form>
            @endif
        </aside>

        <div class="detail-rest">
            <section class="block" aria-labelledby="h-tentang">
                <h2 id="h-tentang">Tentang studio ini</h2>
                <p class="prose">{{ $studio->description }}</p>
            </section>

            @if ($fasilitas)
            <section class="block" aria-labelledby="h-fasilitas">
                <h2 id="h-fasilitas">{{ $studio->type === 'alat' ? 'Yang termasuk dalam sewa' : 'Fasilitas' }}</h2>
                <div class="tags">@foreach ($fasilitas as $x)<span class="tag"><x-ico name="check"/>{{ $x }}</span>@endforeach</div>
            </section>
            @endif

            <section class="block" aria-labelledby="h-harga">
                <h2 id="h-harga">Harga</h2>
                <div class="price-tiers">
                    <div class="tier"><span>Per jam</span><strong>@rp($studio->price_hour)</strong></div>
                    <div class="tier {{ $studio->price_12h ? '' : 'is-off' }}"><span>Paket 12 jam</span><strong>{{ $studio->price_12h ? \App\Support\Fmt::rp($studio->price_12h) : 'Tidak tersedia' }}</strong></div>
                    <div class="tier {{ $studio->price_day ? '' : 'is-off' }}"><span>Sehari penuh</span><strong>{{ $studio->price_day ? \App\Support\Fmt::rp($studio->price_day) : 'Tidak tersedia' }}</strong></div>
                </div>
                <p class="help">Sistem memilih kombinasi paling murah untuk jam yang kamu pilih.</p>
            </section>

            @if ($aturan)
            <section class="block" aria-labelledby="h-aturan">
                <h2 id="h-aturan">Aturan studio</h2>
                <ul class="prose" style="margin:0;padding-left:1.2rem;white-space:normal">@foreach ($aturan as $x)<li>{{ $x }}</li>@endforeach</ul>
            </section>
            @endif

            @if ($studio->cancellation_policy)
            <section class="block" aria-labelledby="h-batal">
                <h2 id="h-batal">Kebijakan pembatalan</h2>
                <p class="prose">{{ $studio->cancellation_policy }}</p>
            </section>
            @endif

            <section class="block" aria-labelledby="h-lokasi">
                <h2 id="h-lokasi">Lokasi</h2>
                <div class="map" data-map-view data-lat="{{ $studio->latitude }}" data-lng="{{ $studio->longitude }}" data-label="{{ $studio->name }}" role="img" aria-label="Peta lokasi {{ $studio->name }}"></div>
                <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center">
                    <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat={{ $studio->latitude }}&mlon={{ $studio->longitude }}#map=17/{{ $studio->latitude }}/{{ $studio->longitude }}"><x-ico name="pin"/> Buka peta lebih besar</a>
                    <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $studio->whatsapp)) }}?text={{ rawurlencode('Halo, saya lihat ' . $studio->name . ' di LokaStudio. Boleh tanya jadwal?') }}"><x-ico name="chat"/> Tanya lewat WhatsApp</a>
                </div>
            </section>

            <section class="block" aria-labelledby="h-ulasan">
                <h2 id="h-ulasan">Ulasan penyewa</h2>
                @forelse ($reviews as $r)
                    <article class="review">
                        <header>
                            <span class="avatar">{{ $r->user->initial() }}</span>
                            <div><strong>{{ $r->user->name }}</strong>
                                <div class="rating"><x-ico name="star"/> {{ $r->rating }} dari 5</div></div>
                            <time datetime="{{ $r->created_at->toDateString() }}">{{ \App\Support\Fmt::tanggalPendek($r->created_at) }}</time>
                        </header>
                        @if ($r->comment)<p class="prose">{{ $r->comment }}</p>@endif
                    </article>
                @empty
                    <p class="muted">Belum ada ulasan. Ulasan muncul setelah penyewa menyelesaikan pesanannya.</p>
                @endforelse
            </section>
        </div>

    </div>
</div>

@if (! $milikSendiri && $studio->status === 'aktif')
<div class="sticky-cta" data-sticky-cta>
    <div class="t">
        <strong data-cta-total>@rp($hargaAkhir)</strong>
        <span data-cta-sub>per jam, pilih jam kosong dulu</span>
    </div>
    <a class="btn btn-primary" href="#pesan" data-cta-scroll>Pilih jadwal</a>
    @auth
        <button type="submit" form="booking-form" class="btn btn-primary" data-cta-submit hidden>Pesan</button>
    @else
        <a class="btn btn-primary" href="{{ route('login', ['next' => request()->getRequestUri()]) }}" data-cta-submit hidden>Masuk untuk memesan</a>
    @endauth
</div>
@endif
@endsection
