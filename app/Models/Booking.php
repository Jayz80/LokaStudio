<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    public const STATUS_LABEL = [
        'menunggu_bayar' => 'Menunggu pembayaran',
        'dikonfirmasi' => 'Dikonfirmasi',
        'kedaluwarsa' => 'Kedaluwarsa',
        'dibatalkan' => 'Dibatalkan',
        'selesai' => 'Selesai',
        'tidak_hadir' => 'Tidak hadir',
    ];

    protected $fillable = [
        'code', 'user_id', 'studio_id', 'start_at', 'end_at', 'package',
        'base_price', 'discount_amount', 'total_price', 'status', 'expires_at',
        'cancelled_by', 'cancel_reason', 'note',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function studio()
    {
        return $this->belongsTo(Studio::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    /**
     * Booking yang mengunci jadwal: sudah dikonfirmasi, atau masih menunggu bayar
     * dan belum lewat batas waktu. Kedaluwarsa dihitung di sini, tanpa job terjadwal.
     */
    public function scopeMengunci($query)
    {
        return $query->where(function ($q) {
            $q->whereIn('status', ['dikonfirmasi', 'selesai', 'tidak_hadir'])
              ->orWhere(function ($q2) {
                  $q2->where('status', 'menunggu_bayar')
                     ->where('expires_at', '>', now());
              });
        });
    }

    public function isKedaluwarsa(): bool
    {
        return $this->status === 'menunggu_bayar'
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    /** Simpan status kedaluwarsa jika batas bayar terlewati. */
    public function segarkan(): self
    {
        if ($this->isKedaluwarsa()) {
            $this->update(['status' => 'kedaluwarsa']);
        }

        return $this;
    }

    public function bisaDibayar(): bool
    {
        return $this->status === 'menunggu_bayar' && ! $this->isKedaluwarsa();
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'menunggu_bayar' => 'is-menunggu',
            'dikonfirmasi', 'selesai' => 'is-ok',
            'dibatalkan', 'kedaluwarsa', 'tidak_hadir' => 'is-off',
            default => '',
        };
    }

    public function durasiJam(): int
    {
        return (int) $this->start_at->diffInHours($this->end_at);
    }
}
