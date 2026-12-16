<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'slug'];

    public function studios()
    {
        return $this->hasMany(Studio::class);
    }

    /** Nama ikon di sprite, berdasarkan slug kategori. */
    public function icon(): string
    {
        return match ($this->slug) {
            'visual-foto' => 'camera',
            'konten-live' => 'live',
            'musik-audio' => 'headphones',
            'gerak-kreatif' => 'move',
            default => 'camera',
        };
    }

    public function contoh(): string
    {
        return match ($this->slug) {
            'visual-foto' => 'Foto produk, self-photo, green screen, foto komersial',
            'konten-live' => 'Live jualan, podcast, YouTube, kreator konten',
            'musik-audio' => 'Latihan band, rekaman, voice over, mixing',
            'gerak-kreatif' => 'Dance, yoga, ruang workshop, mini screening',
            default => '',
        };
    }
}
