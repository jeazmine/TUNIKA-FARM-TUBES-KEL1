<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Area pengiriman (kota + kecamatan) beserta jarak ke kebun. */
class Area extends Model
{
    /** Batas jarak (km). Sampai batas ini, termasuk tepat 20 km, dihitung dekat. */
    public const FAR_KM = 20;

    /** Minimal total kg satu pesanan untuk area dekat dan jauh. */
    public const MIN_KG_NEAR = 10;
    public const MIN_KG_FAR = 50;

    protected $fillable = ['city', 'district', 'distance_km'];

    protected function casts(): array
    {
        return ['distance_km' => 'float'];
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /** Minimal total kg satu pesanan untuk area ini. */
    public function minKg(): int
    {
        return $this->distance_km > self::FAR_KM ? self::MIN_KG_FAR : self::MIN_KG_NEAR;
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
