<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Harvest extends Model
{
    protected $fillable = ['production_table_id', 'product_id', 'user_id', 'harvested_at', 'weight_kg'];

    protected function casts(): array
    {
        return ['harvested_at' => 'date', 'weight_kg' => 'float'];
    }

    public function productionTable(): BelongsTo
    {
        return $this->belongsTo(ProductionTable::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
