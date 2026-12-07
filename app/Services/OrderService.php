<?php

namespace App\Services;

use App\Models\ActivityLog;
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
    /** Jumlah paling sedikit untuk satu jenis sayur (kg). */
    public const MIN_KG = 1;

    /**
     * Ubah input "qty[product_id] => kg" menjadi daftar item.
     * Aturan: tiap sayur minimal 1 kg, boleh desimal 1 angka, dan tidak melebihi stok.
     */
    public function buildItems(array $qty): array
    {
        $errors = [];
        $items = [];
        $products = Product::where('is_active', true)->get()->keyBy('id');

        foreach ($qty as $productId => $value) {
            $value = str_replace(',', '.', (string) $value);
            if ($value === '' || (float) $value == 0) {
                continue;
            }
            $product = $products->get((int) $productId);
            if (! $product) {
                continue;
            }
            $kg = (float) $value;
            $key = "qty.$productId";

            if ($kg < self::MIN_KG) {
                $errors[$key] = "Jumlah {$product->name} minimal ".self::MIN_KG.' kg.';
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

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $items;
    }

    /**
     * Simpan pesanan SETELAH bukti transfer ada. Stok dicek ulang dan langsung ditahan (dikurangi).
     * $shipping adalah hasil ShippingService::quote() yang dihitung server.
     * $verified = true untuk pesanan WhatsApp yang dicatat staf: pembayaran sudah diterima, langsung diproses.
     */
    public function place(Customer $customer, array $items, string $deliveryDate, string $source, ?string $notes, UploadedFile $proof, array $shipping, bool $verified = false): Order
    {
        $path = $proof->store('bukti-bayar');

        try {
            return DB::transaction(function () use ($customer, $items, $deliveryDate, $source, $notes, $path, $verified, $shipping) {
                // Kunci baris produk, cek stok sekali lagi, lalu kurangi.
                $errors = [];
                foreach ($items as $item) {
                    $product = Product::lockForUpdate()->find($item['product']->id);
                    if (! $product || $product->stock_kg < $item['qty']) {
                        $errors['qty'] = 'Stok '.$item['product']->name.' tinggal '.fmt_kg($product?->stock_kg ?? 0).'. Ubah jumlah pesananmu.';
                    }
                }
                if ($errors) {
                    throw ValidationException::withMessages($errors);
                }

                $order = Order::create([
                    'code' => Order::nextCode(),
                    'customer_id' => $customer->id,
                    'delivery_date' => $deliveryDate,
                    'status' => $verified ? 'diproses' : 'menunggu_verifikasi',
                    'payment_status' => $verified ? 'lunas' : 'belum',
                    'payment_proof' => $path,
                    'payment_submitted_at' => now(),
                    'paid_at' => $verified ? today() : null,
                    'source' => $source,
                    'notes' => $notes,
                    'shipping_fee' => $shipping['fee'],
                    'shipping_distance_km' => $shipping['km'],
                    'distance_source' => $shipping['source'],
                    'dest_lat' => $shipping['lat'],
                    'dest_lng' => $shipping['lng'],
                ]);

                $goods = 0;
                foreach ($items as $item) {
                    $subtotal = (int) round($item['qty'] * $item['product']->price_per_kg);
                    $order->items()->create([
                        'product_id' => $item['product']->id,
                        'qty_kg' => $item['qty'],
                        'price_per_kg' => $item['product']->price_per_kg,
                        'subtotal' => $subtotal,
                    ]);
                    Product::whereKey($item['product']->id)->decrement('stock_kg', $item['qty']);
                    $goods += $subtotal;
                }
                $total = $goods + $shipping['fee'];
                $order->update(['subtotal' => $goods, 'total' => $total]);

                ActivityLog::record(
                    $verified
                        ? "Pesanan {$order->code} dicatat dari WhatsApp, bukti bayar diterima (".rupiah($total).')'
                        : "Pesanan {$order->code} masuk dengan bukti bayar (".rupiah($total).')',
                    $source === 'website' ? $customer->name : null
                );

                return $order;
            });
        } catch (\Throwable $e) {
            Storage::delete($path);
            throw $e;
        }
    }

    /** Bukti ditolak, pembeli mengunggah ulang: stok ditahan lagi dan pesanan kembali menunggu verifikasi. */
    public function resubmitProof(Order $order, UploadedFile $proof): void
    {
        $this->requireStatus($order, 'ditolak', 'diunggah ulang');
        $order->load('items.product');
        $path = $proof->store('bukti-bayar');

        try {
            DB::transaction(function () use ($order, $path) {
                foreach ($order->items as $item) {
                    $product = Product::lockForUpdate()->find($item->product_id);
                    if (! $product || $product->stock_kg < $item->qty_kg) {
                        throw ValidationException::withMessages(['proof' => 'Stok '.$item->product->name.' sudah tidak cukup. Silakan buat pesanan baru.']);
                    }
                }
                foreach ($order->items as $item) {
                    Product::whereKey($item->product_id)->decrement('stock_kg', $item->qty_kg);
                }
                $old = $order->payment_proof;
                $order->update([
                    'status' => 'menunggu_verifikasi', 'payment_proof' => $path,
                    'payment_submitted_at' => now(), 'payment_reject_note' => null,
                ]);
                if ($old) {
                    Storage::delete($old);
                }
                ActivityLog::record("Bukti bayar {$order->code} diunggah ulang", $order->customer->name);
            });
        } catch (\Throwable $e) {
            Storage::delete($path);
            throw $e;
        }
    }

    /** Pengiriman: diproses -> dikirim -> selesai. */
    public function changeStatus(Order $order, string $next): void
    {
        if (! in_array($next, $order->allowedNextStatuses(), true)) {
            throw ValidationException::withMessages([
                'status' => "Pesanan {$order->code} tidak bisa diubah dari {$order->statusLabel()} ke ".(Order::STATUSES[$next] ?? $next).'.',
            ]);
        }

        $order->update(['status' => $next]);
        ActivityLog::record("Mengubah {$order->code} menjadi ".Order::STATUSES[$next]);
    }

    /** Pembayaran benar: pesanan diproses dan tercatat sebagai pemasukan hari ini. */
    public function verifyPayment(Order $order): void
    {
        $this->requireStatus($order, 'menunggu_verifikasi', 'diverifikasi');

        $order->update([
            'status' => 'diproses', 'payment_status' => 'lunas', 'paid_at' => today(), 'payment_reject_note' => null,
        ]);
        ActivityLog::record("Pembayaran {$order->code} dibenarkan (".rupiah($order->total).')');
    }

    /** Bukti ditolak: stok yang ditahan dikembalikan dan alasan ditampilkan ke pembeli. */
    public function rejectPayment(Order $order, string $reason): void
    {
        $this->requireStatus($order, 'menunggu_verifikasi', 'ditolak');

        $this->close($order, 'ditolak', ['payment_reject_note' => $reason]);
        ActivityLog::record("Menolak bukti bayar {$order->code}: {$reason}");
    }

    /** Pesanan yang sudah diproses dibatalkan: stok dikembalikan, alasan wajib. */
    public function cancel(Order $order, string $reason): void
    {
        $this->requireStatus($order, 'diproses', 'dibatalkan');

        $this->close($order, 'dibatalkan', ['cancel_note' => $reason]);
        ActivityLog::record("Membatalkan {$order->code}: {$reason}");
    }

    private function requireStatus(Order $order, string $status, string $action): void
    {
        if ($order->status !== $status) {
            throw ValidationException::withMessages([
                'status' => "Pesanan {$order->code} berstatus {$order->statusLabel()}, jadi tidak bisa {$action}.",
            ]);
        }
    }

    private function close(Order $order, string $status, array $extra): void
    {
        DB::transaction(function () use ($order, $status, $extra) {
            foreach ($order->items as $item) {
                Product::whereKey($item->product_id)->increment('stock_kg', $item->qty_kg);
            }
            $order->update(['status' => $status] + $extra);
        });
    }
}
