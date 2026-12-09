<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'actor',
        'message',
    ];

    /**
     * Catat aktivitas.
     * user_id hanya boleh berasal dari akun staf/pemilik.
     */
    public static function record(string $message, ?string $actor = null): void
    {
        // Ambil akun staf/pemilik secara eksplisit.
        $user = Auth::guard('web')->user();

        static::create([
            'user_id' => $user?->id,
            'actor' => $actor ?? $user?->name ?? 'Pembeli',
            'message' => $message,
        ]);
    }
}
