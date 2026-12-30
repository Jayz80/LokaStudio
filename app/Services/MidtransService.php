<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/** Pembayaran QRIS lewat Midtrans Core API. */
class MidtransService
{
    public function aktif(): bool
    {
        return config('lokastudio.payment_mode') === 'midtrans';
    }

    private function url(string $path): string
    {
        return (config('midtrans.production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com') . $path;
    }

    private function http(): PendingRequest
    {
        return Http::withBasicAuth((string) config('midtrans.server_key'), '')->acceptJson()->asJson()->timeout(15);
    }

    public function qrisUntuk(Booking $booking): Payment
    {
        if (blank(config('midtrans.server_key'))) {
            throw new BookingException('Pembayaran QR belum dikonfigurasi. Hubungi admin LokaStudio.');
        }

        $ada = $booking->payments()->where('gateway', 'midtrans')->where('status', 'pending')->latest('id')->first();
        if ($ada) {
            if ($ada->expires_at === null || $ada->expires_at->isFuture()) {
                return $ada;
            }
            $ada->update(['status' => 'expire']);
        }

        $orderId = $booking->code . '-' . strtoupper(Str::random(4));

        try {
            $res = $this->http()->post($this->url('/v2/charge'), [
                'payment_type' => 'qris',
                'transaction_details' => ['order_id' => $orderId, 'gross_amount' => (int) $booking->total_price],
                'qris' => ['acquirer' => 'gopay'],
            ]);
            $j = $res->json() ?? [];
        } catch (Throwable $e) {
            Log::warning('Midtrans: tidak bisa terhubung', ['pesan' => $e->getMessage()]);
            throw new BookingException('Tidak bisa terhubung ke layanan pembayaran. Coba lagi.');
        }

        if (! in_array((string) ($j['status_code'] ?? ''), ['200', '201'], true)) {
            Log::warning('Midtrans: gagal membuat QRIS', ['http' => $res->status(), 'isi' => Str::limit($res->body(), 300)]);
            throw new BookingException('QR belum bisa dibuat (' . ($j['status_message'] ?? 'kesalahan penyedia pembayaran') . ', HTTP ' . $res->status() . ').');
        }

        $aksi = collect($j['actions'] ?? [])->pluck('url', 'name');

        return $booking->payments()->create([
            'order_id' => $orderId,
            'gateway' => 'midtrans',
            'payment_type' => 'qris',
            'qr_string' => $j['qr_string'] ?? null,
            'qr_url' => $aksi->get('generate-qr-code-v2') ?? $aksi->get('generate-qr-code'),
            'transaction_id' => $j['transaction_id'] ?? null,
            'gross_amount' => (int) $booking->total_price,
            'status' => 'pending',
            // Midtrans mengirim waktu dalam WIB.
            'expires_at' => empty($j['expiry_time'])
                ? now()->addMinutes(15)
                : Carbon::parse($j['expiry_time'], 'Asia/Jakarta')->setTimezone(config('app.timezone')),
        ]);
    }

    /** Cek status langsung ke Midtrans (dipakai saat webhook belum sampai). */
    public function sinkron(Booking $booking): void
    {
        $p = $booking->payments()->where('gateway', 'midtrans')->where('status', 'pending')->latest('id')->first();
        if ($p && ($data = $this->ambilStatus($p->order_id))) {
            $this->terapkan($p, $data);
        }
    }

    /** Dipanggil setelah penyewa membatalkan atau pesanan kedaluwarsa. */
    public function tutup(Booking $booking): void
    {
        foreach ($booking->payments()->where('gateway', 'midtrans')->where('status', 'pending')->get() as $p) {
            try {
                $this->http()->post($this->url('/v2/' . rawurlencode($p->order_id) . '/cancel'));
            } catch (Throwable $e) {
                Log::warning('Midtrans: gagal membatalkan', ['order' => $p->order_id]);
            }
            $p->update(['status' => 'cancel']);
        }

        if ($booking->status === 'dibatalkan') {
            $booking->payments()->where('gateway', 'midtrans')->where('status', 'settlement')->update(['status' => 'refund_needed']);
        }
    }

    public function tandaTanganValid(array $d): bool
    {
        $isi = ($d['order_id'] ?? '') . ($d['status_code'] ?? '') . ($d['gross_amount'] ?? '') . config('midtrans.server_key');

        return filled(config('midtrans.server_key')) && hash_equals(hash('sha512', $isi), (string) ($d['signature_key'] ?? ''));
    }

    /** Webhook. Mengembalikan false kalau tanda tangan salah. */
    public function webhook(array $d): bool
    {
        if (! $this->tandaTanganValid($d)) {
            return false;
        }

        $p = Payment::where('order_id', $d['order_id'] ?? '')->where('gateway', 'midtrans')->first();
        if ($p) {
            // Status dari API Midtrans lebih dipercaya daripada isi webhook.
            $this->terapkan($p, $this->ambilStatus($p->order_id) ?? $d);
        }

        return true;
    }

    private function ambilStatus(string $orderId): ?array
    {
        try {
            $j = $this->http()->get($this->url('/v2/' . rawurlencode($orderId) . '/status'))->json();
        } catch (Throwable $e) {
            return null;
        }

        return is_array($j) && ($j['order_id'] ?? null) === $orderId ? $j : null;
    }

    private function terapkan(Payment $payment, array $d): void
    {
        if ((int) round((float) ($d['gross_amount'] ?? 0)) !== (int) $payment->gross_amount) {
            Log::warning('Midtrans: nominal tidak cocok', ['order' => $payment->order_id]);

            return;
        }

        $status = $d['transaction_status'] ?? '';

        if (in_array($status, ['expire', 'cancel', 'deny', 'failure'], true)) {
            // Pembayaran yang sudah lunas tidak boleh diturunkan.
            if ($payment->status === 'pending') {
                $payment->update(['status' => $status, 'raw_notification' => json_encode($d)]);
            }

            return;
        }

        if (! in_array($status, ['settlement', 'capture'], true) || ($d['fraud_status'] ?? 'accept') !== 'accept') {
            return;
        }

        DB::transaction(function () use ($payment, $d) {
            $p = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if (in_array($p->status, ['settlement', 'refund_needed'], true)) {
                return; // notifikasi ganda
            }

            $b = Booking::whereKey($p->booking_id)->lockForUpdate()->first();
            $b->loadMissing('studio', 'user');

            $bisa = $b->bisaDibayar();
            // Telat bayar tetap diterima kalau jadwalnya masih kosong.
            if (! $bisa && ($b->status === 'kedaluwarsa' || ($b->status === 'menunggu_bayar' && $b->isKedaluwarsa()))) {
                $bisa = $b->start_at->isFuture() && ! $b->studio->hasConflict($b->start_at, $b->end_at);
            }

            $p->fill([
                'status' => $bisa ? 'settlement' : 'refund_needed',
                'transaction_id' => $d['transaction_id'] ?? $p->transaction_id,
                'paid_at' => now(),
                'raw_notification' => json_encode($d),
            ])->save();

            if (! $bisa) {
                $this->notif($b->user_id, 'Pembayaran perlu dikembalikan', 'Pembayaran pesanan ' . $b->code . ' tidak bisa dipakai. Hubungi admin LokaStudio untuk pengembalian dana.', $b);

                return;
            }

            $b->update(['status' => 'dikonfirmasi']);
            $this->notif($b->studio->owner_id, 'Pesanan baru dikonfirmasi', $b->user->name . ' memesan ' . $b->studio->name . ' (' . $b->code . ').', $b);
            $this->notif($b->user_id, 'Pembayaran diterima', 'Pesanan ' . $b->code . ' sudah dikonfirmasi.', $b);
        });
    }

    private function notif(int $userId, string $title, string $body, Booking $b): void
    {
        AppNotification::create(['user_id' => $userId, 'title' => $title, 'body' => $body, 'link' => route('pesanan.show', $b)]);
    }
}
