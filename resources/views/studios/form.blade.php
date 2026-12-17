@extends('layouts.app')

@section('title', $mode === 'create' ? 'Daftarkan studio' : 'Ubah studio')

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
@endpush

@php
    $v = fn (string $k, $default = null) => old($k, $studio->{$k} ?? $default);
    $err = fn (string $k) => $errors->first($k);
    $bukaJam = (int) old('open_hour', $studio->openHour());
    $tutupJam = (int) old('close_hour', $studio->closeHour());
    $lat = old('latitude', $studio->latitude);
    $lng = old('longitude', $studio->longitude);
    $maksFoto = (int) config('lokastudio.max_photos');
@endphp

@section('content')
<div class="wrap">
    <div class="page-head">
        <h1 style="font-size:clamp(2rem,1.5rem + 2vw,3rem)">{{ $mode === 'create' ? 'Daftarkan usahamu di sini' : 'Ubah studio' }}</h1>
        <p>{{ $mode === 'create' ? 'Isi data studio atau alat yang mau disewakan. Setelah disimpan, penyewa bisa langsung melihat dan memesan jadwal kosongnya.' : 'Perubahan harga berlaku untuk pesanan baru. Pesanan yang sudah dibuat tidak berubah.' }}</p>
    </div>

    @if ($errors->any())
        <div class="flash flash-err" role="alert" style="margin-bottom:1rem"><x-ico name="alert"/><span>Ada isian yang perlu diperbaiki. Cek bagian yang bertanda merah.</span></div>
    @endif

    <form class="form-stack" method="POST" enctype="multipart/form-data" novalidate
          action="{{ $mode === 'create' ? route('studio-saya.store') : route('studio-saya.update', $studio) }}">
        @csrf
        @if ($mode === 'edit') @method('PUT') @endif

        <section class="form-card">
            <h2>Tentang usahamu</h2>

            <div class="field {{ $err('type') ? 'has-error' : '' }}">
                <span class="label">Yang disewakan</span>
                <div class="radio-cards">
                    <div class="radio-card">
                        <input type="radio" name="type" id="t-ruangan" value="ruangan" @checked($v('type', 'ruangan') === 'ruangan')>
                        <label for="t-ruangan"><x-ico name="store"/><div><strong>Ruangan atau studio</strong><span>Penyewa memakai tempatmu per jam atau per hari.</span></div></label>
                    </div>
                    <div class="radio-card">
                        <input type="radio" name="type" id="t-alat" value="alat" @checked($v('type') === 'alat')>
                        <label for="t-alat"><x-ico name="box"/><div><strong>Alat atau perlengkapan</strong><span>Kamera, lampu, mic, atau peralatan lain.</span></div></label>
                    </div>
                </div>
                @if ($err('type'))<p class="error">{{ $err('type') }}</p>@endif
            </div>

            <div class="row-2">
                <div class="field {{ $err('name') ? 'has-error' : '' }}">
                    <label class="label" for="name">Nama usaha</label>
                    <input class="input" id="name" name="name" value="{{ $v('name') }}" maxlength="120" required autocomplete="off">
                    @if ($err('name'))<p class="error">{{ $err('name') }}</p>@endif
                </div>
                <div class="field {{ $err('category_id') ? 'has-error' : '' }}">
                    <label class="label" for="category_id">Kategori</label>
                    <select class="select" id="category_id" name="category_id" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($kategori as $k)<option value="{{ $k->id }}" @selected((int) $v('category_id') === $k->id)>{{ $k->name }}</option>@endforeach
                    </select>
                    @if ($err('category_id'))<p class="error">{{ $err('category_id') }}</p>@endif
                </div>
            </div>

            <div class="field {{ $err('description') ? 'has-error' : '' }}">
                <label class="label" for="description">Deskripsi</label>
                <textarea class="textarea" id="description" name="description" maxlength="3000" required>{{ $v('description') }}</textarea>
                <p class="help">Ceritakan suasana, ukuran ruang, dan cocok untuk kegiatan apa.</p>
                @if ($err('description'))<p class="error">{{ $err('description') }}</p>@endif
            </div>
        </section>

        <section class="form-card">
            <h2>Lokasi</h2>
            <div class="row-2">
                <div class="field {{ $err('address') ? 'has-error' : '' }}">
                    <label class="label" for="address">Alamat</label>
                    <input class="input" id="address" name="address" value="{{ $v('address') }}" maxlength="255" required autocomplete="street-address">
                    @if ($err('address'))<p class="error">{{ $err('address') }}</p>@endif
                </div>
                <div class="field {{ $err('city') ? 'has-error' : '' }}">
                    <label class="label" for="city">Kota atau daerah</label>
                    <input class="input" id="city" name="city" value="{{ $v('city') }}" maxlength="80" required placeholder="Contoh: Jakarta Selatan">
                    @if ($err('city'))<p class="error">{{ $err('city') }}</p>@endif
                </div>
            </div>
            <div class="field {{ ($err('latitude') || $err('longitude')) ? 'has-error' : '' }}">
                <span class="label">Titik di peta</span>
                <div class="map" data-map-pick data-lat-input="#lat" data-lng-input="#lng" data-coords="#coords" data-lat="{{ $lat }}" data-lng="{{ $lng }}" role="application" aria-label="Peta untuk memilih lokasi studio"></div>
                <input type="hidden" id="lat" name="latitude" value="{{ $lat }}">
                <input type="hidden" id="lng" name="longitude" value="{{ $lng }}">
                <div class="map-tools">
                    <button type="button" class="btn btn-ghost btn-sm" data-map-locate><x-ico name="locate"/> Pakai lokasi saya</button>
                    <span class="help" id="coords">Klik peta atau geser penanda ke lokasi studio.</span>
                </div>
                @if ($err('latitude') || $err('longitude'))<p class="error">{{ $err('latitude') ?: $err('longitude') }}</p>@endif
            </div>
        </section>

        <section class="form-card">
            <h2>Foto</h2>
            <p class="help" style="margin-top:-.6rem">Foto pertama jadi sampul. Maksimal {{ $maksFoto }} foto, masing-masing sampai 5 MB (JPG, PNG, atau WebP).</p>
            <input type="hidden" name="sampul_baru" value="" data-cover-new-input>

            @if ($mode === 'edit' && $studio->photos->count())
                <div class="field">
                    <span class="label">Foto saat ini</span>
                    <input type="hidden" name="sampul" value="" data-cover-input>
                    <div class="thumbs" data-existing>
                        @foreach ($studio->photos as $foto)
                            <div class="thumb" data-thumb data-id="{{ $foto->id }}">
                                <img src="{{ $foto->url() }}" alt="Foto studio {{ $loop->iteration }}">
                                <input type="checkbox" name="hapus_foto[]" value="{{ $foto->id }}" hidden data-delete-check>
                                <button type="button" class="x" data-toggle-delete aria-pressed="false" title="Hapus foto" aria-label="Hapus foto {{ $loop->iteration }}"><x-ico name="trash" style="width:16px;height:16px"/></button>
                                @if ($loop->first)<span class="badge badge-promo cover-tag" data-cover-tag>Sampul</span>
                                @else<button type="button" class="mk" data-make-cover="{{ $foto->id }}">Jadikan sampul</button>@endif
                            </div>
                        @endforeach
                    </div>
                    <p class="help">Tekan ikon sampah untuk menandai foto. Foto yang ditandai "Akan dihapus" baru dibuang saat kamu menyimpan. Tekan lagi untuk membatalkan.</p>
                </div>
            @endif

            <div class="field {{ $errors->has('fotos') || $errors->has('fotos.*') ? 'has-error' : '' }}">
                <span class="label">{{ $mode === 'edit' ? 'Tambah foto baru' : 'Unggah foto' }}</span>
                <label class="dropzone" data-dropzone style="position:relative">
                    <x-ico name="image-plus" class="ico-lg"/>
                    <strong>Pilih foto atau tarik ke sini</strong>
                    <span class="help">Bisa pilih beberapa sekaligus</span>
                    <input type="file" name="fotos[]" multiple accept="image/jpeg,image/png,image/webp" data-photos data-max="{{ $maksFoto }}">
                </label>
                <div class="thumbs" data-previews></div>
                @if ($errors->has('fotos'))<p class="error">{{ $errors->first('fotos') }}</p>@endif
                @foreach ($errors->get('fotos.*') as $pesan)<p class="error">{{ $pesan[0] }}</p>@break @endforeach
            </div>
        </section>

        <section class="form-card">
            <h2>Harga dan jam buka</h2>
            <div class="row-3">
                <div class="field {{ $err('price_hour') ? 'has-error' : '' }}">
                    <label class="label" for="price_hour">Harga per jam</label>
                    <div class="affix"><span class="pre">Rp</span><input class="input" id="price_hour" name="price_hour" type="number" inputmode="numeric" min="1000" step="1000" value="{{ $v('price_hour') }}" required></div>
                    @if ($err('price_hour'))<p class="error">{{ $err('price_hour') }}</p>@endif
                </div>
                <div class="field {{ $err('price_12h') ? 'has-error' : '' }}">
                    <label class="label" for="price_12h">Paket 12 jam <span class="opt">(opsional)</span></label>
                    <div class="affix"><span class="pre">Rp</span><input class="input" id="price_12h" name="price_12h" type="number" inputmode="numeric" min="1000" step="1000" value="{{ $v('price_12h') }}"></div>
                    @if ($err('price_12h'))<p class="error">{{ $err('price_12h') }}</p>@endif
                </div>
                <div class="field {{ $err('price_day') ? 'has-error' : '' }}">
                    <label class="label" for="price_day">Sehari penuh <span class="opt">(opsional)</span></label>
                    <div class="affix"><span class="pre">Rp</span><input class="input" id="price_day" name="price_day" type="number" inputmode="numeric" min="1000" step="1000" value="{{ $v('price_day') }}"></div>
                    @if ($err('price_day'))<p class="error">{{ $err('price_day') }}</p>@endif
                </div>
            </div>
            <div class="row-2">
                <div class="field {{ $err('open_hour') ? 'has-error' : '' }}">
                    <label class="label" for="open_hour">Jam buka</label>
                    <select class="select" id="open_hour" name="open_hour">
                        @for ($h = 0; $h <= 23; $h++)<option value="{{ $h }}" @selected($bukaJam === $h)>{{ sprintf('%02d.00', $h) }}</option>@endfor
                    </select>
                    @if ($err('open_hour'))<p class="error">{{ $err('open_hour') }}</p>@endif
                </div>
                <div class="field {{ $err('close_hour') ? 'has-error' : '' }}">
                    <label class="label" for="close_hour">Jam tutup</label>
                    <select class="select" id="close_hour" name="close_hour">
                        @for ($h = 1; $h <= 24; $h++)<option value="{{ $h }}" @selected($tutupJam === $h)>{{ sprintf('%02d.00', $h) }}</option>@endfor
                    </select>
                    @if ($err('close_hour'))<p class="error">{{ $err('close_hour') }}</p>@endif
                </div>
            </div>
            <p class="help">Jam buka dan tutup berlaku sama setiap hari. Libur khusus bisa diatur lewat jadwal terblokir.</p>
        </section>

        <section class="form-card">
            <h2>Detail untuk penyewa</h2>
            <div class="row-2">
                <div class="field {{ $err('whatsapp') ? 'has-error' : '' }}">
                    <label class="label" for="whatsapp">Nomor WhatsApp</label>
                    <input class="input" id="whatsapp" name="whatsapp" type="tel" inputmode="tel" value="{{ $v('whatsapp') }}" required placeholder="081234567890" autocomplete="tel">
                    @if ($err('whatsapp'))<p class="error">{{ $err('whatsapp') }}</p>@endif
                </div>
                <div class="field {{ $err('capacity') ? 'has-error' : '' }}">
                    <label class="label" for="capacity">Kapasitas orang <span class="opt">(opsional)</span></label>
                    <input class="input" id="capacity" name="capacity" type="number" inputmode="numeric" min="1" value="{{ $v('capacity') }}">
                    @if ($err('capacity'))<p class="error">{{ $err('capacity') }}</p>@endif
                </div>
            </div>
            <div class="field {{ $err('facilities') ? 'has-error' : '' }}">
                <label class="label" for="facilities">Fasilitas atau isi sewa <span class="opt">(opsional)</span></label>
                <textarea class="textarea" id="facilities" name="facilities" placeholder="Satu per baris, misalnya:&#10;Lampu studio 3 titik&#10;Backdrop putih&#10;AC">{{ $v('facilities') }}</textarea>
                @if ($err('facilities'))<p class="error">{{ $err('facilities') }}</p>@endif
            </div>
            <div class="field {{ $err('rules') ? 'has-error' : '' }}">
                <label class="label" for="rules">Aturan studio <span class="opt">(opsional)</span></label>
                <textarea class="textarea" id="rules" name="rules" placeholder="Satu per baris, misalnya:&#10;Datang 10 menit sebelum jadwal&#10;Dilarang makan di area studio">{{ $v('rules') }}</textarea>
                @if ($err('rules'))<p class="error">{{ $err('rules') }}</p>@endif
            </div>
            <div class="field {{ $err('cancellation_policy') ? 'has-error' : '' }}">
                <label class="label" for="cancellation_policy">Kebijakan pembatalan <span class="opt">(opsional)</span></label>
                <textarea class="textarea" id="cancellation_policy" name="cancellation_policy" style="min-height:80px">{{ $v('cancellation_policy') }}</textarea>
                @if ($err('cancellation_policy'))<p class="error">{{ $err('cancellation_policy') }}</p>@endif
            </div>
        </section>

        <div class="form-actions">
            <a class="btn btn-ghost btn-lg" href="{{ route('studio-saya.index') }}">Batal</a>
            <button class="btn btn-primary btn-lg" type="submit">{{ $mode === 'create' ? 'Daftarkan studio' : 'Simpan perubahan' }}</button>
        </div>
    </form>
</div>
@endsection
