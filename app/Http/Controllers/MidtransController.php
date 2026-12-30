<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class MidtransController extends Controller
{
    public function webhook(Request $r, MidtransService $midtrans)
    {
        return $midtrans->webhook($r->all()) ? response('ok') : response('signature tidak valid', 403);
    }

    public function qris(Request $r, Booking $booking, MidtransService $midtrans)
    {
        abort_unless($booking->user_id === $r->user()->id, 403);
        abort_unless($midtrans->aktif(), 404);

        $booking->segarkan();
        $midtrans->sinkron($booking);
        $booking->refresh()->segarkan();

        if ($booking->status !== 'menunggu_bayar') {
            if (in_array($booking->status, ['kedaluwarsa', 'dibatalkan'], true)) {
                $midtrans->tutup($booking);
            }

            return response()->json(['status' => $booking->status]);
        }

        try {
            $p = $midtrans->qrisUntuk($booking);
        } catch (BookingException $e) {
            return response()->json(['status' => $booking->status, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['status' => $booking->status, 'qr_url' => $p->qr_url]);
    }
}
