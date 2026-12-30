<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Studio;
use App\Services\BookingService;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $r)
    {
        $semua = $r->user()->bookings()->with(['studio.photos'])->latest()->get();
        $semua->each->segarkan();

        $berjalan = $semua->filter(fn (Booking $b) => in_array($b->status, ['menunggu_bayar', 'dikonfirmasi'], true));
        $riwayat = $semua->reject(fn (Booking $b) => in_array($b->status, ['menunggu_bayar', 'dikonfirmasi'], true));

        return view('bookings.index', compact('berjalan', 'riwayat'));
    }

    public function store(Request $r, BookingService $service)
    {
        $data = $r->validate([
            'studio_id' => ['required', 'exists:studios,id'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'mulai' => ['required', 'integer', 'between:0,23'],
            'selesai' => ['required', 'integer', 'between:1,24'],
        ], [
            'required' => 'Pilih tanggal dan jam dulu.',
            'date_format' => 'Format tanggal tidak valid.',
        ]);

        $studio = Studio::findOrFail($data['studio_id']);

        try {
            $booking = $service->buat($r->user(), $studio, $data['tanggal'], (int) $data['mulai'], (int) $data['selesai']);
        } catch (BookingException $e) {
            return redirect()->route('studio.show', $studio)->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('pesanan.show', $booking)
            ->with('status', 'Jadwal ditahan ' . config('lokastudio.hold_minutes') . ' menit. Selesaikan pembayaran sebelum waktunya habis.');
    }

    public function show(Request $r, Booking $booking)
    {
        $this->bolehLihat($r, $booking);
        $booking->segarkan()->load(['studio.photos', 'studio.owner', 'user', 'payments']);

        return view('bookings.show', [
            'booking' => $booking,
            'sebagaiPenyewa' => $booking->user_id === $r->user()->id,
            'modeBayar' => config('lokastudio.payment_mode'),
        ]);
    }

    public function status(Request $r, Booking $booking)
    {
        $this->bolehLihat($r, $booking);
        $booking->segarkan();

        return response()->json([
            'status' => $booking->status,
            'label' => $booking->statusLabel(),
        ]);
    }

    public function batal(Request $r, Booking $booking, BookingService $service, MidtransService $midtrans)
    {
        $this->milikPenyewa($r, $booking);

        try {
            $service->batalkanPenyewa($booking);
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($midtrans->aktif()) {
            $midtrans->tutup($booking->refresh());
        }

        return back()->with('status', 'Pesanan dibatalkan. Jadwal sudah dilepas.');
    }

    public function bayarDemo(Request $r, Booking $booking, BookingService $service)
    {
        $this->milikPenyewa($r, $booking);
        abort_unless(config('lokastudio.payment_mode') === 'simulasi', 404);

        if (! $service->tandaiLunas($booking)) {
            return back()->with('error', 'Waktu pembayaran sudah habis atau pesanan tidak bisa dibayar.');
        }

        return redirect()->route('pesanan.show', $booking)->with('status', 'Pembayaran diterima. Pesananmu dikonfirmasi.');
    }

    private function milikPenyewa(Request $r, Booking $booking): void
    {
        abort_unless($booking->user_id === $r->user()->id, 403);
    }

    private function bolehLihat(Request $r, Booking $booking): void
    {
        $u = $r->user();
        $boleh = $booking->user_id === $u->id
            || $booking->studio()->where('owner_id', $u->id)->exists()
            || $u->isAdmin();
        abort_unless($boleh, 403);
    }
}
