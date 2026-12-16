<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'booking_id', 'order_id', 'gateway', 'payment_type', 'qr_string', 'qr_url',
        'transaction_id', 'gross_amount', 'status', 'expires_at', 'paid_at', 'raw_notification',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}
