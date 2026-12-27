<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
        public const TYPES = [
        'rusak' => 'Sayur rusak atau layu',
        'salah' => 'Sayur yang dikirim salah',
        'kurang' => 'Jumlah kurang',
        'belum_sampai' => 'Pesanan belum sampai',
        'salah_alamat' => 'Dikirim ke alamat yang salah',
        'lainnya' => 'Lainnya',
    ];

    /** Jenis yang wajib disertai foto. */
    public const NEEDS_PHOTO = ['rusak', 'salah', 'kurang'];

    public const SOLUTIONS = ['kirim_ulang' => 'Kirim ulang (ganti barang)', 'refund' => 'Retur dan uang kembali'];

    public const STATUSES = ['diajukan' => 'Menunggu ditinjau', 'diproses' => 'Sedang diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];

    public const OPEN = ['diajukan', 'diproses'];

    protected $fillable = [
        'order_id', 'order_item_id', 'qty_kg', 'type', 'description', 'photo', 'requested', 'refund_account',
        'status', 'resolution', 'refund_amount', 'replacement_date', 'staff_note', 'handled_by', 'resolved_at',
    ];

    protected function casts(): array
    {
        return ['qty_kg' => 'float', 'refund_amount' => 'integer', 'replacement_date' => 'date', 'resolved_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function badge(): string
    {
        return ['diajukan' => 'text-bg-warning', 'diproses' => 'text-bg-info', 'selesai' => 'text-bg-success'][$this->status] ?? 'text-bg-danger';
    }

    /** Sayur yang dikomplain, untuk ditampilkan. */
    public function itemText(): string
    {
        return $this->item ? $this->item->product->name.' '.fmt_kg($this->qty_kg) : 'Seluruh pesanan';
    }

    /** Nilai rupiah barang yang dikomplain; ini batas atas uang kembali. */
    public function maxRefund(): int
    {
        return $this->item ? (int) round($this->qty_kg * $this->item->price_per_kg) : (int) $this->order->total;
    }
}
