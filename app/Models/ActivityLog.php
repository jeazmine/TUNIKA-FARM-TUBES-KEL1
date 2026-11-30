<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'actor', 'message'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Catat aktivitas. Jika tidak ada yang login, pelaku diisi nama pembeli. */
    public static function record(string $message, ?string $actor = null): void
    {
        $user = auth()->user();
        static::create([
            'user_id' => $user?->id,
            'actor' => $actor ?? $user?->name ?? 'Pembeli',
            'message' => $message,
        ]);
    }
}
