<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Artisan;

/**
 * Halaman setup sementara untuk hosting yang tidak menyediakan terminal.
 * Hanya aktif kalau variabel SETUP_TOKEN diisi. Hapus variabel itu setelah selesai,
 * maka semua alamat /setup/... langsung menjadi 404.
 */
class SetupController extends Controller
{
    public function jalankan(string $token, string $aksi = 'status')
    {
        $rahasia = (string) config('lokastudio.setup_token');
        abort_if($rahasia === '' || ! hash_equals($rahasia, $token), 404);

        $perintah = match ($aksi) {
            'status' => ['migrate:status', []],
            'migrate' => ['migrate', ['--force' => true]],
            'seed' => ['db:seed', ['--class' => 'DemoSeeder', '--force' => true]],
            default => abort(404),
        };

        try {
            Artisan::call($perintah[0], $perintah[1]);
            $hasil = Artisan::output();
        } catch (\Throwable $e) {
            $hasil = 'GAGAL: ' . $e->getMessage();
        }

        return response('Aksi: ' . $aksi . "\n\n" . $hasil, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
