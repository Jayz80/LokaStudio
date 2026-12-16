@extends('layouts.app')

@section('title', 'Jelajah studio')

@php
    $punyaLokasi = isset($f['lat'], $f['lng']) && is_numeric($f['lat']) && is_numeric($f['lng']);
    $labelHarga = [50000 => 'sampai Rp 50.000', 100000 => 'sampai Rp 100.000', 200000 => 'sampai Rp 200.000', 500000 => 'sampai Rp 500.000'];
    $aktif = [];
    if (! empty($f['q'])) { $aktif[] = ['Kata kunci: ' . $f['q'], 'q']; }
    if (! empty($f['kategori'])) { $aktif[] = [optional($kategori->firstWhere('slug', $f['kategori']))->name ?? $f['kategori'], 'kategori']; }
    if (! empty($f['jenis'])) { $aktif[] = [$f['jenis'] === 'alat' ? 'Sewa alat' : 'Ruangan', 'jenis']; }
    if (! empty($f['kota'])) { $aktif[] = [$f['kota'], 'kota']; }
    if (! empty($f['maks'])) { $aktif[] = [$labelHarga[(int) $f['maks']] ?? ('sampai Rp ' . number_format((int) $f['maks'], 0, ',', '.')), 'maks']; }
    if (! empty($f['promo'])) { $aktif[] = ['Sedang diskon', 'promo']; }
    if ($punyaLokasi) { $aktif[] = ['Dekat lokasiku', 'lat']; }
@endphp

@section('content')
<div class="wrap">
    <div class="page-head">
        <h1 style="font-size:clamp(2rem,1.5rem + 2vw,3rem)">Jelajah studio</h1>
        <p>Filter berdasarkan kategori, daerah, dan harga. Urutkan dari yang terdekat kalau lokasimu dibagikan.</p>
    </div>

    <form class="topsearch" action="{{ route('studio.index') }}" method="get" role="search">
        @foreach (['kategori', 'jenis', 'kota', 'maks', 'promo', 'lat', 'lng', 'urut'] as $kunci)
            @if (! empty($f[$kunci]))<input type="hidden" name="{{ $kunci }}" value="{{ $f[$kunci] }}">@endif
        @endforeach
        <label class="fld">
            <x-ico name="search"/><span class="sr-only">Cari studio</span>
            <input id="cari" type="search" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Cari nama studio, alat, atau daerah" autocomplete="off" enterkeyhint="search">
        </label>
        <button class="btn btn-primary" type="submit">Cari</button>
    </form>

    <div class="listing">
        <form id="filter-form" class="filters" method="get" action="{{ route('studio.index') }}" data-filters>
            <div class="filters-head">
                <h3>Filter</h3>
                <button type="button" class="btn btn-ghost btn-icon btn-sm close" data-filters-close aria-label="Tutup filter"><x-ico name="close"/></button>
            </div>

            <input type="hidden" name="q" value="{{ $f['q'] ?? '' }}">

            <div class="field">
                <span class="label">Kategori</span>
                <div class="chips" role="radiogroup" aria-label="Kategori">
                    <span class="chip-radio"><input type="radio" name="kategori" value="" id="kat-semua" @checked(empty($f['kategori'])) data-autosubmit><label class="chip" for="kat-semua">Semua</label></span>
                    @foreach ($kategori as $k)
                        <span class="chip-radio"><input type="radio" name="kategori" value="{{ $k->slug }}" id="kat-{{ $k->slug }}" @checked(($f['kategori'] ?? '') === $k->slug) data-autosubmit><label class="chip" for="kat-{{ $k->slug }}">{{ $k->name }}</label></span>
                    @endforeach
                </div>
            </div>

            <div class="field">
                <span class="label">Jenis</span>
                <div class="chips" role="radiogroup" aria-label="Jenis">
                    <span class="chip-radio"><input type="radio" name="jenis" value="" id="jenis-semua" @checked(empty($f['jenis'])) data-autosubmit><label class="chip" for="jenis-semua">Semua</label></span>
                    <span class="chip-radio"><input type="radio" name="jenis" value="ruangan" id="jenis-ruangan" @checked(($f['jenis'] ?? '') === 'ruangan') data-autosubmit><label class="chip" for="jenis-ruangan">Ruangan</label></span>
                    <span class="chip-radio"><input type="radio" name="jenis" value="alat" id="jenis-alat" @checked(($f['jenis'] ?? '') === 'alat') data-autosubmit><label class="chip" for="jenis-alat">Sewa alat</label></span>
                </div>
            </div>

            <div class="field">
                <label class="label" for="f-kota">Daerah</label>
                <select class="select" id="f-kota" name="kota" data-autosubmit>
                    <option value="">Semua daerah</option>
                    @foreach ($kota as $c)<option value="{{ $c }}" @selected(($f['kota'] ?? '') === $c)>{{ $c }}</option>@endforeach
                </select>
            </div>

            <div class="field">
                <label class="label" for="f-maks">Harga per jam</label>
                <select class="select" id="f-maks" name="maks" data-autosubmit>
                    <option value="">Berapa saja</option>
                    @foreach ($labelHarga as $nilai => $teks)<option value="{{ $nilai }}" @selected((int) ($f['maks'] ?? 0) === $nilai)>{{ ucfirst($teks) }}</option>@endforeach
                </select>
            </div>

            <label class="check"><input type="checkbox" name="promo" value="1" @checked(! empty($f['promo'])) data-autosubmit> Hanya yang sedang diskon</label>

            <div class="field">
                <span class="label">Lokasi</span>
                <input type="hidden" name="lat" value="{{ $punyaLokasi ? $f['lat'] : '' }}" data-lat>
                <input type="hidden" name="lng" value="{{ $punyaLokasi ? $f['lng'] : '' }}" data-lng>
                <div class="geo-row">
                    @if ($punyaLokasi)
                        <span class="geo-on"><x-ico name="check"/> Memakai lokasimu</span>
                        <button type="button" class="btn btn-ghost btn-sm" data-geo-clear>Hapus lokasi</button>
                    @else
                        <button type="button" class="btn btn-ghost btn-sm" data-geo-fill><x-ico name="locate"/> Pakai lokasi saya</button>
                    @endif
                </div>
                <p class="help" data-geo-msg role="status">Dipakai untuk mengurutkan dari yang terdekat. Lokasimu tidak disimpan.</p>
            </div>

            <div style="display:grid;gap:.5rem">
                <button class="btn btn-primary btn-block" type="submit">Terapkan filter</button>
                <a class="btn btn-ghost btn-block" href="{{ route('studio.index') }}">Reset</a>
            </div>
        </form>

        <section aria-label="Hasil pencarian">
            <div class="results-head">
                <p class="count">{{ $hasil->total() }} studio ditemukan</p>
                <div class="sortbar">
                    <button type="button" class="btn btn-ghost btn-sm only-mobile" data-filters-open><x-ico name="filter"/> Filter @if (count($aktif))({{ count($aktif) }})@endif</button>
                    <label class="sr-only" for="f-urut">Urutkan</label>
                    <select class="select" id="f-urut" name="urut" form="filter-form" data-autosubmit style="min-height:38px;width:auto">
                        @php $urut = $f['urut'] ?? ($punyaLokasi ? 'terdekat' : 'rating'); @endphp
                        @if ($punyaLokasi)<option value="terdekat" @selected($urut === 'terdekat')>Terdekat</option>@endif
                        <option value="rating" @selected($urut === 'rating')>Penilaian terbaik</option>
                        <option value="termurah" @selected($urut === 'termurah')>Termurah</option>
                        <option value="terbaru" @selected($urut === 'terbaru')>Terbaru</option>
                    </select>
                </div>
            </div>

            @if (count($aktif))
                <div class="active-filters" style="margin-bottom:1rem" aria-label="Filter aktif">
                    @foreach ($aktif as [$teks, $kunci])
                        @php
                            $sisa = request()->except([$kunci, 'page']);
                            if ($kunci === 'lat') { unset($sisa['lng']); if (($sisa['urut'] ?? '') === 'terdekat') { unset($sisa['urut']); } }
                        @endphp
                        <a href="{{ route('studio.index', $sisa) }}" aria-label="Hapus filter {{ $teks }}">{{ $teks }} <x-ico name="close"/></a>
                    @endforeach
                </div>
            @endif

            @if ($hasil->count())
                <div class="grid-cards">
                    @foreach ($hasil as $s)<x-studio-card :studio="$s"/>@endforeach
                </div>
                @include('partials.pager', ['paginator' => $hasil])
            @else
                <div class="empty">
                    <x-ico name="search" class="ico-lg"/>
                    <h3>Belum ada studio yang cocok</h3>
                    <p>Coba longgarkan filter, ganti kata kunci, atau daftarkan studio pertama untuk kriteria ini.</p>
                    <div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap">
                        <a class="btn btn-primary" href="{{ route('studio.index') }}">Reset filter</a>
                        <a class="btn btn-ghost" href="{{ auth()->check() ? route('studio-saya.create') : route('register', ['next' => '/studio-saya/baru']) }}">Daftarkan studio</a>
                    </div>
                </div>
            @endif
        </section>
    </div>
</div>
<div class="scrim" data-scrim></div>
@endsection
