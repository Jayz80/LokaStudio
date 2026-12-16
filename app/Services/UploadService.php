<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadService
{
    private const MAKS_SISI = 1600;

    /**
     * Simpan foto ke disk "uploads". Diperkecil dan dirapikan jika GD tersedia,
     * kalau tidak, file asli disimpan apa adanya.
     */
    public function simpanFoto(UploadedFile $file, string $folder): string
    {
        $bytes = $this->perkecil($file);

        if ($bytes !== null) {
            $path = $folder . '/' . Str::random(20) . '.jpg';
        } else {
            $ext = strtolower($file->getClientOriginalExtension());
            $ext = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? $ext : 'jpg';
            $path = $folder . '/' . Str::random(20) . '.' . $ext;
            $bytes = file_get_contents($file->getRealPath());
        }

        Storage::disk('uploads')->put($path, $bytes);

        return $path;
    }

    public function hapus(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'demo/')) {
            Storage::disk('uploads')->delete($path);
        }
    }

    private function perkecil(UploadedFile $file): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            return null;
        }

        $data = @file_get_contents($file->getRealPath());
        $src = $data ? @imagecreatefromstring($data) : false;
        if (! $src) {
            return null;
        }

        if (function_exists('exif_read_data') && in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg'], true)) {
            $exif = @exif_read_data($file->getRealPath());
            $rot = match ($exif['Orientation'] ?? 1) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($rot !== 0) {
                $diputar = imagerotate($src, $rot, 0);
                if ($diputar) {
                    $src = $diputar;
                }
            }
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $skala = min(1, self::MAKS_SISI / max($w, $h));
        $nw = max(1, (int) round($w * $skala));
        $nh = max(1, (int) round($h * $skala));

        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($dst, null, 82);
        $out = ob_get_clean();

        return $out ?: null;
    }
}
