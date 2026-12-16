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
        // Foto contoh disimpan di public/demo; foto unggahan lewat rute /uploads.
        if (str_starts_with($this->path, 'demo/')) {
            return asset($this->path);
        }

        return route('uploads', ['path' => $this->path]);
    }
}
