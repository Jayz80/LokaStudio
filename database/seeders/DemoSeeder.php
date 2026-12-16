<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Promo;
use App\Models\Review;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk pameran: akun, studio, foto, promo, pesanan, dan ulasan.
 * Jalankan: php artisan db:seed --class=DemoSeeder --force
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        if (Studio::where('name', 'Studio Kala')->exists()) {
            $this->command?->info('Data demo sudah ada, dilewati.');

            return;
        }

        $kategori = Category::pluck('id', 'slug');
        $kata = config('lokastudio.demo_password');

        $akun = fn (string $nama, string $email, string $kota, string $hp, string $role = 'user') => User::updateOrCreate(
            ['email' => $email],
            ['name' => $nama, 'password' => $kata, 'city' => $kota, 'phone' => $hp, 'role' => $role, 'is_blocked' => false]
        );

        $akun('Admin LokaStudio', 'admin@lokastudio.test', 'Jakarta Selatan', '081200000000', 'admin');
        $pemilik = [
            1 => $akun('Dewi Lestari', 'penyedia1@lokastudio.test', 'Jakarta Selatan', '081210000001'),
            2 => $akun('Arif Nugraha', 'penyedia2@lokastudio.test', 'Depok', '081210000002'),
            3 => $akun('Maya Putri', 'penyedia3@lokastudio.test', 'Bekasi', '081210000003'),
            4 => $akun('Bayu Santoso', 'penyedia4@lokastudio.test', 'Tangerang', '081210000004'),
        ];
        $penyewa = [
            $akun('Raka Pratama', 'penyewa@lokastudio.test', 'Jakarta Barat', '081220000001'),
            $akun('Dinda Safira', 'penyewa2@lokastudio.test', 'Depok', '081220000002'),
            $akun('Bima Aditya', 'penyewa3@lokastudio.test', 'Bekasi', '081220000003'),
            $akun('Salsa Rahma', 'penyewa4@lokastudio.test', 'Bandung', '081220000004'),
        ];

        $data = [
            [1, 'visual-foto', 1, 'ruangan', 'Studio Kala', 'Jakarta Selatan', 'Jl. Kemang Timur Raya No. 18, Kemang', -6.2608, 106.8140, 8,
                "Studio foto 60 meter persegi dengan cahaya alami dari jendela besar di sisi utara. Cocok untuk foto produk, katalog online shop, dan sesi foto wisuda. Tersedia dua backdrop kertas dan meja produk.",
                "Lampu flash 3 titik\nBackdrop kertas putih dan abu\nMeja produk dan akrilik\nRuang ganti\nAC dan wifi",
                "Datang 10 menit sebelum jadwal\nGulung kembali backdrop setelah dipakai\nDilarang makan di area set",
                "Pembatalan sebelum bayar gratis. Setelah bayar, jadwal bisa digeser maksimal H-1 lewat WhatsApp.",
                '081210000001', 150000, 1500000, 1800000, 9, 21],
            [2, 'visual-foto', 2, 'ruangan', 'Ruang Putih Self Photo', 'Depok', 'Jl. Margonda Raya No. 202', -6.3720, 106.8330, 6,
                "Studio self photo dengan remote shutter dan kaca besar. Kamu foto sendiri atau bareng teman tanpa fotografer. Properti sederhana tersedia: kursi, bunga kering, dan kain latar.",
                "Kamera dengan remote\nKaca besar\nProperti foto\nRuang rias kecil",
                "Maksimal 6 orang\nBersihkan properti setelah dipakai",
                null,
                '081210000002', 85000, null, null, 10, 21],
            [3, 'visual-foto', 3, 'ruangan', 'Cyclo Hall', 'Bekasi', 'Jl. Ahmad Yani No. 45, Bekasi Selatan', -6.2349, 106.9896, 15,
                "Hall foto dengan cyclorama putih tanpa sudut dan satu dinding green screen. Muat produk besar, foto keluarga, dan produksi video pendek. Listrik 5.500 watt tersedia untuk lampu.",
                "Cyclorama putih\nGreen screen\nListrik 5.500 watt\nParkir luas\nRuang tunggu",
                "Sepatu dilepas di area cyclo\nTidak boleh memakai cat atau cairan di lantai",
                "Pembatalan H-2 dikenakan biaya 25 persen. Hubungi pemilik untuk geser jadwal.",
                '081210000003', 250000, 2400000, 2800000, 8, 22],
            [4, 'konten-live', 1, 'ruangan', 'Ruang Senja Podcast', 'Jakarta Barat', 'Jl. Meruya Ilir Raya No. 7', -6.1900, 106.7700, 6,
                "Ruang podcast kedap suara dengan empat mikrofon dan dua kamera. Hasil rekaman audio dan video dikirim lewat tautan setelah sesi. Teknisi membantu pengaturan selama satu jam pertama.",
                "4 mikrofon dinamis\n2 kamera\nPanel akustik\nTeknisi 1 jam pertama\nWifi cepat",
                "Maksimal 6 orang\nMinuman tertutup saja di meja rekam",
                null,
                '081210000001', 180000, null, null, 9, 22],
            [5, 'konten-live', 4, 'ruangan', 'Live Corner Seller', 'Tangerang', 'Jl. Imam Bonjol No. 90, Karawaci', -6.1781, 106.6319, 4,
                "Pojok live untuk penjual TikTok dan Shopee. Ada ring light, rak display, dan koneksi internet kabel supaya siaran stabil. Cocok untuk sesi live panjang.",
                "Ring light dan dua lampu\nRak display\nInternet kabel\nTripod ponsel\nAC",
                "Rapikan rak display setelah selesai\nHarap membawa produk sendiri",
                null,
                '081210000004', 120000, 1100000, null, 8, 22],
            [6, 'konten-live', 2, 'ruangan', 'Kanal Studio YouTube', 'Bandung', 'Jl. Ir. H. Juanda No. 55, Dago', -6.8915, 107.6107, 8,
                "Set YouTube dengan tiga latar siap pakai: meja kerja, rak buku, dan dinding neon. Pencahayaan sudah diatur, kamu tinggal bawa naskah dan kamera.",
                "3 set latar\nLampu key dan fill\nTeleprompter\nPendingin ruangan",
                "Jangan memindahkan lampu utama\nDatang tepat waktu supaya tidak memotong sesi berikutnya",
                "Pembatalan sebelum bayar gratis.",
                '081210000002', 200000, 1900000, 2200000, 9, 21],
            [7, 'musik-audio', 3, 'ruangan', 'Nada Kecil Rehearsal', 'Jakarta Timur', 'Jl. Otista Raya No. 66, Cawang', -6.2430, 106.8690, 8,
                "Ruang latihan band berukuran 4 x 5 meter dengan drum set, dua gitar amp, dan bass amp. Sound system jernih dan peredam di tiga dinding.",
                "Drum set lengkap\n2 gitar amp\nBass amp\n3 mikrofon\nAC",
                "Bawa stik drum sendiri\nVolume dijaga setelah pukul 22.00",
                "Pembatalan sebelum bayar gratis. Sesudah bayar tidak ada pengembalian, tetapi jadwal boleh digeser.",
                '081210000003', 90000, null, null, 10, 23],
            [8, 'musik-audio', 1, 'ruangan', 'Bilik Rekam Dua Pintu', 'Jakarta Selatan', 'Jl. Tebet Barat IV No. 12', -6.2260, 106.8540, 5,
                "Studio rekaman dengan ruang vokal dan ruang kontrol terpisah. Termasuk satu engineer untuk perekaman, dan file mentah dikirim setelah sesi.",
                "Ruang vokal dan ruang kontrol\nMikrofon kondenser\nAudio interface\nEngineer\nMonitor studio",
                "Bawa file referensi dalam format audio\nPembatalan mendadak mohon dikabarkan lewat WhatsApp",
                null,
                '081210000001', 220000, 2100000, null, 10, 22],
            [9, 'musik-audio', 4, 'ruangan', 'Suara Booth', 'Depok', 'Jl. Raya Sawangan No. 31', -6.4000, 106.7900, 2,
                "Booth voice over kecil untuk narasi, dubbing, dan rekaman audiobook. Kedap suara dan tersedia mikrofon dengan pop filter.",
                "Mikrofon kondenser\nPop filter\nHeadphone monitor\nMeja naskah dan lampu baca",
                "Maksimal 2 orang\nMatikan ponsel di dalam booth",
                null,
                '081210000004', 110000, null, null, 9, 21],
            [10, 'gerak-kreatif', 2, 'ruangan', 'Gerak Bersama Dance Hall', 'Tangerang Selatan', 'Jl. BSD Raya Barat No. 5', -6.3010, 106.6520, 25,
                "Aula dance dengan lantai vinyl, dinding cermin penuh, dan sound system. Muat 25 orang. Dipakai komunitas dance, kelas senam, dan latihan koreografi.",
                "Cermin sepanjang dinding\nLantai vinyl\nSound system\nLoker dan ruang ganti\nAC",
                "Wajib memakai sepatu bersih untuk dalam ruangan\nDilarang membawa makanan ke lantai dance",
                "Pembatalan H-1 dikenakan biaya 50 persen.",
                '081210000002', 130000, 1200000, 1500000, 8, 22],
            [11, 'gerak-kreatif', 3, 'ruangan', 'Lantai Sembilan Yoga', 'Bandung', 'Jl. Buah Batu No. 140', -6.9500, 107.6300, 12,
                "Studio yoga dan pilates di lantai sembilan dengan jendela besar menghadap kota. Matras, blok, dan strap tersedia.",
                "12 matras\nBlok dan strap\nAroma terapi\nAir minum",
                "Datang tanpa alas kaki\nPonsel disenyapkan",
                null,
                '081210000003', 100000, null, null, 6, 20],
            [12, 'gerak-kreatif', 1, 'ruangan', 'Ruang Belajar Workshop', 'Jakarta Pusat', 'Jl. Menteng Raya No. 29', -6.1960, 106.8370, 20,
                "Ruang serbaguna untuk workshop melukis, kelas rias, dan kelas privat. Meja besar yang bisa disusun ulang, proyektor, dan papan tulis.",
                "Meja lipat besar\nProyektor\nPapan tulis\nPantry kecil\nWifi",
                "Lindungi meja saat memakai cat\nSisa bahan dibawa pulang",
                "Pembatalan H-3 gratis.",
                '081210000001', 140000, 1300000, 1600000, 8, 21],
            [13, 'visual-foto', 4, 'alat', 'Sewa Kamera Mirrorless Paket Foto', 'Jakarta Selatan', 'Jl. Fatmawati Raya No. 21', -6.2930, 106.7970, null,
                "Paket kamera mirrorless siap pakai untuk foto produk dan acara. Diambil di lokasi, dikembalikan sesuai jam sewa. Kartu identitas dijadikan jaminan selama sewa.",
                "Body mirrorless 24 MP\nLensa kit 24-70 mm\n2 baterai\nKartu memori 128 GB\nTas kamera",
                "Jaminan kartu identitas\nKerusakan dan kehilangan menjadi tanggung jawab penyewa",
                null,
                '081210000004', 75000, 600000, 800000, 8, 20],
            [14, 'visual-foto', 2, 'alat', 'Paket Lighting dan Tripod', 'Jakarta Barat', 'Jl. Kedoya Raya No. 3', -6.1700, 106.7600, null,
                "Paket lampu continuous dua titik dengan softbox, stand, dan tripod. Ringan dibawa, cocok untuk live dan foto produk di rumah.",
                "2 lampu LED 60 watt\n2 softbox\n2 light stand\nTripod kamera",
                "Jaminan kartu identitas\nCek kelengkapan saat pengambilan",
                null,
                '081210000002', 50000, 400000, 550000, 8, 20],
        ];

        $studios = [];
        foreach ($data as $d) {
            [$no, $slug, $idPemilik, $jenis, $nama, $kota, $alamat, $lat, $lng, $kap, $desk, $fas, $atur, $batal, $wa, $jam, $h12, $hari, $buka, $tutup] = $d;

            $s = Studio::create([
                'owner_id' => $pemilik[$idPemilik]->id,
                'category_id' => $kategori[$slug],
                'type' => $jenis,
                'name' => $nama,
                'description' => $desk,
                'address' => $alamat,
                'city' => $kota,
                'latitude' => $lat,
                'longitude' => $lng,
                'capacity' => $kap,
                'facilities' => $fas,
                'rules' => $atur,
                'cancellation_policy' => $batal,
                'whatsapp' => $wa,
                'price_hour' => $jam,
                'price_12h' => $h12,
                'price_day' => $hari,
                'open_time' => sprintf('%02d:00:00', $buka),
                'close_time' => sprintf('%02d:00:00', $tutup),
                'status' => 'aktif',
            ]);

            $s->photos()->create(['path' => "demo/studio-{$no}-a.jpg", 'sort_order' => 0]);
            if ($no <= 12) {
                $s->photos()->create(['path' => "demo/studio-{$no}-b.jpg", 'sort_order' => 1]);
            }
            $studios[$no] = $s;
        }

        foreach ([2 => ['Diskon pengguna baru', 10], 5 => ['Promo jam sibuk', 15], 7 => ['Diskon latihan pagi', 20]] as $no => [$judul, $persen]) {
            Promo::create([
                'studio_id' => $studios[$no]->id,
                'title' => $judul,
                'percent' => $persen,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addDays(45),
                'is_active' => true,
            ]);
        }

        $komentar = [
            'Tempatnya bersih dan pemiliknya ramah. Jadwal sesuai, nggak ada drama.',
            'Cahaya dan ruangannya bagus, hasil fotonya langsung rapi.',
            'Peralatan lengkap dan berfungsi baik. Bakal pesan lagi.',
            'Lokasinya gampang dicari. Sedikit panas di siang hari, tapi AC cepat dingin.',
            'Harga sesuai dengan yang didapat. Proses pesan lewat aplikasi gampang.',
            'Suara bagus dan ruangannya nyaman buat sesi panjang.',
            'Pemilik membantu setting di awal, jadi kami nggak buang waktu.',
            'Ruangannya luas dan lantainya enak buat latihan.',
        ];
        $nilai = [5, 5, 4, 5, 4, 5, 4, 5];
        $kode = 1;
        for ($no = 1; $no <= 12; $no++) {
            $jumlah = $no % 3 === 0 ? 2 : 3;
            for ($i = 0; $i < $jumlah; $i++) {
                $s = $studios[$no];
                $user = $penyewa[($no + $i) % count($penyewa)];
                $mulai = now()->subDays(3 + $i * 4)->setTime(10, 0);
                $b = Booking::create([
                    'code' => sprintf('LS-DEMO%02d', $kode++),
                    'user_id' => $user->id,
                    'studio_id' => $s->id,
                    'start_at' => $mulai,
                    'end_at' => $mulai->copy()->addHours(2),
                    'package' => 'jam',
                    'base_price' => $s->price_hour * 2,
                    'discount_amount' => 0,
                    'total_price' => $s->price_hour * 2,
                    'status' => 'selesai',
                    'expires_at' => $mulai->copy()->subDay(),
                ]);
                $r = Review::create([
                    'booking_id' => $b->id,
                    'user_id' => $user->id,
                    'studio_id' => $s->id,
                    'rating' => $nilai[($no + $i) % count($nilai)],
                    'comment' => $komentar[($no * 2 + $i) % count($komentar)],
                ]);
                $r->forceFill(['created_at' => $mulai->copy()->addHours(3), 'updated_at' => $mulai->copy()->addHours(3)])->save();
            }
        }

        // Pesanan terkonfirmasi besok, supaya pita jadwal menampilkan jam terisi.
        $besok = now()->addDay();
        foreach ([[1, 10, 12], [1, 14, 16], [4, 9, 11], [5, 13, 16], [7, 16, 19]] as $k => [$no, $a, $b]) {
            $s = $studios[$no];
            $mulai = $besok->copy()->setTime($a, 0);
            Booking::create([
                'code' => sprintf('LS-DEMOB%d', $k + 1),
                'user_id' => $penyewa[$k % count($penyewa)]->id,
                'studio_id' => $s->id,
                'start_at' => $mulai,
                'end_at' => $besok->copy()->setTime($b, 0),
                'package' => 'jam',
                'base_price' => $s->price_hour * ($b - $a),
                'discount_amount' => 0,
                'total_price' => $s->price_hour * ($b - $a),
                'status' => 'dikonfirmasi',
                'expires_at' => now()->subHour(),
            ]);
        }

        foreach ($studios as $s) {
            $ulasan = Review::where('studio_id', $s->id);
            $s->update([
                'avg_rating' => round((float) $ulasan->avg('rating'), 2),
                'review_count' => $ulasan->count(),
            ]);
        }

        $this->command?->info('Data demo dibuat. Akun: penyewa@lokastudio.test, penyedia1@lokastudio.test, admin@lokastudio.test. Password: ' . $kata);
    }
}
