<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Studio;
use App\Services\AvailabilityService;
use Illuminate\Support\Carbon;

class HomeController extends Controller
{
    public function index(AvailabilityService $availability)
    {
        $kategori = Category::withCount(['studios' => fn ($q) => $q->aktif()])->orderBy('id')->get();

        $pilihan = Studio::aktif()
            ->with(['category', 'photos', 'promos'])
            ->orderByDesc('avg_rating')
            ->orderByDesc('review_count')
            ->limit(8)
            ->get();

        // Studio untuk kartu "pita jadwal" di hero: yang punya jam kosong hari ini atau besok.
        $live = null;
        $liveFrames = [];
        $liveTanggal = null;
        foreach ($pilihan as $kandidat) {
            foreach ([Carbon::today(), Carbon::tomorrow()] as $hari) {
                $frames = $availability->frames($kandidat, $hari);
                if ($availability->jumlahKosong($frames) > 0) {
                    $live = $kandidat;
                    $liveFrames = $frames;
                    $liveTanggal = $hari;
                    break 2;
                }
            }
        }

        $kota = Studio::aktif()->distinct()->orderBy('city')->pluck('city');
        $promo = $pilihan->filter(fn (Studio $s) => $s->promoAktif() !== null)->take(4);

        return view('home', compact('kategori', 'pilihan', 'live', 'liveFrames', 'liveTanggal', 'kota', 'promo'));
    }
}
