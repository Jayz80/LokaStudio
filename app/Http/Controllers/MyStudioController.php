<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Studio;
use App\Services\UploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class MyStudioController extends Controller
{
    public function index(Request $r)
    {
        $studios = $r->user()->studios()->with(['category', 'photos'])->latest()->get();

        return view('studios.mine', compact('studios'));
    }

    public function create()
    {
        $studio = new Studio([
            'type' => 'ruangan', 'open_time' => '09:00:00', 'close_time' => '21:00:00',
            'latitude' => -6.2088, 'longitude' => 106.8456,
        ]);

        return view('studios.form', [
            'studio' => $studio,
            'kategori' => Category::orderBy('id')->get(),
            'mode' => 'create',
        ]);
    }

    public function store(Request $r, UploadService $upload)
    {
        $data = $r->validate($this->rules(true), $this->pesan(), $this->nama());
        $files = $r->file('fotos', []);
        $savedPaths = [];

        try {
            $studio = DB::transaction(function () use ($r, $data, $upload, $files, &$savedPaths) {
                $studio = $r->user()->studios()->create($this->atribut($data) + [
                    'status' => config('lokastudio.verify_studios') ? 'menunggu' : 'aktif',
                ]);

                $dibuat = $this->simpanFotoBaru($studio, $upload, $files, 0, $savedPaths);
                $this->terapkanSampulBaru($studio, $dibuat, $r->input('sampul_baru'));

                return $studio;
            });
        } catch (Throwable $e) {
            foreach ($savedPaths as $path) {
                $upload->hapus($path);
            }

            return back()->withInput()->withErrors([
                'fotos' => 'Gagal menyimpan foto ke server. Coba lagi atau periksa konfigurasi storage.',
            ]);
        }

        $pesan = $studio->status === 'aktif'
            ? 'Studio berhasil didaftarkan dan sudah tampil di LokaStudio.'
            : 'Studio berhasil didaftarkan. Menunggu persetujuan admin sebelum tampil.';

        return redirect()->route('studio-saya.index')->with('status', $pesan);
    }

    public function edit(Request $r, Studio $studio)
    {
        $this->milik($r, $studio);
        $studio->load('photos');

        return view('studios.form', [
            'studio' => $studio,
            'kategori' => Category::orderBy('id')->get(),
            'mode' => 'edit',
        ]);
    }

    public function update(Request $r, Studio $studio, UploadService $upload)
    {
        $this->milik($r, $studio);
        $data = $r->validate($this->rules(false), $this->pesan(), $this->nama());

        $hapus = collect($r->input('hapus_foto', []))->map(fn ($v) => (int) $v)->all();
        $sisa = $studio->photos()->whereNotIn('id', $hapus)->count();
        $files = $r->file('fotos', []);
        $baru = count($files);

        if ($sisa + $baru < 1) {
            return back()->withInput()->withErrors(['fotos' => 'Studio harus punya minimal 1 foto.']);
        }
        if ($sisa + $baru > (int) config('lokastudio.max_photos')) {
            return back()->withInput()->withErrors(['fotos' => 'Maksimal ' . config('lokastudio.max_photos') . ' foto per studio.']);
        }

        $savedPaths = [];

        try {
            DB::transaction(function () use ($r, $studio, $upload, $data, $hapus, $files, &$savedPaths) {
                $studio->update($this->atribut($data));

                foreach ($studio->photos()->whereIn('id', $hapus)->get() as $foto) {
                    $upload->hapus($foto->path);
                    $foto->delete();
                }

                $urutan = (int) $studio->photos()->max('sort_order') + 1;
                $dibuat = $this->simpanFotoBaru($studio, $upload, $files, $urutan, $savedPaths);

                if (! $this->terapkanSampulBaru($studio, $dibuat, $r->input('sampul_baru')) && $r->filled('sampul')) {
                    $this->jadikanSampul($studio, (int) $r->input('sampul'));
                }
            });
        } catch (Throwable $e) {
            foreach ($savedPaths as $path) {
                $upload->hapus($path);
            }

            return back()->withInput()->withErrors([
                'fotos' => 'Gagal menyimpan foto baru ke server. Perubahan foto dibatalkan.',
            ]);
        }

        return redirect()->route('studio-saya.index')->with('status', 'Perubahan studio disimpan.');
    }

    public function status(Request $r, Studio $studio)
    {
        $this->milik($r, $studio);

        if (! in_array($studio->status, ['aktif', 'nonaktif'], true)) {
            return back()->with('error', 'Status studio ini diatur oleh admin.');
        }

        $studio->update(['status' => $studio->status === 'aktif' ? 'nonaktif' : 'aktif']);

        return back()->with('status', $studio->status === 'aktif' ? 'Studio diaktifkan kembali.' : 'Studio dinonaktifkan. Tidak akan tampil di pencarian.');
    }

    /** Simpan foto-foto baru berurutan dan kembalikan model-modelnya sesuai urutan unggah. */
    private function simpanFotoBaru(Studio $studio, UploadService $upload, array $files, int $urutanAwal, array &$savedPaths = []): array
    {
        $dibuat = [];
        foreach ($files as $file) {
            $path = $upload->simpanFoto($file, 'studios/' . $studio->id);
            $savedPaths[] = $path;
            $dibuat[] = $studio->photos()->create([
                'path' => $path,
                'sort_order' => $urutanAwal++,
            ]);
        }

        return $dibuat;
    }

    /** Jadikan salah satu foto yang baru diunggah sebagai sampul. True jika pilihan valid dan diterapkan. */
    private function terapkanSampulBaru(Studio $studio, array $dibuat, mixed $pilihan): bool
    {
        if (! is_scalar($pilihan) || ! ctype_digit((string) $pilihan) || ! isset($dibuat[(int) $pilihan])) {
            return false;
        }

        $this->jadikanSampul($studio, $dibuat[(int) $pilihan]->id);

        return true;
    }

    private function jadikanSampul(Studio $studio, int $fotoId): void
    {
        $foto = $studio->photos()->whereKey($fotoId)->first();
        if (! $foto) {
            return;
        }
        $studio->photos()->where('id', '!=', $foto->id)->increment('sort_order');
        $foto->update(['sort_order' => 0]);
    }

    private function milik(Request $r, Studio $studio): void
    {
        abort_unless($r->user()->id === $studio->owner_id, 403);
    }

    private function rules(bool $create): array
    {
        $maks = (int) config('lokastudio.max_photos');

        return [
            'name' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'exists:categories,id'],
            'type' => ['required', 'in:ruangan,alat'],
            'description' => ['required', 'string', 'max:3000'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:80'],
            'latitude' => ['required', 'numeric', 'between:-11.5,6.5'],
            'longitude' => ['required', 'numeric', 'between:94,142'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'facilities' => ['nullable', 'string', 'max:1500'],
            'rules' => ['nullable', 'string', 'max:1500'],
            'cancellation_policy' => ['nullable', 'string', 'max:800'],
            'whatsapp' => ['required', 'regex:/^[0-9+\s\-]{8,20}$/'],
            'price_hour' => ['required', 'integer', 'min:1000', 'max:50000000'],
            'price_12h' => ['nullable', 'integer', 'min:1000', 'max:100000000'],
            'price_day' => ['nullable', 'integer', 'min:1000', 'max:200000000'],
            'open_hour' => ['required', 'integer', 'between:0,23'],
            'close_hour' => ['required', 'integer', 'between:1,24', 'gt:open_hour'],
            'fotos' => $create ? ['required', 'array', 'min:1', 'max:' . $maks] : ['nullable', 'array', 'max:' . $maks],
            'fotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    private function pesan(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute terlalu panjang atau terlalu besar.',
            'min' => ':attribute terlalu kecil.',
            'integer' => ':attribute harus berupa angka bulat.',
            'numeric' => ':attribute harus berupa angka.',
            'between' => ':attribute di luar rentang yang diizinkan.',
            'exists' => ':attribute tidak valid.',
            'in' => ':attribute tidak valid.',
            'regex' => 'Format :attribute tidak valid. Gunakan angka, misalnya 081234567890.',
            'close_hour.gt' => 'Jam tutup harus lebih akhir dari jam buka.',
            'fotos.required' => 'Unggah minimal 1 foto studio.',
            'fotos.*.image' => 'File harus berupa gambar.',
            'fotos.*.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'fotos.*.max' => 'Ukuran satu foto maksimal 5 MB.',
        ];
    }

    private function nama(): array
    {
        return [
            'name' => 'Nama usaha', 'category_id' => 'Kategori', 'type' => 'Jenis', 'description' => 'Deskripsi',
            'address' => 'Alamat', 'city' => 'Kota', 'latitude' => 'Lokasi di peta', 'longitude' => 'Lokasi di peta',
            'capacity' => 'Kapasitas', 'facilities' => 'Fasilitas', 'rules' => 'Aturan', 'cancellation_policy' => 'Kebijakan pembatalan',
            'whatsapp' => 'Nomor WhatsApp', 'price_hour' => 'Harga per jam', 'price_12h' => 'Harga paket 12 jam',
            'price_day' => 'Harga per hari', 'open_hour' => 'Jam buka', 'close_hour' => 'Jam tutup', 'fotos' => 'Foto',
        ];
    }

    private function atribut(array $d): array
    {
        $rapi = fn (?string $t) => $t === null ? null : trim(preg_replace("/[ \t]*\r?\n[ \t]*/", "\n", $t));

        return [
            'name' => trim($d['name']),
            'category_id' => $d['category_id'],
            'type' => $d['type'],
            'description' => $rapi($d['description']),
            'address' => trim($d['address']),
            'city' => trim($d['city']),
            'latitude' => $d['latitude'],
            'longitude' => $d['longitude'],
            'capacity' => $d['capacity'] ?? null,
            'facilities' => $rapi($d['facilities'] ?? null),
            'rules' => $rapi($d['rules'] ?? null),
            'cancellation_policy' => $rapi($d['cancellation_policy'] ?? null),
            'whatsapp' => preg_replace('/\s+/', '', $d['whatsapp']),
            'price_hour' => $d['price_hour'],
            'price_12h' => $d['price_12h'] ?? null,
            'price_day' => $d['price_day'] ?? null,
            'open_time' => sprintf('%02d:00:00', $d['open_hour']),
            'close_time' => sprintf('%02d:00:00', $d['close_hour']),
        ];
    }
}