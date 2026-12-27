<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Alur komplain: diajukan -> diproses -> selesai, atau diajukan -> ditolak. */
class ComplaintService
{
    public function file(Order $order, array $data, ?UploadedFile $photo): Complaint
    {
        return DB::transaction(function () use ($order, $data, $photo) {
            // Kunci pesanan supaya klik ganda tidak membuat dua komplain.
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($reason = $order->complaintBlockReason()) {
                throw ValidationException::withMessages(['status' => $reason]);
            }

            $complaint = $order->complaints()->create($data + ['photo' => $photo?->store('bukti-komplain')]);
            ActivityLog::record("Komplain baru untuk {$order->code}: ".Complaint::TYPES[$data['type']], $order->customer->name);

            return $complaint;
        });
    }

    /** Staf menerima komplain dan menentukan penyelesaiannya. */
    public function process(Complaint $complaint, array $data): void
    {
        DB::transaction(function () use ($complaint, $data) {
            $complaint = $this->lock($complaint, 'diajukan');

            if ($data['resolution'] === 'refund') {
                if ($data['refund_amount'] > $complaint->maxRefund()) {
                    throw ValidationException::withMessages(['refund_amount' => 'Uang kembali paling banyak '.rupiah($complaint->maxRefund()).'.']);
                }
                $data['replacement_date'] = null;
            } else {
                $this->takeStock($complaint);
                $data['refund_amount'] = null;
            }

            $complaint->update($data + ['status' => 'diproses', 'handled_by' => auth()->id()]);
            ActivityLog::record("Memproses komplain {$complaint->order->code}");
        });
    }

    /** Barang pengganti sudah sampai, atau uang sudah ditransfer. */
    public function finish(Complaint $complaint): void
    {
        DB::transaction(function () use ($complaint) {
            $complaint = $this->lock($complaint, 'diproses');
            $complaint->update(['status' => 'selesai', 'resolved_at' => now()]);

            // Uang kembali dicatat sebagai pengeluaran supaya laporan laba tetap benar.
            if ($complaint->resolution === 'refund') {
                Expense::create([
                    'spent_at' => today(),
                    'category' => 'Refund komplain',
                    'description' => "Uang kembali {$complaint->order->code}",
                    'amount' => $complaint->refund_amount,
                    'user_id' => auth()->id(),
                ]);
            }
            ActivityLog::record("Menyelesaikan komplain {$complaint->order->code}");
        });
    }

    public function reject(Complaint $complaint, string $reason): void
    {
        DB::transaction(function () use ($complaint, $reason) {
            $complaint = $this->lock($complaint, 'diajukan');
            $complaint->update(['status' => 'ditolak', 'staff_note' => $reason, 'handled_by' => auth()->id(), 'resolved_at' => now()]);
            ActivityLog::record("Menolak komplain {$complaint->order->code}: {$reason}");
        });
    }

    private function lock(Complaint $complaint, string $status): Complaint
    {
        $fresh = Complaint::lockForUpdate()->with('order.items.product', 'item.product')->findOrFail($complaint->id);
        if ($fresh->status !== $status) {
            throw ValidationException::withMessages(['status' => "Komplain ini berstatus {$fresh->statusLabel()}. Muat ulang halaman."]);
        }

        return $fresh;
    }

    /** Barang pengganti diambil dari stok. */
    private function takeStock(Complaint $complaint): void
    {
        $needed = $complaint->item
            ? [$complaint->item->product_id => $complaint->qty_kg]
            : $complaint->order->items->pluck('qty_kg', 'product_id')->all();

        foreach ($needed as $productId => $kg) {
            $product = Product::lockForUpdate()->findOrFail($productId);
            if ($product->stock_kg < $kg) {
                throw ValidationException::withMessages(['status' => "Stok {$product->name} tidak cukup untuk kirim ulang. Pilih uang kembali atau tunggu panen."]);
            }
            $product->decrement('stock_kg', $kg);
        }
    }
}
