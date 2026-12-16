<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Studio extends Model
{
    protected $fillable = [
        'owner_id', 'category_id', 'type', 'name', 'description', 'address', 'city',
        'latitude', 'longitude', 'capacity', 'facilities', 'rules', 'cancellation_policy',
        'whatsapp', 'price_hour', 'price_12h', 'price_day', 'open_time', 'close_time',
        'status', 'rejection_note', 'avg_rating', 'review_count',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'avg_rating' => 'float',
    ];

    /** Jarak dari lokasi pengguna, diisi saat pencarian. */
    public ?float $jarak_km = null;

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function photos()
    {
        return $this->hasMany(StudioPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function promos()
    {
        return $this->hasMany(Promo::class);
    }

    public function blockedSlots()
    {
        return $this->hasMany(BlockedSlot::class);
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    public function openHour(): int
    {
        return (int) substr((string) $this->open_time, 0, 2);
    }

    public function closeHour(): int
    {
        return (int) substr((string) $this->close_time, 0, 2);
    }

    public function coverUrl(): string
    {
        $photo = $this->relationLoaded('photos') ? $this->photos->first() : $this->photos()->first();

        return $photo ? $photo->url() : asset('demo/kosong.jpg');
    }

    public function fasilitasList(): array
    {
        return $this->lines($this->facilities);
    }

    public function aturanList(): array
    {
        return $this->lines($this->rules);
    }

    private function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text))));
    }

    public function promoAktif(): ?Promo
    {
        $promos = $this->relationLoaded('promos') ? $this->promos : $this->promos()->get();

        return $promos
            ->filter(fn (Promo $p) => $p->is_active && $p->starts_at <= now() && $p->ends_at >= now())
            ->sortByDesc('percent')
            ->first();
    }

    public function activePromo(): ?Promo
    {
        return $this->promoAktif();
    }

    public function hargaSetelahPromo(int $harga): int
    {
        $promo = $this->promoAktif();

        return $promo ? $harga - intdiv($harga * $promo->percent, 100) : $harga;
    }

    /**
     * True jika rentang waktu bentrok dengan booking yang mengunci atau jadwal yang diblokir.
     */
    public function hasConflict($start, $end): bool
    {
        $bookingBentrok = $this->bookings()
            ->mengunci()
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->exists();

        if ($bookingBentrok) {
            return true;
        }

        return $this->blockedSlots()
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->exists();
    }
}
