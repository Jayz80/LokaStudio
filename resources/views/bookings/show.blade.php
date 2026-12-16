@extends('layouts.app')

@section('title', 'Pesanan ' . $booking->code)

@section('content')
@php
    $s = $booking->studio;
    $menunggu = $booking->status === 'menunggu_bayar';
    $wa = preg_replace('/^0/', '62', preg_replace('/\D/', '', $s->whatsapp));
@endphp
<div class="wrap">
    <nav class="crumbs" aria-label="Jejak halaman">
        <a href="{{ route('home') }}">Beranda</a> <x-ico name="chevron-right" style="width:14px;height:14px"/>
        <a href="{{ route('pesanan.index') }}">Pesanan saya</a> <x-ico name="chevron-right" style="width:14px;height:14px"/>
        <span>{{ $booking->code }}</span>
    </nav>
    <div class="page-head">
        <h1 style="font-size:clamp(2rem,1.5rem + 2vw,3rem)">{{ $menunggu ? 'Selesaikan pembayaran' : 'Detail pesanan' }}</h1>
        @unless ($sebagaiPenyewa)<p>Pesanan dari {{ $booking->user->name }}.</p>@endunless
    </div>

    <div class="order-grid" @if ($menunggu && $sebagaiPenyewa) data-poll="{{ route('pesanan.status', $booking) }}" data-status="{{ $booking->status }}" @endif>
        <article class="ticket">
            <div class="ticket-top">
                <div class="who">
                    <img src="{{ $s->coverUrl() }}" alt="" width="60" height="60">
                    <div>
                        <h3><a href="{{ route('studio.show', $s) }}" style="color:inherit;text-decoration:none">{{ $s->name }}</a></h3>
                        <div class="small muted">{{ $s->address }}, {{ $s->city }}</div>
                    </div>
                </div>
                <div><span class="badge {{ $booking->statusClass() }}" data-status-badge>{{ $booking->statusLabel() }}</span></div>
                <div>
                    <div class="muted small">Jadwal</div>
                    <div class="big-time">{{ \App\Support\Fmt::tanggal($booking->start_at) }}</div>
                    <div class="big-time" style="color:var(--cobalt)">{{ \App\Support\Fmt::jam((int) $booking->start_at->format('G')) }} sampai {{ \App\Support\Fmt::jam((int) $booking->start_at->format('G') + $booking->durasiJam()) }}</div>
                </div>
            </div>
            <div class="ticket-cut" aria-hidden="true"></div>
            <div class="ticket-bottom">
                <div class="ticket-code">
                    <span class="muted small">Kode pesanan</span>
                    <code>{{ $booking->code }}</code>
                    <button type="button" class="btn btn-ghost btn-sm" data-copy="{{ $booking->code }}"><x-ico name="copy"/> <span data-copy-label>Salin</span></button>
                </div>
                <dl class="kv">
                    <div><dt>Durasi</dt><dd>{{ $booking->durasiJam() }} jam</dd></div>
                    <div><dt>Paket</dt><dd>{{ ['jam' => 'Per jam', '12jam' => 'Paket 12 jam', 'hari' => 'Sehari penuh'][$booking->package] ?? $booking->package }}</dd></div>
                    <div><dt>Harga</dt><dd>@rp($booking->base_price)</dd></div>
                    @if ($booking->discount_amount > 0)<div><dt>Diskon</dt><dd style="color:var(--ok)">-@rp($booking->discount_amount)</dd></div>@endif
                    <div><dt>Total</dt><dd style="font:700 1.3rem var(--f-display)">@rp($booking->total_price)</dd></div>
                </dl>
            </div>
        </article>

        <aside style="display:grid;gap:1rem;align-content:start">
            @if ($menunggu && $sebagaiPenyewa)
                <div class="countdown" role="timer" aria-live="off">
                    <x-ico name="clock" class="ico-lg"/>
                    <div><div class="small">Sisa waktu pembayaran</div><strong data-countdown="{{ $booking->expires_at->toIso8601String() }}">--:--</strong></div>
                </div>

                <div class="pay-panel">
                    <h2>Bayar lewat QR</h2>
                    @if ($modeBayar === 'simulasi')
                        <div class="demo-note">Mode demo. Pembayaran QRIS asli aktif setelah akun payment gateway dihubungkan. Untuk mencoba alurnya, gunakan tombol simulasi di bawah.</div>
                        <div class="qr-box">
                            <x-ico name="ticket" class="ico-lg"/>
                            <strong>@rp($booking->total_price)</strong>
                            <span class="small muted">Nominal yang akan dibayar</span>
                        </div>
                        <form method="POST" action="{{ route('pesanan.bayar-demo', $booking) }}" data-confirm="Ini hanya simulasi. Pesanan akan langsung berstatus dikonfirmasi tanpa uang sungguhan." data-confirm-label="Simulasikan">
                            @csrf
                            <button class="btn btn-primary btn-lg btn-block" type="submit">Simulasikan pembayaran berhasil</button>
                        </form>
                    @else
                        <div class="qr-box">
                            <x-ico name="ticket" class="ico-lg"/>
                            <strong>@rp($booking->total_price)</strong>
                            <span class="small muted">QR pembayaran akan tampil di sini.</span>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('pesanan.batal', $booking) }}" data-confirm="Jadwal yang kamu tahan akan dilepas dan bisa dipesan orang lain." data-confirm-label="Batalkan pesanan">
                        @csrf
                        <button class="btn btn-danger btn-block" type="submit">Batalkan pesanan</button>
                    </form>
                </div>
            @elseif ($booking->status === 'dikonfirmasi')
                <div class="state is-ok">
                    <x-ico name="check" class="ico-lg"/>
                    <div>
                        <h3>Pesanan dikonfirmasi</h3>
                        <p>Datang sesuai jadwal dan tunjukkan kode <strong>{{ $booking->code }}</strong> ke penyedia. Perlu mengubah jadwal? Hubungi penyedia langsung.</p>
                    </div>
                </div>
                @if ($sebagaiPenyewa)
                    <a class="btn btn-primary btn-block" target="_blank" rel="noopener" href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Halo, saya pemesan ' . $booking->code . ' di LokaStudio.') }}"><x-ico name="chat"/> Hubungi penyedia lewat WhatsApp</a>
                    @if ($booking->start_at->isFuture())
                        <form method="POST" action="{{ route('pesanan.batal', $booking) }}" data-confirm="Jadwal akan dilepas. Pengembalian dana diurus langsung dengan penyedia. {{ $s->cancellation_policy }}" data-confirm-label="Batalkan pesanan">
                            @csrf
                            <button class="btn btn-danger btn-block" type="submit">Batalkan pesanan</button>
                        </form>
                    @endif
                @endif
            @elseif ($booking->status === 'selesai')
                <div class="state is-ok"><x-ico name="check" class="ico-lg"/><div><h3>Pesanan selesai</h3><p>Terima kasih sudah memakai LokaStudio.</p></div></div>
            @else
                <div class="state is-off">
                    <x-ico name="info" class="ico-lg"/>
                    <div>
                        <h3>{{ $booking->statusLabel() }}</h3>
                        <p>{{ $booking->status === 'kedaluwarsa' ? 'Waktu pembayaran habis dan jadwal sudah dilepas.' : 'Pesanan ini tidak aktif lagi.' }}</p>
                    </div>
                </div>
                @if ($sebagaiPenyewa)<a class="btn btn-primary btn-block" href="{{ route('studio.show', $s) }}#pesan">Pesan jadwal lain</a>@endif
            @endif
        </aside>
    </div>
</div>
@endsection
