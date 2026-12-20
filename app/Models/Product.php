<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** Rata-rata hasil panen satu meja (kg), dari wawancara pemilik. */
    public const KG_PER_TABLE = ProductionTable::ESTIMASI_KG_PER_MEJA;

    protected $fillable = ['name', 'price_per_kg', 'stock_kg', 'min_stock_kg', 'is_active', 'image'];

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

    /** Bentuk tanaman di gambar meja: pakcoy atau selada (bawaan). */
    public function plantType(): string
    {
        return stripos($this->name, 'pakcoy') !== false ? 'pakcoy' : 'selada';
    }

    /** Produk untuk kunci sayur di URL: 'selada' atau 'pakcoy'. */
    public static function forType(string $type): ?self
    {
        return static::where('name', 'like', $type === 'pakcoy' ? '%pakcoy%' : 'Selada%')->orderBy('id')->first();
    }

    /** Nama pendek untuk label meja: "Selada" atau "Pakcoy". */
    public function shortName(): string
    {
        return $this->plantType() === 'pakcoy' ? 'Pakcoy' : 'Selada';
    }

    /** Estimasi stok dari meja yang siap panen (meja × 30 kg). */
    public function estimatedFromTables(): float
    {
        return $this->productionTables()->active()->ready()->count() * self::KG_PER_TABLE;
    }
}
