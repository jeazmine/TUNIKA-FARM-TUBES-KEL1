<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    public const TYPES = ['Resto', 'Supplier', 'Broker', 'Lainnya'];

    protected $fillable = ['name', 'type', 'whatsapp', 'address', 'area_id'];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }


    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Samakan format nomor: +62 / 62 / 08 menjadi 08xxxx tanpa spasi. */
    public static function normalizeWhatsapp(?string $number): string
    {
        $n = preg_replace('/[\s\-().]/', '', (string) $number);
        if (str_starts_with($n, '+62')) {
            $n = '0'.substr($n, 3);
        } elseif (str_starts_with($n, '62')) {
            $n = '0'.substr($n, 2);
        }

        return $n;
    }
}
