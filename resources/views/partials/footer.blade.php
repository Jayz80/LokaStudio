<footer class="site-footer">
    <div class="wrap">
        <div class="foot-brand">
            <img src="{{ asset('images/logo.png') }}" alt="LokaStudio" width="62" height="56">
            <div>
                <strong style="color:#fff;font-family:var(--f-display);font-size:1.15rem">LokaStudio</strong>
                <div class="small">Every Studio, One Click Away</div>
            </div>
        </div>
        <nav class="foot-links" aria-label="Tautan footer">
            <a href="{{ route('studio.index') }}">Jelajah studio</a>
            <a href="{{ auth()->check() ? route('studio-saya.create') : route('register', ['next' => '/studio-saya/baru']) }}">Daftarkan studio</a>
            @auth<a href="{{ route('pesanan.index') }}">Pesanan saya</a>@else<a href="{{ route('login') }}">Masuk</a>@endauth
        </nav>
        <p class="foot-note">Karya PHKM 2027, Fakultas Ilmu Komputer, Universitas Mercu Buana. Pembayaran pada versi pameran berjalan dalam mode simulasi.</p>
    </div>
</footer>
