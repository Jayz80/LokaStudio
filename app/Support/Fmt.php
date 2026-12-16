<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Fmt
{
    public static function rp(int|float|null $n): string
    {
        return 'Rp ' . number_format((float) ($n ?? 0), 0, ',', '.');
    }

    public static function jam(int $h): string
    {
        return sprintf('%02d.00', $h % 24 === 0 && $h > 0 ? 24 : $h);
    }

    public static function tanggal(CarbonInterface $d): string
    {
        return $d->copy()->locale('id')->translatedFormat('l, j F Y');
    }

    public static function tanggalPendek(CarbonInterface $d): string
    {
        return $d->copy()->locale('id')->translatedFormat('j M Y');
    }

    public static function km(?float $km): ?string
    {
        if ($km === null) {
            return null;
        }
        if ($km < 1) {
            return number_format(max(50, round($km * 1000 / 50) * 50), 0, ',', '.') . ' m';
        }

        return number_format($km, $km < 10 ? 1 : 0, ',', '.') . ' km';
    }

    public static function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
