<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $kategori = [
            'Visual & Foto',
            'Konten & Live',
            'Musik & Audio',
            'Gerak & Kreatif',
        ];

        foreach ($kategori as $nama) {
            Category::updateOrCreate(
                ['slug' => Str::slug($nama)],
                ['name' => $nama]
            );
        }
    }
}
