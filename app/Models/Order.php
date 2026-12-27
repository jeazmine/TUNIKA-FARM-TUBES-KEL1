<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'menunggu_verifikasi' => 'Menunggu verifikasi',
        'diproses' => 'Diproses',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    /** Status yang dihitung sebagai penjualan (pembayaran sudah dibenarkan). */
    public const SOLD = ['diproses', 'dikirim', 'selesai'];

    /** Status yang masih perlu dikerjakan staf. */
    public const OPEN = ['menunggu_verifikasi', 'diproses', 'dikirim'];

    protected $fillable = [
        'code', 'track_token', 'customer_id', 'delivery_date', 'status', 'payment_status',
        'payment_proof', 'payment_submitted_at', 'payment_reject_note', 'cancel_note', 'paid_at', 'source', 'total', 'notes',
        'subtotal', 'shipping_fee', 'shipping_distance_km', 'distance_source', 'dest_lat', 'dest_lng',
    ];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'paid_at' => 'date',
            'payment_submitted_at' => 'datetime',
            'total' => 'integer',
            'subtotal' => 'integer',
            'shipping_fee' => 'integer',
            'shipping_distance_km' => 'float',
            'dest_lat' => 'float',
            'dest_lng' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->track_token ??= \Illuminate\Support\Str::random(32);
        });
    }

    /** Link status publik untuk pembeli (memakai APP_URL). */
    public function statusUrl(): string
    {
        return url('/pesanan/'.$this->track_token);
    }

    /** Link wa.me berisi pesan sesuai status, atau null jika status itu tidak punya template. */
    public function whatsappUrl(): ?string
    {
        $template = config('tunika.wa_templates.'.$this->status);
        if (! $template || ! $this->customer) {
            return null;
        }

        $message = strtr($template, [
            '{nama}' => $this->customer->name,
            '{kode}' => $this->code,
            '{tanggal_kirim}' => tgl($this->delivery_date, 'l, j F Y'),
            '{link}' => $this->statusUrl(),
            '{alasan}' => (string) $this->payment_reject_note,
            '{subtotal}' => rupiah($this->subtotal),
            '{ongkir}' => rupiah($this->shipping_fee),
            '{total}' => rupiah($this->total),
        ]);

        $number = preg_replace('/\D/', '', (string) $this->customer->whatsapp);
        $number = '62'.ltrim($number, '0');

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class)->latest('id');
    }

    /** Alasan komplain tidak bisa diajukan, atau null jika boleh. */
    public function complaintBlockReason(): ?string
    {
        $late = $this->status === 'diproses' && $this->delivery_date->lt(today());

        if (! in_array($this->status, ['dikirim', 'selesai'], true) && ! $late) {
            return 'Komplain bisa diajukan setelah pesanan dikirim atau lewat dari tanggal kirim.';
        }

        if ($this->complaints()->where('status', '!=', 'ditolak')->exists()) {
            return 'Pesanan ini sudah punya komplain.';
        }

        $days = config('tunika.komplain_hari');
        if ($this->status === 'selesai' && today()->gt($this->delivery_date->copy()->addDays($days))) {
            return "Batas komplain {$days} hari setelah tanggal kirim sudah lewat.";
        }

        return null;
    }

    public function scopeSold(Builder $q): Builder
    {
        return $q->whereIn('status', self::SOLD);
    }

    /** Bukti bayar sudah masuk, menunggu dicek staf. */
    public function scopeAwaitingVerification(Builder $q): Builder
    {
        return $q->where('status', 'menunggu_verifikasi');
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

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Link OpenStreetMap ke titik antar, atau null jika pembeli tidak menandai peta. */
    public function mapUrl(): ?string
    {
        if ($this->dest_lat === null || $this->dest_lng === null) {
            return null;
        }

        return "https://www.openstreetmap.org/?mlat={$this->dest_lat}&mlon={$this->dest_lng}#map=17/{$this->dest_lat}/{$this->dest_lng}";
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
     * Langkah pengiriman setelah pembayaran dibenarkan.
     * Verifikasi, tolak, dan batalkan punya aksi sendiri karena butuh alasan atau mengubah stok.
     */
    public function allowedNextStatuses(): array
    {
        return match ($this->status) {
            'diproses' => ['dikirim'],
            'dikirim' => ['selesai'],
            default => [],
        };
    }

    /** Alasan ditolak atau dibatalkan, untuk ditampilkan ke staf dan pembeli. */
    public function closeReason(): ?string
    {
        return $this->status === 'ditolak' ? $this->payment_reject_note : ($this->status === 'dibatalkan' ? $this->cancel_note : null);
    }

    public static function nextCode(): string
    {
        $last = static::max('id') ?? 0;

        return 'TF-'.str_pad($last + 1, 4, '0', STR_PAD_LEFT);
    }

    /** Daftar tanggal pengiriman tersedia setiap hari, dimulai besok. */
    public static function deliveryDates(int $count = 6): array
    {
        return collect(range(1, $count))
            ->map(fn ($day) => today()->addDays($day)->toDateString())
            ->all();
    }
}
