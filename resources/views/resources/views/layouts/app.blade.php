<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'LokaStudio') | Every Studio, One Click Away</title>
    <meta name="description" content="@yield('description', 'LokaStudio: sewa studio foto, konten, musik, dan gerak. Every Studio, One Click Away.')">
    <meta name="theme-color" content="#043AC7">

    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="LokaStudio">
    <meta property="og:title" content="@yield('title', 'LokaStudio') | Every Studio, One Click Away">
    <meta property="og:description" content="Sewa studio kreatif di sekitarmu. Lihat jadwal kosong, pesan, dan bayar lewat QR.">
    <meta property="og:image" content="{{ asset('images/og-image.png') }}">
    <meta name="twitter:card" content="summary_large_image">

    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eef4ff', 100: '#dbe6ff', 200: '#b9cfff', 300: '#88adff',
                            400: '#4f81f5', 500: '#1a56e0', 600: '#043AC7', 700: '#032F9F',
                            800: '#052A7C', 900: '#0a2160'
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-800">

<header class="bg-white border-b border-slate-200 sticky top-0 z-40">
    <div class="max-w-6xl mx-auto px-4 h-[72px] flex items-center justify-between gap-4">
        <a href="{{ route('home') }}" class="flex items-center gap-2">
            <img src="{{ asset('images/logo.png') }}" alt="Logo LokaStudio" class="h-14 w-auto">
            <span class="hidden sm:inline font-bold text-xl text-brand-700">LokaStudio</span>
        </a>

        <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
            <a href="#" class="hover:text-brand-700">Jelajah Studio</a>
            <a href="#" class="hover:text-brand-700">Promo</a>
        </nav>

        <div class="flex items-center gap-3">
            @auth
                <details class="relative">
                    <summary class="list-none cursor-pointer flex items-center gap-2">
                        <span class="w-9 h-9 rounded-full bg-brand-600 text-white flex items-center justify-center text-sm font-semibold">
                            {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="hidden sm:inline text-sm font-medium">{{ auth()->user()->name }}</span>
                    </summary>
                    <div class="absolute right-0 mt-2 w-56 bg-white border border-slate-200 rounded-xl shadow-lg py-1 text-sm">
                        <a href="#" class="block px-4 py-2 hover:bg-slate-50">Pesanan saya</a>
                        <a href="#" class="block px-4 py-2 hover:bg-slate-50">Studio</a>
                        <a href="#" class="block px-4 py-2 hover:bg-slate-50">Notifikasi</a>
                        <a href="#" class="block px-4 py-2 hover:bg-slate-50">Profil</a>
                        @if (auth()->user()->role === 'admin')
                            <a href="/admin" class="block px-4 py-2 hover:bg-slate-50 text-brand-700">Panel admin</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 mt-1">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 hover:bg-slate-50 text-red-600">Keluar</button>
                        </form>
                    </div>
                </details>
            @else
                <a href="{{ route('login') }}" class="text-sm font-medium text-slate-700 hover:text-brand-700">Masuk</a>
                <a href="{{ route('register') }}" class="text-sm font-medium bg-brand-600 text-white px-4 py-2 rounded-lg hover:bg-brand-700">Daftar</a>
            @endauth
        </div>
    </div>
</header>

@if (session('status'))
    <div class="max-w-6xl mx-auto w-full px-4 mt-4">
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">
            {{ session('status') }}
        </div>
    </div>
@endif

<main class="flex-1">
    @yield('content')
</main>

<footer class="bg-white border-t border-slate-200 mt-12">
    <div class="max-w-6xl mx-auto px-4 py-6 text-sm text-slate-500 flex flex-col sm:flex-row justify-between gap-2">
        <span>&copy; {{ date('Y') }} LokaStudio. Every Studio, One Click Away.</span>
        <span>PHKM 2027 &middot; Fakultas Ilmu Komputer, Universitas Mercu Buana</span>
    </div>
</footer>

</body>
</html>
