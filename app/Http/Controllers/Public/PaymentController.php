<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    /**
     * Struk hanya boleh dibuka oleh sesi yang membuat pesanan.
     */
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

    /**
     * Menampilkan ringkasan pesanan dan pembayaran.
     */
    public function create(OrderService $orders)
    {
        $customer = Auth::guard('customer')->user();
        $pending = session('pending_order');

        if (
            ! $customer ||
            ! isset($pending['shipping']) ||
            (int) ($pending['customer_id'] ?? 0) !== (int) $customer->id
        ) {
            session()->forget('pending_order');

            return redirect()
                ->route('catalog')
                ->with('success', 'Silakan isi pesanan kembali.');
        }

        $area = Area::find($pending['area_id']);

        if (! $area) {
            session()->forget('pending_order');

            return redirect()
                ->route('catalog')
                ->withErrors([
                    'area_id' => 'Area pengiriman tidak ditemukan.',
                ]);
        }

        $lines = [];
        $total = 0;

        foreach (
            Product::whereIn('id', array_keys($pending['qty']))->get()
            as $product
        ) {
            $qty = $pending['qty'][$product->id];
            $subtotal = (int) round(
                $qty * $product->price_per_kg
            );

            $lines[] = compact(
                'product',
                'qty',
                'subtotal'
            );

            $total += $subtotal;
        }

        return view('public.pay', [
            'pending' => $pending,
            'customer' => $customer,
            'area' => $area,
            'lines' => $lines,
            'subtotal' => $total,
            'shipping' => $pending['shipping'],
            'total' => $total + $pending['shipping']['fee'],
            'payment' => config('payment'),
            'configured' => filled(config('payment.account_number'))
                || filled(config('payment.qris_image')),
        ]);
    }

    /**
     * Mengunggah bukti pembayaran dan menyimpan pesanan.
     */
    public function store(Request $request, OrderService $orders)
    {
        $customer = Auth::guard('customer')->user();
        $pending = session('pending_order');

        // Pastikan pesanan sementara milik pelanggan yang sedang login.
        if (
            ! $customer ||
            ! isset($pending['shipping']) ||
            (int) ($pending['customer_id'] ?? 0) !== (int) $customer->id
        ) {
            session()->forget('pending_order');

            return redirect()
                ->route('catalog')
                ->withErrors([
                    'order' => 'Sesi pesanan tidak valid. Silakan pesan kembali.',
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

        $area = Area::find($pending['area_id']);

        if (! $area) {
            session()->forget('pending_order');

            return redirect()
                ->route('catalog')
                ->withErrors([
                    'area_id' => 'Area pengiriman berubah. Isi pesanan lagi.',
                ]);
        }

        try {
            // Cek ulang stok sebelum pesanan disimpan.
            $items = $orders->buildItems($pending['qty']);

            $order = DB::transaction(function () use (
                $orders,
                $pending,
                $area,
                $items,
                $request,
                $customer
            ) {
                // Gunakan akun pelanggan yang sedang login.
                // Tidak membuat pelanggan baru berdasarkan nomor WhatsApp.
                $customer = Customer::whereKey($customer->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Perbarui alamat pengiriman pelanggan.
                $customer->fill([
                    'address' => "{$pending['landmark']}, {$area->district}, {$area->city}",
                    'area_id' => $area->id,
                ])->save();

                // Simpan pesanan dengan customer_id akun yang login.
                return $orders->place(
                    $customer,
                    $items,
                    $pending['delivery_date'],
                    'website',
                    $pending['notes'],
                    $request->file('proof'),
                    $pending['shipping']
                );
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        // Hapus pesanan sementara setelah berhasil disimpan.
        session()->forget('pending_order');

        // Izinkan sesi ini melihat struk pesanannya.
        self::allow($order->code);

        return redirect()
            ->route('pay.show', $order->code)
            ->with(
                'success',
                'Bukti bayar terkirim. Pesananmu masuk antrean verifikasi staf.'
            );
    }

    /**
     * Menampilkan struk dan status pesanan.
     */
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
