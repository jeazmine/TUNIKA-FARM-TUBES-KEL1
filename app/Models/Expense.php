<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    public const CATEGORIES = [
        'Bibit & Benih', 'Nutrisi', 'Media Tanam', 'Listrik & Air',
        'Transportasi', 'Peralatan', 'Refund komplain', 'Lainnya',
    ];

    protected $fillable = ['spent_at', 'category', 'description', 'amount', 'user_id'];

    protected function casts(): array
    {
        return ['spent_at' => 'date', 'amount' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
