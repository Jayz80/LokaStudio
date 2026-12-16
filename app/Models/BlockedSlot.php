<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlockedSlot extends Model
{
    protected $fillable = ['studio_id', 'start_at', 'end_at', 'reason'];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    public function studio()
    {
        return $this->belongsTo(Studio::class);
    }
}
