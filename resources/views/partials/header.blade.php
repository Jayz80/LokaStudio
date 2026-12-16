@php $u = auth()->user(); @endphp
<header class="site-header">
    <div class="wrap">
        <a href="{{ route('home') }}" class="brand" aria-label="LokaStudio, ke beranda">
            <img src="{{ asset('images/logo.png') }}" alt="" width="60" height="54">
            <span class="brand-name hide-sm">LokaStudio</span>
        </a>

        <nav class="nav" aria-label="Menu utama">
            <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
            <a href="{{ route('studio.index') }}" @if (request()->routeIs('studio.*')) aria-current="page" @endif>Jelajah studio</a>
            @auth
                <a href="{{ route('pesanan.index') }}" @if (request()->routeIs('pesanan.*')) aria-current="page" @endif>Pesanan saya</a>
                <a href="{{ route('studio-saya.index') }}" @if (request()->routeIs('studio-saya.*')) aria-current="page" @endif>Studio saya</a>
            @else
                <a href="{{ route('register', ['next' => '/studio-saya/baru']) }}">Daftarkan studio</a>
            @endauth
        </nav>

        <div class="header-actions">
            <a href="{{ route('studio.index') }}#cari" class="btn btn-ghost btn-icon btn-sm" aria-label="Cari studio" style="min-height:44px"><x-ico name="search"/></a>
            @auth
                <div class="menu" data-menu>
                    <button type="button" class="menu-btn" aria-haspopup="true" aria-expanded="false" data-menu-btn>
                        <span class="avatar">{{ $u->initial() }}</span>
                        <span class="hide-sm">{{ \Illuminate\Support\Str::words($u->name, 1, '') }}</span>
                        <x-ico name="chevron-down" class="hide-sm" style="width:16px;height:16px"/>
                    </button>
                    <div class="menu-panel" role="menu">
                        <div class="who"><strong>{{ $u->name }}</strong>{{ $u->email }}</div>
                        <div class="sep"></div>
                        <a href="{{ route('pesanan.index') }}" role="menuitem"><x-ico name="ticket"/> Pesanan saya</a>
                        <a href="{{ route('studio-saya.index') }}" role="menuitem"><x-ico name="store"/> Studio saya</a>
                        <a href="{{ route('notifikasi.index') }}" role="menuitem"><x-ico name="info"/> Notifikasi @php $baru = \App\Models\AppNotification::where('user_id', $u->id)->whereNull('read_at')->count(); @endphp @if ($baru)<span class="badge badge-promo">{{ $baru }}</span>@endif</a>
                        <a href="{{ route('profil.edit') }}" role="menuitem"><x-ico name="user"/> Profil</a>
                        @if ($u->isAdmin())
                            <a href="{{ url('/admin') }}" role="menuitem"><x-ico name="shield"/> Panel admin</a>
                        @endif
                        <div class="sep"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="danger" role="menuitem"><x-ico name="logout"/> Keluar</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost btn-sm hide-sm" style="min-height:44px">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm" style="min-height:44px">Daftar</a>
            @endauth
        </div>
    </div>
</header>
