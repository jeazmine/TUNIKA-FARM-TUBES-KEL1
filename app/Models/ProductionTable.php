<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionTable extends Model
{
    public const STATUSES = [
        'kosong' => 'Kosong',
        'semai' => 'Semai',
        'tanam' => 'Tanam',
        'siap_panen' => 'Siap Panen',
    ];

    protected $fillable = ['number', 'status', 'product_id', 'planted_at'];

    protected function casts(): array
    {
        return ['planted_at' => 'date'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function harvests(): HasMany
    {
        return $this->hasMany(Harvest::class);
    }

    public function label(): string
    {
        return 'Meja '.str_pad($this->number, 2, '0', STR_PAD_LEFT);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function ageInDays(): ?int
    {
        return $this->planted_at ? (int) $this->planted_at->diffInDays(today()) : null;
    }
}
