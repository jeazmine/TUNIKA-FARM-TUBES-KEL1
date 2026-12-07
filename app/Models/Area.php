<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Area pengiriman (kota + kecamatan) beserta jarak ke kebun. */
class Area extends Model
{
    protected $fillable = ['city', 'district', 'distance_km'];

    protected function casts(): array
    {
        return ['distance_km' => 'float'];
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function label(): string
    {
        return "{$this->district}, {$this->city}";
    }

    /** Jarak tanpa nol di belakang koma: 5 menjadi "5", 8.5 menjadi "8,5". */
    public function distanceText(): string
    {
        return rtrim(rtrim(number_format($this->distance_km, 1, ',', '.'), '0'), ',').' km';
    }
}
