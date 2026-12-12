<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    /** Struk hanya boleh dibuka oleh sesi yang membuat pesanan. */
    public static function allow(string $code): void
    {
        session()->put(
            'receipt_orders',
            array_values(array_unique([
                ...session('receipt_orders', []),
                $code,
            ]))
        );
    }

    /** Menampilkan ringkasan pesanan dan pembayaran. */
    public function create()
    {
        $pending = session('pending_order');

        if (
            !isset($pending['shipping']) ||
            !isset($pending['lat']) ||
            !isset($pending['lng'])
        ) {
            return redirect()->route('catalog')
                ->withErrors([
                    'lokasi' => 'Data lokasi pengiriman tidak ditemukan. Silakan buat pesanan kembali.',
                ]);
        }

        $lines = [];
        $subtotal = 0;

        foreach (
            Product::whereIn('id', array_keys($pending['qty']))->get()
            as $product
        ) {
            $qty = $pending['qty'][$product->id];
            $lineSubtotal = (int) round(
                $qty * $product->price_per_kg
            );

            $lines[] = [
                'product' => $product,
                'qty' => $qty,
                'subtotal' => $lineSubtotal,
            ];

            $subtotal += $lineSubtotal;
        }

        return view('public.pay', [
            'pending' => $pending,
            'area' => null,
            'lines' => $lines,
            'subtotal' => $subtotal,
            'shipping' => $pending['shipping'],
            'total' => $subtotal + $pending['shipping']['fee'],
            'payment' => config('payment'),
            'configured' => filled(config('payment.account_number'))
                || filled(config('payment.qris_image')),
        ]);
    }

    /** Menyimpan pesanan setelah bukti pembayaran diunggah. */
    public function store(Request $request, OrderService $orders)
    {
        $pending = session('pending_order');

        if (
            !isset($pending['shipping']) ||
            !isset($pending['lat']) ||
            !isset($pending['lng'])
        ) {
            return redirect()->route('catalog')
                ->withErrors([
                    'lokasi' => 'Lokasi pengiriman tidak ditemukan. Silakan buat pesanan kembali.',
                ]);
        }

        $request->validate([
            'proof' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:2048',
            ],
        ], [
            'proof.required' => 'Pilih foto atau PDF bukti transfer.',
            'proof.mimes' => 'Bukti harus berupa JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran bukti maksimal 2 MB.',
            'proof.uploaded' => 'Unggahan gagal. Coba lagi dengan file yang lebih kecil.',
        ]);

        try {
            // Periksa kembali stok sebelum menyimpan pesanan.
            $items = $orders->buildItems($pending['qty']);

            $order = DB::transaction(function () use (
                $orders,
                $pending,
                $items,
                $request
            ) {
                $customer = Customer::firstOrNew([
                    'whatsapp' => $pending['whatsapp'],
                ]);

                $customer->fill([
                    'name' => $pending['name'],
                    'address' => $pending['landmark']
                        . ' (Koordinat: '
                        . $pending['lat'] . ', '
                        . $pending['lng'] . ')',
                ])->save();

                // Koordinat, jarak, dan ongkir diteruskan ke OrderService.
                return $orders->place(
                    $customer,
                    $items,
                    $pending['delivery_date'],
                    'website',
                    $pending['notes'] ?? null,
                    $request->file('proof'),
                    $pending['shipping']
                );
            });

        } catch (ValidationException $e) {
            return redirect()->route('catalog')
                ->withErrors($e->errors());
        }

        session()->forget('pending_order');

        self::allow($order->code);

        return redirect()
            ->route('pay.show', $order->code)
            ->with(
                'success',
                'Bukti bayar terkirim. Pesananmu masuk antrean verifikasi staf.'
            );
    }

    /** Menampilkan status pesanan yang baru dibuat. */
    public function show(string $code)
    {
        abort_unless(
            in_array($code, session('receipt_orders', []), true),
            404
        );

        return view('public.ordered', [
            'order' => Order::with('items.product', 'customer')
                ->where('code', $code)
                ->firstOrFail(),
        ]);
    }
}
