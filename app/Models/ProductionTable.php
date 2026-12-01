<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionTable extends Model
{
    /** Hari dari biji pertama ditanam sampai siap panen. */
    public const UMUR_PANEN_HARI = 45;

    /** Perkiraan hasil satu meja saat panen (kg). */
    public const ESTIMASI_KG_PER_MEJA = 30;

    public const STATUSES = [
        'kosong' => 'Kosong',
        'tanam' => 'Tanam',
        'siap_panen' => 'Siap panen',
    ];

    protected $fillable = ['number', 'status', 'product_id', 'planted_at', 'is_active'];

    protected function casts(): array
    {
        return ['planted_at' => 'date', 'is_active' => 'boolean'];
    }

    /**
     * product_id = jenis sayur tetap meja ini; kosong/terisi ditentukan oleh planted_at.
     * Status dihitung dari tanggal mulai tanam setiap kali dibaca, jadi berubah sendiri
     * tanpa cron: kosong, tanam (umur < 45 hari), atau siap panen (umur >= 45 hari).
     */
    protected function status(): Attribute
    {
        return Attribute::get(function ($stored) {
            $age = $this->ageInDays();
            if ($age === null) {
                return 'kosong';
            }

            return $age >= self::UMUR_PANEN_HARI ? 'siap_panen' : 'tanam';
        });
    }

    /** Meja yang sudah ditanami dan umurnya cukup untuk dipanen. */
    public function scopeReady(Builder $q): Builder
    {
        return $q->whereNotNull('planted_at')->whereDate('planted_at', '<=', today()->subDays(self::UMUR_PANEN_HARI)->toDateString());
    }

    public function scopeEmpty(Builder $q): Builder
    {
        return $q->whereNull('planted_at');
    }

    /** Hanya meja yang dipakai (tidak dinonaktifkan pemilik). */
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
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

    /** Contoh: "Selada · Meja 03". */
    public function fullLabel(): string
    {
        return ($this->product?->shortName() ?? 'Meja').' · '.$this->label();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Umur tanaman dalam hari (hari ini, zona Asia/Jakarta), atau null jika kosong. */
    public function ageInDays(): ?int
    {
        return $this->planted_at ? max(0, (int) $this->planted_at->copy()->startOfDay()->diffInDays(today())) : null;
    }

    public function harvestDate()
    {
        return $this->planted_at?->copy()->addDays(self::UMUR_PANEN_HARI);
    }

    /** Ukuran tanaman 0..1.08 untuk gambar meja. */
    public function plantScale(?int $age = null): float
    {
        $age ??= $this->ageInDays();
        if ($age === null) {
            return 0;
        }

        return $age >= self::UMUR_PANEN_HARI ? 1.08 : round(0.22 + 0.7 * ($age / self::UMUR_PANEN_HARI), 3);
    }

    /** Simpan status yang cocok dengan umur sekarang di kolom database. */
    public function syncStoredStatus(): void
    {
        $this->forceFill(['status' => $this->status])->save();
    }
}
