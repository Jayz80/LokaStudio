<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Studio;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(private PricingService $pricing)
    {
    }

    /**
     * Buat booking dan kunci jadwal dalam satu transaksi.
     */
    public function buat(User $user, Studio $studio, string $tanggal, int $mulai, int $selesai): Booking
    {
        if ($user->is_blocked) {
            throw new BookingException('Akunmu sedang diblokir. Hubungi admin LokaStudio.');
        }
        if ($studio->status !== 'aktif') {
            throw new BookingException('Studio ini sedang tidak menerima pesanan.');
        }
        if ($studio->owner_id === $user->id) {
            throw new BookingException('Kamu tidak bisa memesan studio milikmu sendiri.');
        }

        $date = Carbon::createFromFormat('Y-m-d', $tanggal)->startOfDay();

        if ($mulai < $studio->openHour() || $selesai > $studio->closeHour() || $selesai <= $mulai) {
            throw new BookingException('Jam yang dipilih di luar jam operasional studio.');
        }

        $start = $date->copy()->setHour($mulai);
        $end = $date->copy()->setHour($selesai);

        if ($start->lte(now())) {
            throw new BookingException('Jam yang dipilih sudah lewat. Pilih jam yang lebih akhir.');
        }
        if ($date->gt(now()->addDays((int) config('lokastudio.horizon_days'))->endOfDay())) {
            throw new BookingException('Jadwal hanya bisa dipesan sampai ' . config('lokastudio.horizon_days') . ' hari ke depan.');
        }

        return DB::transaction(function () use ($user, $studio, $start, $end, $mulai, $selesai) {
            // Kunci baris studio supaya dua pemesan tidak lolos cek bersamaan.
            Studio::whereKey($studio->id)->lockForUpdate()->first();

            if ($studio->hasConflict($start, $end)) {
                throw new BookingException('Jadwal ini baru saja dipesan orang lain. Pilih jam yang masih kosong.');
            }

            $aktif = Booking::where('user_id', $user->id)
                ->where('status', 'menunggu_bayar')
                ->where('expires_at', '>', now())
                ->count();
            if ($aktif >= 3) {
                throw new BookingException('Kamu masih punya 3 pesanan yang belum dibayar. Selesaikan atau batalkan dulu.');
            }

            $harga = $this->pricing->hitung($studio, $mulai, $selesai);

            return Booking::create([
                'code' => $this->kodeBaru(),
                'user_id' => $user->id,
                'studio_id' => $studio->id,
                'start_at' => $start,
                'end_at' => $end,
                'package' => $harga['package'],
                'base_price' => $harga['base'],
                'discount_amount' => $harga['diskon'],
                'total_price' => $harga['total'],
                'status' => 'menunggu_bayar',
                'expires_at' => now()->addMinutes((int) config('lokastudio.hold_minutes')),
            ]);
        });
    }

    /**
     * Belum dibayar: langsung batal. Sudah dibayar: boleh selama jadwal belum mulai,
     * pengembalian dana diurus manual antara penyewa dan penyedia.
     */
    public function batalkanPenyewa(Booking $booking): void
    {
        $booking->segarkan();

        DB::transaction(function () use ($booking) {
            $b = Booking::whereKey($booking->id)->lockForUpdate()->first();
            $lunas = $b->status === 'dikonfirmasi';

            if ($b->status !== 'menunggu_bayar' && ! ($lunas && $b->start_at->isFuture())) {
                throw new BookingException('Pesanan ini sudah tidak bisa dibatalkan.');
            }

            $b->update(['status' => 'dibatalkan', 'cancelled_by' => 'penyewa']);

            if ($lunas) {
                $b->loadMissing('studio', 'user');
                // Di mode Midtrans dana masuk ke LokaStudio, jadi refund lewat admin.
                $admin = config('lokastudio.payment_mode') === 'midtrans';
                foreach ([
                    $b->studio->owner_id => $b->user->name . ' membatalkan ' . $b->code . ($admin ? '. Pengembalian dana diurus admin LokaStudio.' : '. Urus pengembalian dana dengan penyewa.'),
                    $b->user_id => 'Pesanan ' . $b->code . ' dibatalkan. Hubungi ' . ($admin ? 'admin LokaStudio' : 'penyedia') . ' untuk pengembalian dana.',
                ] as $userId => $isi) {
                    AppNotification::create(['user_id' => $userId, 'title' => 'Pesanan dibatalkan', 'body' => $isi, 'link' => route('pesanan.show', $b, false)]);
                }
            }
        });

        $booking->refresh();
    }

    /**
     * Tandai lunas. Dipakai mode simulasi sekarang dan webhook pembayaran nanti.
     */
    public function tandaiLunas(Booking $booking, string $gateway = 'simulasi', ?string $transactionId = null): bool
    {
        return DB::transaction(function () use ($booking, $gateway, $transactionId) {
            $b = Booking::whereKey($booking->id)->lockForUpdate()->first();

            if ($b->status === 'dikonfirmasi') {
                return true;
            }
            if (! $b->bisaDibayar()) {
                return false;
            }

            $b->update(['status' => 'dikonfirmasi']);

            Payment::create([
                'booking_id' => $b->id,
                'order_id' => $b->code . '-' . strtoupper(Str::random(4)),
                'gateway' => $gateway,
                'payment_type' => 'qris',
                'transaction_id' => $transactionId,
                'gross_amount' => $b->total_price,
                'status' => 'settlement',
                'paid_at' => now(),
            ]);

            $b->loadMissing('studio', 'user');

            AppNotification::create([
                'user_id' => $b->studio->owner_id,
                'title' => 'Pesanan baru dikonfirmasi',
                'body' => $b->user->name . ' memesan ' . $b->studio->name . ' (' . $b->code . ').',
                'link' => route('pesanan.show', $b),
            ]);
            AppNotification::create([
                'user_id' => $b->user_id,
                'title' => 'Pembayaran diterima',
                'body' => 'Pesanan ' . $b->code . ' sudah dikonfirmasi.',
                'link' => route('pesanan.show', $b),
            ]);

            return true;
        });
    }

    private function kodeBaru(): string
    {
        do {
            $kode = 'LS-' . strtoupper(Str::random(6));
        } while (Booking::where('code', $kode)->exists());

        return $kode;
    }
}
