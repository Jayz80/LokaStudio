@extends('layouts.app')

@section('title', 'Studio saya')

@section('content')
<div class="wrap">
    <div class="page-head" style="display:flex;gap:1rem;align-items:end;justify-content:space-between;flex-wrap:wrap">
        <div>
            <h1 style="font-size:clamp(2rem,1.5rem + 2vw,3rem)">Studio saya</h1>
            <p>Atur harga, jam buka, dan foto studiomu. Pesanan masuk lewat halaman Pesanan.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('studio-saya.create') }}"><x-ico name="plus"/> Daftarkan studio baru</a>
    </div>

    @if ($studios->isEmpty())
        <div class="empty" style="margin-bottom:3rem">
            <x-ico name="store" class="ico-lg"/>
            <h3>Kamu belum mendaftarkan studio</h3>
            <p>Daftarkan ruangan atau alat yang bisa disewa. Cukup isi data, unggah foto, dan tentukan harga.</p>
            <a class="btn btn-primary" href="{{ route('studio-saya.create') }}">Daftarkan studio pertamaku</a>
        </div>
    @else
        <div class="my-list">
            @foreach ($studios as $s)
                @php
                    $kelas = ['aktif' => 'is-ok', 'menunggu' => 'is-menunggu', 'ditolak' => 'is-bad', 'nonaktif' => 'is-off'][$s->status] ?? '';
                    $label = ['aktif' => 'Aktif', 'menunggu' => 'Menunggu persetujuan', 'ditolak' => 'Ditolak', 'nonaktif' => 'Nonaktif'][$s->status] ?? $s->status;
                @endphp
                <article class="my-row">
                    <img src="{{ $s->coverUrl() }}" alt="" loading="lazy" width="240" height="180">
                    <div>
                        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
                            <h3>{{ $s->name }}</h3>
                            <span class="badge {{ $kelas }}">{{ $label }}</span>
                        </div>
                        <div class="meta">
                            <span>{{ $s->category->name }}</span>
                            <span>{{ $s->city }}</span>
                            <span>@rp($s->price_hour) per jam</span>
                            <span>{{ \App\Support\Fmt::jam($s->openHour()) }} sampai {{ \App\Support\Fmt::jam($s->closeHour()) }}</span>
                        </div>
                        @if ($s->status === 'ditolak' && $s->rejection_note)
                            <p class="small" style="color:var(--bad);margin-top:.4rem">Alasan: {{ $s->rejection_note }}</p>
                        @endif
                    </div>
                    <div class="my-actions">
                        <a class="btn btn-ghost btn-sm" href="{{ route('studio.show', $s) }}">Lihat</a>
                        <a class="btn btn-ghost btn-sm" href="{{ route('studio-saya.edit', $s) }}"><x-ico name="edit"/> Ubah</a>
                        @if (in_array($s->status, ['aktif', 'nonaktif']))
                            <form method="POST" action="{{ route('studio-saya.status', $s) }}" @if ($s->status === 'aktif') data-confirm="Studio tidak akan tampil di pencarian dan tidak bisa dipesan sampai kamu mengaktifkannya lagi." data-confirm-label="Nonaktifkan" @endif>
                                @csrf @method('PATCH')
                                <button class="btn btn-sm {{ $s->status === 'aktif' ? 'btn-danger' : 'btn-primary' }}" type="submit"><x-ico name="power"/> {{ $s->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
