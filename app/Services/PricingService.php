<?php

namespace App\Services;

use App\Models\Studio;
use App\Support\Fmt;

class PricingService
{
    /**
     * Hitung harga untuk jam [mulai, selesai) dan pilih kombinasi paling murah.
     */
    public function hitung(Studio $studio, int $mulai, int $selesai): array
    {
        $jam = max(0, $selesai - $mulai);
        $perJam = (int) $studio->price_hour;
        $p12 = (int) ($studio->price_12h ?? 0);
        $pHari = (int) ($studio->price_day ?? 0);

        $opsi = [[
            'package' => 'jam',
            'label' => 'Per jam',
            'harga' => $jam * $perJam,
            'rincian' => "{$jam} jam x " . Fmt::rp($perJam),
        ]];

        if ($p12 > 0 && $jam >= 12) {
            $n = intdiv($jam, 12);
            $sisa = $jam % 12;
            $opsi[] = [
                'package' => '12jam',
                'label' => 'Paket 12 jam',
                'harga' => $n * $p12 + $sisa * $perJam,
                'rincian' => "{$n} paket 12 jam" . ($sisa ? " + {$sisa} jam" : ''),
            ];
            if ($sisa > 0 && ($n + 1) * $p12 < $n * $p12 + $sisa * $perJam) {
                $opsi[] = [
                    'package' => '12jam',
                    'label' => 'Paket 12 jam',
                    'harga' => ($n + 1) * $p12,
                    'rincian' => ($n + 1) . ' paket 12 jam',
                ];
            }
        }

        $seharian = $mulai === $studio->openHour() && $selesai === $studio->closeHour();
        if ($pHari > 0 && $seharian) {
            $opsi[] = [
                'package' => 'hari',
                'label' => 'Paket sehari penuh',
                'harga' => $pHari,
                'rincian' => 'Sehari penuh (' . Fmt::jam($mulai) . ' sampai ' . Fmt::jam($selesai) . ')',
            ];
        }

        usort($opsi, fn ($a, $b) => $a['harga'] <=> $b['harga']);
        $pilih = $opsi[0];

        $promo = $studio->promoAktif();
        $diskon = $promo ? intdiv($pilih['harga'] * $promo->percent, 100) : 0;

        return [
            'jam' => $jam,
            'package' => $pilih['package'],
            'package_label' => $pilih['label'],
            'rincian' => $pilih['rincian'],
            'base' => $pilih['harga'],
            'diskon' => $diskon,
            'promo' => $promo?->title,
            'total' => $pilih['harga'] - $diskon,
        ];
    }
}
