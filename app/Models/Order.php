<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'baru' => 'Baru',
        'dikonfirmasi' => 'Dikonfirmasi',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    /** Status yang dihitung sebagai penjualan (stok sudah dikurangi). */
    public const SOLD = ['dikonfirmasi', 'dikirim', 'selesai'];

    /** Status yang masih perlu dikerjakan staf. */
    public const OPEN = ['baru', 'dikonfirmasi', 'dikirim'];

    protected $fillable = [
        'code', 'customer_id', 'delivery_date', 'status', 'payment_status',
        'payment_proof', 'payment_submitted_at', 'payment_reject_note', 'paid_at', 'source', 'total', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'paid_at' => 'date',
            'payment_submitted_at' => 'datetime',
            'total' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeSold(Builder $q): Builder
    {
        return $q->whereIn('status', self::SOLD);
    }

    /** Belum ada bukti bayar (pembeli belum membayar, atau membayar langsung dan belum dicatat). */
    public function scopeAwaitingPayment(Builder $q): Builder
    {
        return $q->where('payment_status', 'belum')->whereNull('payment_submitted_at')->whereNotIn('status', ['ditolak', 'dibatalkan']);
    }

    /** Bukti bayar sudah masuk, menunggu dicek staf. */
    public function scopeAwaitingVerification(Builder $q): Builder
    {
        return $q->where('payment_status', 'belum')->whereNotNull('payment_submitted_at')->whereNotIn('status', ['ditolak', 'dibatalkan']);
    }

    /** Pemasukan: lunas dan pesanannya tidak batal. */
    public function scopePaid(Builder $q): Builder
    {
        return $q->where('payment_status', 'lunas')->whereNotIn('status', ['ditolak', 'dibatalkan']);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'lunas';
    }

    /** Pembeli masih boleh membayar / mengirim ulang bukti. */
    public function canBePaidOnline(): bool
    {
        return ! $this->isPaid() && ! $this->isClosed() && $this->payment_submitted_at === null;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function itemsText(): string
    {
        return $this->items->map(fn ($i) => $i->product->name.' '.fmt_kg($i->qty_kg))->join(', ');
    }

    public function isClosed(): bool
    {
        return in_array($this->status, ['ditolak', 'dibatalkan']);
    }

    /**
     * Status berikutnya yang boleh dipilih dari status sekarang.
     * Aturan ini mencegah lompatan status yang tidak masuk akal.
     */
    public function allowedNextStatuses(): array
    {
        return match ($this->status) {
            'baru' => ['dikonfirmasi', 'ditolak'],
            'dikonfirmasi' => ['dikirim', 'dibatalkan'],
            'dikirim' => ['selesai'],
            default => [],
        };
    }

    public static function nextCode(): string
    {
        $last = static::max('id') ?? 0;

        return 'TF-'.str_pad($last + 1, 4, '0', STR_PAD_LEFT);
    }

    /** Hari kirim Tunika Farm: Senin, Rabu, Jumat. */
    public static function deliveryDates(int $count = 6): array
    {
        $dates = [];
        $d = today()->addDay();
        while (count($dates) < $count) {
            if (in_array($d->dayOfWeekIso, [1, 3, 5])) {
                $dates[] = $d->toDateString();
            }
            $d = $d->addDay();
        }

        return $dates;
    }
}
