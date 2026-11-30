<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Logika pesanan dikumpulkan di sini supaya controller pembeli dan
 * controller staf memakai aturan yang sama persis.
 */
class OrderService
{
    /**
     * Ubah input "qty[product_id] => kg" menjadi daftar item.
     * Aturan: jumlah boleh desimal 1 angka, tidak melebihi stok, dan total kg
     * seluruh sayur dalam satu pesanan minimal sesuai jarak area pembeli.
     */
    public function buildItems(array $qty, ?Area $area = null): array
    {
        $errors = [];
        $items = [];
        $products = Product::where('is_active', true)->get()->keyBy('id');

        foreach ($qty as $productId => $value) {
            if ($value === null || $value === '' || (float) $value == 0) {
                continue;
            }
            $product = $products->get((int) $productId);
            if (! $product) {
                continue;
            }
            $kg = (float) str_replace(',', '.', $value);
            $key = "qty.$productId";

            if ($kg <= 0) {
                $errors[$key] = "Jumlah {$product->name} harus lebih dari 0.";
            } elseif (abs($kg * 10 - round($kg * 10)) > 0.0001) {
                $errors[$key] = "Jumlah {$product->name} maksimal 1 angka di belakang koma, misalnya 10,5 kg.";
            } elseif ($kg > $product->stock_kg) {
                $errors[$key] = "Stok {$product->name} hanya ".fmt_kg($product->stock_kg).'.';
            } else {
                $items[] = ['product' => $product, 'qty' => round($kg, 1)];
            }
        }

        if (! $items && ! $errors) {
            $errors['qty'] = 'Pilih minimal satu sayur dengan jumlah lebih dari 0.';
        }

        // Minimal dihitung dari TOTAL kg semua sayur, bukan per jenis.
        if ($items && ! $errors && $area) {
            $total = round(array_sum(array_column($items, 'qty')), 1);
            if ($total < $area->minKg()) {
                $errors['qty'] = "Total pesanan minimal {$area->minKg()} kg untuk {$area->district} ({$area->distanceText()}). Pesananmu baru ".fmt_kg($total).'.';
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $items;
    }

    /** Simpan pesanan baru beserta item dan totalnya. */
    public function create(Customer $customer, array $items, string $deliveryDate, string $source, ?string $notes): Order
    {
        return DB::transaction(function () use ($customer, $items, $deliveryDate, $source, $notes) {
            $order = Order::create([
                'code' => Order::nextCode(),
                'customer_id' => $customer->id,
                'delivery_date' => $deliveryDate,
                'status' => 'baru',
                'payment_status' => 'belum',
                // Pesanan yang dicatat staf langsung tampil di panel; pesanan website tampil setelah ada bukti bayar.
                'payment_submitted_at' => $source === 'whatsapp' ? now() : null,
                'source' => $source,
                'notes' => $notes,
            ]);

            $total = 0;
            foreach ($items as $item) {
                $subtotal = (int) round($item['qty'] * $item['product']->price_per_kg);
                $order->items()->create([
                    'product_id' => $item['product']->id,
                    'qty_kg' => $item['qty'],
                    'price_per_kg' => $item['product']->price_per_kg,
                    'subtotal' => $subtotal,
                ]);
                $total += $subtotal;
            }
            $order->update(['total' => $total]);

            ActivityLog::record(
                "Pesanan {$order->code} dibuat lewat ".($source === 'website' ? 'website' : 'WhatsApp'),
                $source === 'website' ? $customer->name : null
            );

            return $order;
        });
    }

    /**
     * Ubah status pesanan.
     * - dikonfirmasi: cek stok lalu kurangi stok
     * - dibatalkan: kembalikan stok
     */
    public function changeStatus(Order $order, string $next): void
    {
        if (! in_array($next, $order->allowedNextStatuses(), true)) {
            throw ValidationException::withMessages([
                'status' => "Pesanan {$order->code} tidak bisa diubah dari {$order->statusLabel()} ke ".(Order::STATUSES[$next] ?? $next).'.',
            ]);
        }

        DB::transaction(function () use ($order, $next) {
            $order->load('items.product');

            if ($next === 'dikonfirmasi') {
                foreach ($order->items as $item) {
                    $product = Product::lockForUpdate()->find($item->product_id);
                    if ($product->stock_kg < $item->qty_kg) {
                        throw ValidationException::withMessages([
                            'status' => "Stok {$product->name} kurang: tersedia ".fmt_kg($product->stock_kg).', dibutuhkan '.fmt_kg($item->qty_kg).'. Input panen dulu.',
                        ]);
                    }
                    $product->decrement('stock_kg', $item->qty_kg);
                }
            }

            if ($next === 'dibatalkan') {
                foreach ($order->items as $item) {
                    Product::whereKey($item->product_id)->increment('stock_kg', $item->qty_kg);
                }
            }

            $order->update(['status' => $next]);
            ActivityLog::record("Mengubah {$order->code} menjadi ".Order::STATUSES[$next]);
        });
    }

    /** Pembeli mengirim bukti transfer; pesanan mulai tampil di panel staf. */
    public function submitProof(Order $order, UploadedFile $file): void
    {
        $old = $order->payment_proof;
        $path = $file->store('bukti-bayar');

        $order->update([
            'payment_proof' => $path,
            'payment_submitted_at' => now(),
            'payment_reject_note' => null,
        ]);
        if ($old) {
            Storage::delete($old);
        }

        ActivityLog::record("Bukti bayar {$order->code} masuk (".rupiah($order->total).')', $order->customer->name);
    }

    /** Staf memastikan uang sudah masuk. */
    public function verifyPayment(Order $order): void
    {
        if ($order->isPaid() || $order->isClosed() || $order->payment_submitted_at === null) {
            throw ValidationException::withMessages(['status' => "Pembayaran {$order->code} tidak bisa dikonfirmasi."]);
        }

        $order->update(['payment_status' => 'lunas', 'paid_at' => today(), 'payment_reject_note' => null]);
        ActivityLog::record("Membenarkan pembayaran {$order->code} (".rupiah($order->total).')');
    }

    /** Bukti tidak cocok: pesanan kembali ke "belum bayar" dan pembeli diminta mengirim ulang. */
    public function rejectPayment(Order $order, string $reason): void
    {
        if ($order->isPaid() || $order->isClosed()) {
            throw ValidationException::withMessages(['status' => "Bukti bayar {$order->code} tidak bisa ditolak."]);
        }

        if ($order->payment_proof) {
            Storage::delete($order->payment_proof);
        }
        $order->update(['payment_proof' => null, 'payment_submitted_at' => null, 'payment_reject_note' => $reason]);
        ActivityLog::record("Menolak bukti bayar {$order->code}: {$reason}");
    }
}
