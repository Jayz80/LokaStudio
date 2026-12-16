@props(['studio'])
@php
    $promo = $studio->promoAktif();
    $harga = $studio->price_hour;
    $akhir = $promo ? $studio->hargaSetelahPromo($harga) : $harga;
    $jarak = \App\Support\Fmt::km($studio->jarak_km);
@endphp
<a href="{{ route('studio.show', $studio) }}" class="s-card">
    <div class="s-card-media">
        <img src="{{ $studio->coverUrl() }}" alt="Foto {{ $studio->name }}" loading="lazy" width="640" height="480">
        <div class="badges">
            @if ($promo)<span class="badge badge-promo"><x-ico name="tag" style="width:14px;height:14px"/> Diskon {{ $promo->percent }}%</span>@endif
            @if ($studio->type === 'alat')<span class="badge badge-type">Sewa alat</span>@endif
        </div>
    </div>
    <div class="s-card-body">
        <h3>{{ $studio->name }}</h3>
        <div class="s-meta">
            <span><x-ico name="pin"/> {{ $studio->city }}@if ($jarak), {{ $jarak }}@endif</span>
            <span class="rating"><x-ico name="star"/> @if ($studio->review_count > 0){{ number_format($studio->avg_rating, 1, ',', '.') }} <span class="muted xs" style="font-weight:500">({{ $studio->review_count }})</span>@else<span class="muted" style="font-weight:500">Baru</span>@endif</span>
        </div>
        <div class="s-price">
            <strong>@rp($akhir)</strong>
            @if ($promo)<s>@rp($harga)</s>@endif
            <span>per jam</span>
        </div>
    </div>
</a>
