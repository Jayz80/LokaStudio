<?php

namespace App\Services;

use App\Models\Studio;
use App\Support\Fmt;
use Illuminate\Pagination\LengthAwarePaginator;

class StudioSearch
{
    public function cari(array $f, int $page = 1, ?int $perPage = null): LengthAwarePaginator
    {
        $perPage ??= (int) config('lokastudio.per_page');

        $q = Studio::query()->aktif()->with(['category', 'photos', 'promos']);

        if (! empty($f['q'])) {
            $kata = '%' . trim($f['q']) . '%';
            $q->where(function ($w) use ($kata) {
                $w->where('name', 'like', $kata)
                  ->orWhere('description', 'like', $kata)
                  ->orWhere('address', 'like', $kata)
                  ->orWhere('city', 'like', $kata)
                  ->orWhere('facilities', 'like', $kata);
            });
        }
        if (! empty($f['kategori'])) {
            $q->whereHas('category', fn ($c) => $c->where('slug', $f['kategori']));
        }
        if (! empty($f['jenis']) && in_array($f['jenis'], ['ruangan', 'alat'], true)) {
            $q->where('type', $f['jenis']);
        }
        if (! empty($f['kota'])) {
            $q->where('city', $f['kota']);
        }
        if (! empty($f['maks']) && (int) $f['maks'] > 0) {
            $q->where('price_hour', '<=', (int) $f['maks']);
        }

        $hasil = $q->get();

        if (! empty($f['promo'])) {
            $hasil = $hasil->filter(fn (Studio $s) => $s->promoAktif() !== null);
        }

        $adaLokasi = isset($f['lat'], $f['lng']) && is_numeric($f['lat']) && is_numeric($f['lng']);
        if ($adaLokasi) {
            $hasil->each(fn (Studio $s) => $s->jarak_km = Fmt::haversine((float) $f['lat'], (float) $f['lng'], $s->latitude, $s->longitude));
        }

        $urut = $f['urut'] ?? ($adaLokasi ? 'terdekat' : 'rating');
        if ($urut === 'terdekat' && ! $adaLokasi) {
            $urut = 'rating';
        }

        $hasil = match ($urut) {
            'terdekat' => $hasil->sortBy('jarak_km'),
            'termurah' => $hasil->sortBy('price_hour'),
            'terbaru' => $hasil->sortByDesc('id'),
            default => $hasil->sortByDesc(fn (Studio $s) => [$s->avg_rating, $s->review_count]),
        };

        $total = $hasil->count();
        $item = $hasil->values()->slice(($page - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator($item, $total, $perPage, $page, [
            'path' => route('studio.index'),
        ]);
    }
}
