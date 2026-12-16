<?php

namespace App\Services;

use App\Models\Studio;
use Carbon\Carbon;

class AvailabilityService
{
    /**
     * Daftar frame jam untuk satu tanggal.
     * status: open (kosong), taken (terisi), closed (lewat atau diblokir).
     */
    public function frames(Studio $studio, Carbon $tanggal): array
    {
        $awal = $tanggal->copy()->startOfDay();
        $akhir = $awal->copy()->addDay();

        $booking = $studio->bookings()
            ->mengunci()
            ->where('start_at', '<', $akhir)
            ->where('end_at', '>', $awal)
            ->get(['start_at', 'end_at']);

        $blokir = $studio->blockedSlots()
            ->where('start_at', '<', $akhir)
            ->where('end_at', '>', $awal)
            ->get(['start_at', 'end_at']);

        $frames = [];
        for ($h = $studio->openHour(); $h < $studio->closeHour(); $h++) {
            $a = $awal->copy()->setHour($h);
            $b = $a->copy()->addHour();

            $status = 'open';
            $catatan = 'kosong';

            if ($a->lte(now())) {
                $status = 'closed';
                $catatan = 'lewat';
            } elseif ($booking->contains(fn ($x) => $x->start_at < $b && $x->end_at > $a)) {
                $status = 'taken';
                $catatan = 'terisi';
            } elseif ($blokir->contains(fn ($x) => $x->start_at < $b && $x->end_at > $a)) {
                $status = 'closed';
                $catatan = 'tutup';
            }

            $frames[] = ['hour' => $h, 'label' => sprintf('%02d', $h), 'status' => $status, 'note' => $catatan];
        }

        return $frames;
    }

    public function jumlahKosong(array $frames): int
    {
        return count(array_filter($frames, fn ($f) => $f['status'] === 'open'));
    }
}
