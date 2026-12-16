# LokaStudio, Tahap 1: cara pasang

Isi zip ini hanya file yang baru atau berubah. Vendor, .env, dan database lo tidak ikut.

## Pasang
1. Ekstrak zip ke `C:\laragon\www\lokastudio`, pilih timpa (replace).
2. Di terminal VS Code:
   - `php artisan migrate`   (WAJIB. Error "no column named phone" muncul kalau langkah ini terlewat)
   - `php artisan view:clear`
   - `php artisan db:seed --class=DemoSeeder --force`   (isi data contoh: 14 studio, ulasan, promo)
3. Buka http://localhost:8000 (atau http://lokastudio.test), tekan Ctrl + F5.

## Akun contoh (password: demo12345)
- Penyewa: penyewa@lokastudio.test
- Penyedia: penyedia1@lokastudio.test
- Admin: admin@lokastudio.test (panel di /admin)

Akun admin sungguhan: `php artisan lokastudio:buat-admin emaillo@contoh.com passwordlo "Nama Lo"`

## Pengaturan opsional di .env
- `LOKASTUDIO_PAYMENT=simulasi`  tombol "Simulasikan pembayaran" aktif (default sampai Tahap 2)
- `LOKASTUDIO_VERIFIKASI=false`  studio baru langsung tayang. Ubah ke true kalau mau disetujui admin dulu
- `LOKASTUDIO_HOLD_MINUTES=15`   lama jadwal ditahan sebelum bayar
- `UPLOADS_PATH=`  kosong = foto disimpan di storage/app/uploads. Di Wasmer, isi dengan path volume Storage

## Yang sudah jalan di Tahap 1
Form daftarkan usaha (foto, peta), Studio saya (ubah, nonaktifkan), jelajah + pencarian + filter + terdekat,
detail studio dengan pita jadwal, booking anti double booking, batas waktu bayar, pembayaran simulasi,
riwayat pesanan, profil. Tes otomatis: `php artisan test` (21 tes).

## Catatan teknis
- Komponen ikon bernama `<x-ico>`, bukan `<x-icon>`, karena `icon` bentrok dengan paket ikon Filament.
- Peta butuh internet (ubin dari OpenStreetMap). Lokasi "terdekat" butuh https atau localhost.
- Kedaluwarsa pesanan dihitung saat dibuka, jadi tidak butuh cron atau queue worker.
