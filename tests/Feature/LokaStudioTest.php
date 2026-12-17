<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Promo;
use App\Models\Studio;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PricingService;
use Carbon\Carbon;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LokaStudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-14 08:00:00', 'Asia/Jakarta'));
        $this->seed(CategorySeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function studio(array $o = []): Studio
    {
        $owner = $o['owner'] ?? User::factory()->create();

        return Studio::create(array_merge([
            'owner_id' => $owner->id,
            'category_id' => Category::first()->id,
            'type' => 'ruangan',
            'name' => 'Studio Uji',
            'description' => 'Studio untuk pengujian.',
            'address' => 'Jl. Uji No. 1',
            'city' => 'Jakarta Selatan',
            'latitude' => -6.2608,
            'longitude' => 106.8140,
            'whatsapp' => '081234567890',
            'price_hour' => 100000,
            'price_12h' => 900000,
            'price_day' => 1000000,
            'open_time' => '08:00:00',
            'close_time' => '20:00:00',
            'status' => 'aktif',
        ], collect($o)->except('owner')->all()));
    }

    private function besok(): string
    {
        return now()->addDay()->format('Y-m-d');
    }

    public function test_halaman_publik_terbuka(): void
    {
        $s = $this->studio();
        $this->get('/')->assertOk()->assertSee('Every Studio, One Click Away');
        $this->get('/studio')->assertOk()->assertSee('Studio Uji');
        $this->get('/studio/' . $s->id)->assertOk()->assertSee('Pilih jadwal')->assertSeeInOrder(['h-pesan', 'h-tentang'], false);
        $this->get('/studio')->assertOk()->assertSee('id="cari"', false)->assertSee('Cari nama studio', false);
        $this->get('/masuk')->assertOk();
        $this->get('/daftar')->assertOk();
    }

    public function test_studio_nonaktif_tidak_tampil_untuk_publik(): void
    {
        $s = $this->studio(['status' => 'nonaktif']);
        $this->get('/studio/' . $s->id)->assertNotFound();
        $this->get('/studio')->assertDontSee('Studio Uji');
        $this->actingAs($s->owner)->get('/studio/' . $s->id)->assertOk();
    }

    public function test_daftar_masuk_dan_tujuan_setelah_masuk(): void
    {
        $this->post('/daftar', [
            'name' => 'Rani', 'email' => 'rani@example.com', 'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123', 'phone' => '0812', 'city' => 'Depok',
        ])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'rani@example.com', 'role' => 'user', 'city' => 'Depok']);

        $this->post('/keluar')->assertRedirect('/');
        $this->assertGuest();

        $this->post('/masuk', ['email' => 'rani@example.com', 'password' => 'rahasia123', 'next' => '/studio'])
            ->assertRedirect('/studio');
        $this->post('/keluar');
        $this->post('/masuk', ['email' => 'rani@example.com', 'password' => 'rahasia123', 'next' => 'https://jahat.example'])
            ->assertRedirect('/');
    }

    public function test_akun_diblokir_tidak_bisa_masuk(): void
    {
        User::factory()->create(['email' => 'b@example.com', 'is_blocked' => true]);
        $this->post('/masuk', ['email' => 'b@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_harga_per_jam_paket_12_jam_dan_sehari(): void
    {
        $s = $this->studio(['price_hour' => 100000, 'price_12h' => 900000, 'price_day' => 800000]);
        $p = app(PricingService::class);

        $tiga = $p->hitung($s, 9, 12);
        $this->assertSame('jam', $tiga['package']);
        $this->assertSame(300000, $tiga['total']);

        // 8 sampai 20 = sehari penuh; paket sehari (800 ribu) lebih murah dari 12 jam (900 ribu)
        $penuh = $p->hitung($s, 8, 20);
        $this->assertSame('hari', $penuh['package']);
        $this->assertSame(800000, $penuh['total']);

        // 12 jam pas tanpa paket sehari: paket 12 jam lebih murah dari 12 x 100 ribu
        $s2 = $this->studio(['price_hour' => 100000, 'price_12h' => 900000, 'price_day' => null, 'name' => 'S2']);
        $pas = $p->hitung($s2, 8, 20);
        $this->assertSame('12jam', $pas['package']);
        $this->assertSame(900000, $pas['total']);

        // 11 jam tetap per jam
        $sebelas = $p->hitung($s2, 8, 19);
        $this->assertSame('jam', $sebelas['package']);
        $this->assertSame(1100000, $sebelas['total']);
    }

    public function test_diskon_promo_diterapkan(): void
    {
        $s = $this->studio();
        Promo::create(['studio_id' => $s->id, 'title' => 'Diskon', 'percent' => 20, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'is_active' => true]);
        $h = app(PricingService::class)->hitung($s->fresh(), 9, 11);
        $this->assertSame(200000, $h['base']);
        $this->assertSame(40000, $h['diskon']);
        $this->assertSame(160000, $h['total']);
    }

    public function test_pita_jadwal_menandai_jam_terisi_dan_lewat(): void
    {
        $s = $this->studio();
        $penyewa = User::factory()->create();
        app(BookingService::class)->buat($penyewa, $s, $this->besok(), 10, 12);

        $frames = collect(app(AvailabilityService::class)->frames($s->fresh(), now()->addDay()->startOfDay()));
        $this->assertSame('taken', $frames->firstWhere('hour', 10)['status']);
        $this->assertSame('taken', $frames->firstWhere('hour', 11)['status']);
        $this->assertSame('open', $frames->firstWhere('hour', 12)['status']);

        $hariIni = collect(app(AvailabilityService::class)->frames($s, now()->startOfDay()));
        $this->assertSame('closed', $hariIni->firstWhere('hour', 8)['status']);
        $this->assertSame('open', $hariIni->firstWhere('hour', 9)['status']);
    }

    public function test_booking_berhasil_lalu_bentrok_ditolak(): void
    {
        $s = $this->studio();
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->actingAs($a)->post('/pesanan', ['studio_id' => $s->id, 'tanggal' => $this->besok(), 'mulai' => 10, 'selesai' => 13])
            ->assertRedirect();
        $this->assertDatabaseHas('bookings', ['user_id' => $a->id, 'status' => 'menunggu_bayar', 'total_price' => 300000]);

        $this->actingAs($b)->post('/pesanan', ['studio_id' => $s->id, 'tanggal' => $this->besok(), 'mulai' => 12, 'selesai' => 14])
            ->assertRedirect(route('studio.show', $s))
            ->assertSessionHas('error');
        $this->assertSame(1, Booking::count());

        // jam yang bersebelahan boleh
        $this->actingAs($b)->post('/pesanan', ['studio_id' => $s->id, 'tanggal' => $this->besok(), 'mulai' => 13, 'selesai' => 15])
            ->assertRedirect();
        $this->assertSame(2, Booking::count());
    }

    public function test_tidak_bisa_memesan_studio_sendiri_atau_jam_lewat_atau_di_luar_jam_buka(): void
    {
        $s = $this->studio();
        $this->actingAs($s->owner)->post('/pesanan', ['studio_id' => $s->id, 'tanggal' => $this->besok(), 'mulai' => 10, 'selesai' => 12])
            ->assertSessionHas('error');

        $u = User::factory()->create();
        $this->actingAs($u)->post('/pesanan', ['studio_id' => $s->id, 'tanggal' => now()->format('Y-m-d'), 'mulai' => 8, 'selesai' => 10])
            ->assertSessionHas('error');
        $this->actingAs($u)->post('/pesanan', ['studio_id' => $s->id, 'tanggal' => $this->besok(), 'mulai' => 6, 'selesai' => 9])
            ->assertSessionHas('error');
        $this->assertSame(0, Booking::count());
    }

    public function test_batas_waktu_bayar_melepas_jadwal_tanpa_job(): void
    {
        $s = $this->studio();
        $a = User::factory()->create();
        $b = User::factory()->create();
        $bk = app(BookingService::class)->buat($a, $s, $this->besok(), 10, 12);

        Carbon::setTestNow(now()->addMinutes(16));
        $baru = app(BookingService::class)->buat($b, $s, $this->besok(), 10, 12);
        $this->assertNotNull($baru->id);

        $this->actingAs($a)->get(route('pesanan.show', $bk))->assertOk();
        $this->assertSame('kedaluwarsa', $bk->fresh()->status);
    }

    public function test_bayar_demo_mengonfirmasi_dan_mengunci_permanen(): void
    {
        $s = $this->studio();
        $a = User::factory()->create();
        $bk = app(BookingService::class)->buat($a, $s, $this->besok(), 10, 12);

        $this->actingAs($a)->post(route('pesanan.bayar-demo', $bk))->assertRedirect(route('pesanan.show', $bk));
        $this->assertSame('dikonfirmasi', $bk->fresh()->status);
        $this->assertDatabaseHas('payments', ['booking_id' => $bk->id, 'status' => 'settlement', 'gross_amount' => 200000]);
        $this->assertDatabaseHas('notifications', ['user_id' => $s->owner_id]);

        Carbon::setTestNow(now()->addHours(5));
        $this->assertTrue($s->fresh()->hasConflict(now()->addDay()->setTime(10, 0), now()->addDay()->setTime(12, 0)));
    }

    public function test_batal_membebaskan_jadwal(): void
    {
        $s = $this->studio();
        $a = User::factory()->create();
        $bk = app(BookingService::class)->buat($a, $s, $this->besok(), 10, 12);

        $this->actingAs($a)->post(route('pesanan.batal', $bk))->assertRedirect();
        $this->assertSame('dibatalkan', $bk->fresh()->status);
        $this->assertFalse($s->fresh()->hasConflict(now()->addDay()->setTime(10, 0), now()->addDay()->setTime(12, 0)));
    }

    public function test_pesanan_orang_lain_tidak_bisa_dibuka(): void
    {
        $s = $this->studio();
        $a = User::factory()->create();
        $x = User::factory()->create();
        $bk = app(BookingService::class)->buat($a, $s, $this->besok(), 10, 12);

        $this->actingAs($x)->get(route('pesanan.show', $bk))->assertForbidden();
        $this->actingAs($x)->post(route('pesanan.batal', $bk))->assertForbidden();
        $this->actingAs($s->owner)->get(route('pesanan.show', $bk))->assertOk();
        $this->app['auth']->forgetGuards();
        $this->get(route('pesanan.show', $bk))->assertRedirect(route('login'));
    }

    public function test_endpoint_jadwal_dan_harga(): void
    {
        $s = $this->studio();
        $u = User::factory()->create();
        app(BookingService::class)->buat($u, $s, $this->besok(), 10, 12);

        $this->getJson(route('studio.jadwal', $s) . '?tanggal=' . $this->besok())
            ->assertOk()->assertJsonPath('open', 8)->assertJsonPath('close', 20)->assertJsonCount(12, 'frames');

        $this->getJson(route('studio.harga', $s) . '?tanggal=' . $this->besok() . '&mulai=12&selesai=14')
            ->assertOk()->assertJsonPath('total_angka', 200000);
        $this->getJson(route('studio.harga', $s) . '?tanggal=' . $this->besok() . '&mulai=11&selesai=13')
            ->assertStatus(422);
        $this->getJson(route('studio.jadwal', $s) . '?tanggal=2030-01-01')->assertStatus(422);
    }

    public function test_pencarian_dan_urutan_terdekat(): void
    {
        $this->studio(['name' => 'Dekat', 'latitude' => -6.2000, 'longitude' => 106.8000, 'city' => 'Jakarta Pusat']);
        $this->studio(['name' => 'Jauh', 'latitude' => -6.9000, 'longitude' => 107.6000, 'city' => 'Bandung', 'price_hour' => 50000]);

        $this->get('/studio?lat=-6.2001&lng=106.8001&urut=terdekat')->assertOk()->assertSeeInOrder(['Dekat', 'Jauh']);
        $this->get('/studio?urut=termurah')->assertOk()->assertSeeInOrder(['Jauh', 'Dekat']);
        $this->get('/studio?kota=Bandung')->assertOk()->assertSee('Jauh')->assertDontSee('Dekat');
        $this->get('/studio?q=tidak-ada-yang-cocok')->assertOk()->assertSee('Belum ada studio yang cocok');
    }

    public function test_daftarkan_studio_dengan_foto_lalu_ubah_dan_nonaktifkan(): void
    {
        Storage::fake('uploads');
        $u = User::factory()->create();
        $kat = Category::first();

        $isi = [
            'type' => 'ruangan', 'name' => 'Studio Baru', 'category_id' => $kat->id, 'description' => 'Deskripsi studio baru.',
            'address' => 'Jl. Baru 2', 'city' => 'Depok', 'latitude' => -6.37, 'longitude' => 106.83,
            'whatsapp' => '081234567890', 'price_hour' => 90000, 'open_hour' => 9, 'close_hour' => 21,
            'facilities' => "AC\nWifi", 'fotos' => [UploadedFile::fake()->image('a.jpg', 1200, 900)],
        ];
        $this->actingAs($u)->post('/studio-saya', $isi)->assertRedirect(route('studio-saya.index'));

        $s = Studio::where('name', 'Studio Baru')->firstOrFail();
        $this->assertSame('aktif', $s->status);
        $this->assertSame(9, $s->openHour());
        $this->assertSame(1, $s->photos()->count());
        Storage::disk('uploads')->assertExists($s->photos()->first()->path);
        $this->get('/studio/' . $s->id)->assertOk()->assertSee('Studio Baru');

        $edit = $isi; unset($edit['fotos']); $edit['name'] = 'Studio Baru Ubah'; $edit['price_hour'] = 95000;
        $this->actingAs($u)->put('/studio-saya/' . $s->id, $edit)->assertRedirect(route('studio-saya.index'));
        $this->assertSame('Studio Baru Ubah', $s->fresh()->name);

        // tidak boleh menghapus satu-satunya foto
        $this->actingAs($u)->put('/studio-saya/' . $s->id, $edit + ['hapus_foto' => [$s->photos()->first()->id]])->assertSessionHasErrors('fotos');

        $this->actingAs($u)->patch('/studio-saya/' . $s->id . '/status')->assertRedirect();
        $this->assertSame('nonaktif', $s->fresh()->status);

        $lain = User::factory()->create();
        $this->actingAs($lain)->get('/studio-saya/' . $s->id . '/ubah')->assertForbidden();
    }

    public function test_validasi_form_studio(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->post('/studio-saya', ['name' => ''])->assertSessionHasErrors(['name', 'category_id', 'fotos', 'price_hour']);
        $this->actingAs($u)->post('/studio-saya', [
            'type' => 'ruangan', 'name' => 'X', 'category_id' => Category::first()->id, 'description' => 'd', 'address' => 'a', 'city' => 'c',
            'latitude' => -6.2, 'longitude' => 106.8, 'whatsapp' => '0812345678', 'price_hour' => 50000, 'open_hour' => 20, 'close_hour' => 10,
            'fotos' => [UploadedFile::fake()->image('a.jpg')],
        ])->assertSessionHasErrors('close_hour');
    }

    public function test_hanya_admin_boleh_masuk_panel(): void
    {
        $panel = \Filament\Facades\Filament::getPanel('admin');
        $biasa = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $adminBlokir = User::factory()->create(['role' => 'admin', 'is_blocked' => true]);

        $this->assertFalse($biasa->canAccessPanel($panel));
        $this->assertTrue($admin->canAccessPanel($panel));
        $this->assertFalse($adminBlokir->canAccessPanel($panel));
    }

    public function test_profil_dapat_diubah_dan_password_diganti(): void
    {
        $u = User::factory()->create(['password' => 'lama12345']);
        $this->actingAs($u)->put('/profil', ['name' => 'Nama Baru', 'phone' => '0899', 'city' => 'Bogor'])->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $u->fresh()->name);

        $this->actingAs($u)->put('/profil', ['name' => 'Nama Baru', 'password_lama' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasErrors('password_lama');
        $this->actingAs($u)->put('/profil', ['name' => 'Nama Baru', 'password_lama' => 'lama12345', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('baru12345', $u->fresh()->password));
    }

    public function test_halaman_pengguna_login_dan_semua_status_pesanan_tampil(): void
    {
        $s = $this->studio();
        $u = User::factory()->create();
        $svc = app(BookingService::class);

        $menunggu = $svc->buat($u, $s, $this->besok(), 10, 12);
        $lunas = $svc->buat($u, $s, $this->besok(), 13, 15);
        $svc->tandaiLunas($lunas);
        $batal = $svc->buat($u, $s, $this->besok(), 16, 18);
        $svc->batalkanPenyewa($batal);

        $this->actingAs($u);
        $this->get('/pesanan')->assertOk()->assertSee($menunggu->code)->assertSee('Riwayat')->assertSee('Batalkan pesanan')->assertSee('Lihat detail');
        $this->get(route('pesanan.show', $menunggu))->assertOk()->assertSee('Selesaikan pembayaran')->assertSee('Simulasikan pembayaran berhasil');
        $this->get(route('pesanan.show', $lunas))->assertOk()->assertSee('Pesanan dikonfirmasi');
        $this->get(route('pesanan.show', $batal))->assertOk()->assertSee('Dibatalkan');
        $this->getJson(route('pesanan.status', $menunggu))->assertOk()->assertJsonPath('status', 'menunggu_bayar');
        $this->get('/profil')->assertOk()->assertSee('Ganti password');
        $this->get('/studio-saya')->assertOk()->assertSee('belum mendaftarkan studio');
        $this->get('/studio-saya/baru')->assertOk()->assertSee('Daftarkan usahamu di sini');

        $this->actingAs($s->owner);
        $this->get('/studio-saya')->assertOk()->assertSee('Studio Uji');
        $this->get('/studio-saya/' . $s->id . '/ubah')->assertOk()->assertSee('Simpan perubahan');
        $this->get('/studio/' . $s->id)->assertOk()->assertSee('Ini studio milikmu');
    }

    public function test_halaman_galat_memakai_tampilan_sendiri(): void
    {
        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_batal_pesanan_lunas_melepas_jadwal_dan_memberi_notifikasi(): void
    {
        $s = $this->studio();
        $u = User::factory()->create();
        $svc = app(BookingService::class);
        $bk = $svc->buat($u, $s, $this->besok(), 10, 12);
        $svc->tandaiLunas($bk);

        $this->actingAs($u)->post(route('pesanan.batal', $bk))->assertSessionHas('status');
        $this->assertSame('dibatalkan', $bk->fresh()->status);
        $this->assertFalse($s->fresh()->hasConflict($bk->start_at, $bk->end_at));
        $this->assertDatabaseHas('notifications', ['user_id' => $s->owner_id, 'title' => 'Pesanan dibatalkan']);
        $this->get('/notifikasi')->assertOk()->assertSee('Pesanan dibatalkan');
    }

    private function isiStudio(array $ganti = []): array
    {
        return array_merge([
            'type' => 'ruangan', 'name' => 'Studio Foto', 'category_id' => Category::first()->id, 'description' => 'Deskripsi studio foto.',
            'address' => 'Jl. Foto 3', 'city' => 'Depok', 'latitude' => -6.37, 'longitude' => 106.83,
            'whatsapp' => '081234567890', 'price_hour' => 90000, 'open_hour' => 9, 'close_hour' => 21,
            'facilities' => "AC\nWifi",
        ], $ganti);
    }

    /** Lebar gambar tersimpan, dipakai untuk mengenali foto mana yang jadi sampul. */
    private function lebarFoto($foto): int
    {
        return getimagesizefromstring(Storage::disk('uploads')->get($foto->path))[0];
    }

    public function test_foto_baru_bisa_dipilih_jadi_sampul_saat_mendaftar_dan_mengubah(): void
    {
        Storage::fake('uploads');
        $u = User::factory()->create();

        // Mendaftar: foto ketiga (lebar 130) dipilih jadi sampul.
        $this->actingAs($u)->post('/studio-saya', $this->isiStudio([
            'fotos' => [UploadedFile::fake()->image('a.jpg', 110, 80), UploadedFile::fake()->image('b.jpg', 120, 80), UploadedFile::fake()->image('c.jpg', 130, 80)],
            'sampul_baru' => '2',
        ]))->assertRedirect(route('studio-saya.index'));

        $s = Studio::where('name', 'Studio Foto')->firstOrFail();
        $this->assertSame(3, $s->photos()->count());
        $this->assertSame([130, 110, 120], $s->photos()->get()->map(fn ($f) => $this->lebarFoto($f))->all());

        // Mengubah: tambah dua foto baru, pilih yang kedua (lebar 150) jadi sampul.
        $edit = $this->isiStudio();
        $this->actingAs($u)->put('/studio-saya/' . $s->id, $edit + [
            'fotos' => [UploadedFile::fake()->image('d.jpg', 140, 80), UploadedFile::fake()->image('e.jpg', 150, 80)],
            'hapus_foto' => [$s->photos()->get()[1]->id],
            'sampul_baru' => '1',
        ])->assertRedirect(route('studio-saya.index'));

        $lebar = $s->fresh()->photos()->get()->map(fn ($f) => $this->lebarFoto($f))->all();
        $this->assertCount(4, $lebar);
        $this->assertSame(150, $lebar[0]);
    }

    public function test_hapus_foto_lama_membuang_baris_dan_file_dan_sampul_lama_tetap_bisa_dipilih(): void
    {
        Storage::fake('uploads');
        $u = User::factory()->create();
        $this->actingAs($u)->post('/studio-saya', $this->isiStudio([
            'fotos' => [UploadedFile::fake()->image('a.jpg', 110, 80), UploadedFile::fake()->image('b.jpg', 120, 80), UploadedFile::fake()->image('c.jpg', 130, 80)],
        ]))->assertRedirect();
        $s = Studio::where('name', 'Studio Foto')->firstOrFail();
        [$f1, $f2, $f3] = $s->photos()->get()->all();

        // Hapus foto pertama (sampul lama) dan pilih foto ketiga (lama) jadi sampul.
        $this->actingAs($u)->put('/studio-saya/' . $s->id, $this->isiStudio() + [
            'hapus_foto' => [$f1->id], 'sampul' => (string) $f3->id,
        ])->assertRedirect();

        $this->assertDatabaseMissing('studio_photos', ['id' => $f1->id]);
        Storage::disk('uploads')->assertMissing($f1->path);
        Storage::disk('uploads')->assertExists($f2->path);
        $this->assertSame([$f3->id, $f2->id], $s->fresh()->photos()->pluck('id')->all());
    }

    public function test_pilihan_sampul_baru_yang_tidak_valid_diabaikan(): void
    {
        Storage::fake('uploads');
        $u = User::factory()->create();
        $this->actingAs($u)->post('/studio-saya', $this->isiStudio([
            'fotos' => [UploadedFile::fake()->image('a.jpg', 110, 80), UploadedFile::fake()->image('b.jpg', 120, 80)],
            'sampul_baru' => '99',
        ]))->assertRedirect();
        $s = Studio::where('name', 'Studio Foto')->firstOrFail();
        $this->assertSame([110, 120], $s->photos()->get()->map(fn ($f) => $this->lebarFoto($f))->all());

        foreach (['abc', '-1', '1.5', ['x']] as $ngawur) {
            $this->actingAs($u)->put('/studio-saya/' . $s->id, $this->isiStudio() + ['sampul_baru' => $ngawur])->assertRedirect();
        }
        $this->assertSame([110, 120], $s->fresh()->photos()->get()->map(fn ($f) => $this->lebarFoto($f))->all());
    }

    public function test_form_foto_memuat_kolom_sampul_baru_dan_petunjuk_hapus(): void
    {
        $u = User::factory()->create();
        $s = $this->studio(['owner' => $u]);
        $s->photos()->create(['path' => 'demo/contoh.jpg', 'sort_order' => 0]);

        $this->actingAs($u)->get('/studio-saya/baru')->assertOk()->assertSee('name="sampul_baru"', false);
        $this->actingAs($u)->get('/studio-saya/' . $s->id . '/ubah')->assertOk()
            ->assertSee('name="sampul_baru"', false)->assertSee('Akan dihapus', false);
    }
}
