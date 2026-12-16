<nav class="tabbar" aria-label="Navigasi bawah">
    <a class="tab" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif><x-ico name="home" class="ico-lg"/>Beranda</a>
    <a class="tab" href="{{ route('studio.index') }}" @if (request()->routeIs('studio.*')) aria-current="page" @endif><x-ico name="compass" class="ico-lg"/>Jelajah</a>
    @auth
        <a class="tab" href="{{ route('pesanan.index') }}" @if (request()->routeIs('pesanan.*')) aria-current="page" @endif><x-ico name="ticket" class="ico-lg"/>Pesanan</a>
        <a class="tab" href="{{ route('studio-saya.index') }}" @if (request()->routeIs('studio-saya.*')) aria-current="page" @endif><x-ico name="store" class="ico-lg"/>Studio</a>
        <a class="tab" href="{{ route('profil.edit') }}" @if (request()->routeIs('profil.*')) aria-current="page" @endif><x-ico name="user" class="ico-lg"/>Akun</a>
    @else
        <a class="tab" href="{{ route('register', ['next' => '/studio-saya/baru']) }}"><x-ico name="store" class="ico-lg"/>Daftarkan</a>
        <a class="tab" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif><x-ico name="user" class="ico-lg"/>Masuk</a>
    @endauth
</nav>
