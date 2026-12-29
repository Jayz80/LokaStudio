<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudioPhoto extends Model
{
    protected $fillable = ['studio_id', 'path', 'sort_order'];

    public function studio()
    {
        return $this->belongsTo(Studio::class);
    }

    public function url(): string
    {
        $path = (string) $this->path;

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Foto contoh disimpan di public/demo; foto unggahan lewat rute /uploads.
        if (str_starts_with($path, 'demo/')) {
            return asset($path);
        }

        return route('uploads', ['path' => ltrim($path, '/')]);
    }
}