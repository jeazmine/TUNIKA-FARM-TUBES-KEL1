<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** Rata-rata hasil panen satu meja (kg), dari wawancara pemilik. */
    public const KG_PER_TABLE = 30;

    protected $fillable = ['name', 'price_per_kg', 'stock_kg', 'min_stock_kg', 'is_active'];

    protected function casts(): array
    {
        return [
            'price_per_kg' => 'integer',
            'stock_kg' => 'float',
            'min_stock_kg' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function productionTables(): HasMany
    {
        return $this->hasMany(ProductionTable::class);
    }

    public function isLow(): bool
    {
        return $this->stock_kg < $this->min_stock_kg;
    }

    /** Estimasi stok dari meja yang siap panen (meja × 30 kg). */
    public function estimatedFromTables(): float
    {
        return $this->productionTables()->where('status', 'siap_panen')->count() * self::KG_PER_TABLE;
    }
}
