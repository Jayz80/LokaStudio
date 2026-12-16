<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class UploadController extends Controller
{
    public function show(string $path)
    {
        if (! preg_match('/\.(jpe?g|png|webp)$/i', $path) || str_contains($path, '..')) {
            abort(404);
        }

        $disk = Storage::disk('uploads');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }
}
