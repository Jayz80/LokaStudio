<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Studio;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use App\Services\StudioSearch;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class StudioController extends Controller
{
    public function index(Request $r, StudioSearch $search)
    {
        $f = $r->only(['q', 'kategori', 'jenis', 'kota', 'maks', 'promo', 'urut', 'lat', 'lng']);
        $hasil = $search->cari($f, max(1, (int) $r->query('page', 1)))
            ->appends($r->except('page'));

        $kategori = Category::orderBy('id')->get();
        $kota = Studio::aktif()->distinct()->orderBy('city')->pluck('city');

        return view('studios.index', compact('hasil', 'f', 'kategori', 'kota'));
    }

    public function show(Request $r, Studio $studio)
    {
        $this->pastikanTampil($r, $studio);

        $studio->load(['category', 'photos', 'promos', 'owner']);
        $reviews = $studio->reviews()->with('user')->latest()->limit(6)->get();
        $milikSendiri = $r->user() && $r->user()->id === $studio->owner_id;

        return view('studios.show', [
            'studio' => $studio,
            'reviews' => $reviews,
            'promo' => $studio->promoAktif(),
            'milikSendiri' => $milikSendiri,
            'minTanggal' => Carbon::today()->format('Y-m-d'),
            'maksTanggal' => Carbon::today()->addDays((int) config('lokastudio.horizon_days'))->format('Y-m-d'),
        ]);
    }

    public function jadwal(Request $r, Studio $studio, AvailabilityService $availability)
    {
        $this->pastikanTampil($r, $studio);
        $data = $r->validate(['tanggal' => ['required', 'date_format:Y-m-d']]);
        $tanggal = Carbon::createFromFormat('Y-m-d', $data['tanggal'])->startOfDay();

        if ($tanggal->lt(Carbon::today()) || $tanggal->gt(Carbon::today()->addDays((int) config('lokastudio.horizon_days')))) {
            return response()->json(['message' => 'Tanggal di luar jangkauan pemesanan.'], 422);
        }

        $frames = $availability->frames($studio, $tanggal);

        return response()->json([
            'tanggal' => $tanggal->format('Y-m-d'),
            'label' => Fmt::tanggal($tanggal),
            'open' => $studio->openHour(),
            'close' => $studio->closeHour(),
            'kosong' => $availability->jumlahKosong($frames),
            'frames' => $frames,
        ]);
    }

    public function harga(Request $r, Studio $studio, PricingService $pricing, AvailabilityService $availability)
    {
        $this->pastikanTampil($r, $studio);
        $data = $r->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'mulai' => ['required', 'integer', 'between:0,23'],
            'selesai' => ['required', 'integer', 'between:1,24'],
        ]);
        $mulai = (int) $data['mulai'];
        $selesai = (int) $data['selesai'];

        if ($mulai < $studio->openHour() || $selesai > $studio->closeHour() || $selesai <= $mulai) {
            return response()->json(['ok' => false, 'message' => 'Jam di luar jam operasional.'], 422);
        }

        // Pastikan semua jam di rentang masih kosong.
        $tanggal = Carbon::createFromFormat('Y-m-d', $data['tanggal'])->startOfDay();
        foreach ($availability->frames($studio, $tanggal) as $fr) {
            if ($fr['hour'] >= $mulai && $fr['hour'] < $selesai && $fr['status'] !== 'open') {
                return response()->json(['ok' => false, 'message' => 'Ada jam di rentang itu yang sudah terisi.'], 422);
            }
        }

        $h = $pricing->hitung($studio, $mulai, $selesai);

        return response()->json([
            'ok' => true,
            'jam' => $h['jam'],
            'jam_label' => Fmt::jam($mulai) . ' sampai ' . Fmt::jam($selesai),
            'package_label' => $h['package_label'],
            'rincian' => $h['rincian'],
            'base' => Fmt::rp($h['base']),
            'diskon' => $h['diskon'] > 0 ? '-' . Fmt::rp($h['diskon']) : null,
            'promo' => $h['promo'],
            'total' => Fmt::rp($h['total']),
            'total_angka' => $h['total'],
        ]);
    }

    private function pastikanTampil(Request $r, Studio $studio): void
    {
        $u = $r->user();
        $boleh = $studio->status === 'aktif' || ($u && ($u->id === $studio->owner_id || $u->isAdmin()));
        abort_unless($boleh, 404);
    }
}
