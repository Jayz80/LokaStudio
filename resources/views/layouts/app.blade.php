<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@hasSection('title') @yield('title') | LokaStudio @else LokaStudio | Every Studio, One Click Away @endif</title>
    <meta name="description" content="@yield('description', 'LokaStudio: sewa studio foto, konten, musik, dan gerak. Lihat jam yang masih kosong, pesan, dan bayar lewat QR.')">
    <meta name="theme-color" content="#043AC7">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="LokaStudio">
    <meta property="og:title" content="@yield('title', 'LokaStudio') | Every Studio, One Click Away">
    <meta property="og:description" content="Sewa studio kreatif di sekitarmu. Lihat jam kosong, pesan, dan bayar lewat QR.">
    <meta property="og:image" content="{{ asset('images/og-image.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="preload" href="{{ asset('fonts/bricolage-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/figtree-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/lokastudio.css') }}?v={{ @filemtime(public_path('css/lokastudio.css')) }}">
    @stack('head')
</head>
<body class="has-tabbar @yield('body_class')">
@include('partials.icons')
@include('partials.header')

<main id="isi">
    @include('partials.flash')
    @yield('content')
</main>

@include('partials.footer')
@include('partials.tabbar')

<dialog id="confirm-dialog" class="dlg" aria-labelledby="confirm-title">
    <div class="dlg-body">
        <h3 id="confirm-title">Yakin?</h3>
        <p class="muted" data-confirm-text></p>
    </div>
    <div class="dlg-actions">
        <button type="button" class="btn btn-ghost" data-confirm-cancel>Kembali</button>
        <button type="button" class="btn btn-primary" data-confirm-ok>Lanjutkan</button>
    </div>
</dialog>

<script src="{{ asset('js/lokastudio.js') }}?v={{ @filemtime(public_path('js/lokastudio.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
