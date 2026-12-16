<div class="order-item">
<a class="order-row" href="{{ route('pesanan.show', $b) }}">
    <img src="{{ $b->studio->coverUrl() }}" alt="" loading="lazy" width="72" height="72">
    <div>
        <h3>{{ $b->studio->name }}</h3>
        <div class="meta">
            <span><x-ico name="calendar" style="width:15px;height:15px;display:inline;vertical-align:-3px"/> {{ \App\Support\Fmt::tanggalPendek($b->start_at) }}</span>
            <span>{{ $b->start_at->format('H.i') }} sampai {{ $b->end_at->format('H.i') }}</span>
            <span>{{ $b->code }}</span>
        </div>
        <div class="end">
            <span class="badge {{ $b->statusClass() }}">{{ $b->statusLabel() }}</span>
            <strong>@rp($b->total_price)</strong>
        </div>
    </div>
</a>
    <div class="order-actions">
        @if ($b->status === 'menunggu_bayar')
            <a class="btn btn-primary btn-sm" href="{{ route('pesanan.show', $b) }}">Bayar sekarang</a>
        @endif
        <a class="btn btn-ghost btn-sm" href="{{ route('pesanan.show', $b) }}">Lihat detail</a>
        @if ($b->status === 'menunggu_bayar')
            <form method="POST" action="{{ route('pesanan.batal', $b) }}" data-confirm="Jadwal yang kamu tahan akan dilepas dan bisa dipesan orang lain." data-confirm-label="Batalkan pesanan">
                @csrf
                <button class="btn btn-danger btn-sm" type="submit">Batalkan pesanan</button>
            </form>
        @endif
    </div>
</div>
