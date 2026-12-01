<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pembeli membayar dulu: pesanan baru disimpan di database setelah bukti transfer diunggah.
 * Sebelum itu data pesanan hanya ada di sesi pembeli.
 */
class PaymentController extends Controller
{
    /** Kode pesanan yang boleh dibuka sesi ini: baru memesan, atau lolos cek kode + WhatsApp. */
    public static function allow(string $code): void
    {
        session()->put('payable_orders', array_values(array_unique([...session('payable_orders', []), $code])));
    }

    /** Ringkasan pesanan + rekening + unggah bukti. */
    public function create(OrderService $orders)
    {
        $pending = session('pending_order');
        if (! $pending) {
            return redirect()->route('catalog')->with('success', 'Isi pesanan dulu, lalu lanjut ke pembayaran.');
        }

        $area = Area::find($pending['area_id']);
        $lines = [];
        $total = 0;
        foreach (\App\Models\Product::whereIn('id', array_keys($pending['qty']))->get() as $product) {
            $qty = $pending['qty'][$product->id];
            $subtotal = (int) round($qty * $product->price_per_kg);
            $lines[] = compact('product', 'qty', 'subtotal');
            $total += $subtotal;
        }

        return view('public.pay', [
            'pending' => $pending,
            'area' => $area,
            'lines' => $lines,
            'total' => $total,
            'payment' => config('payment'),
            'configured' => filled(config('payment.account_number')) || filled(config('payment.qris_image')),
        ]);
    }

    /** Bukti diunggah: cek ulang stok dan minimal, lalu simpan pesanan dan tahan stok. */
    public function store(Request $request, OrderService $orders)
    {
        $pending = session('pending_order');
        if (! $pending) {
            return redirect()->route('catalog');
        }

        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'proof.required' => 'Pilih foto atau PDF bukti transfer.',
            'proof.mimes' => 'Bukti harus berupa JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran bukti maksimal 2 MB.',
            'proof.uploaded' => 'Unggahan gagal. Coba lagi dengan file yang lebih kecil.',
        ]);

        $area = Area::find($pending['area_id']);
        if (! $area) {
            session()->forget('pending_order');

            return redirect()->route('catalog')->withErrors(['area_id' => 'Area pengiriman berubah. Isi pesanan lagi.']);
        }

        try {
            // Stok dan minimal dicek ulang karena bisa berubah sejak form diisi.
            $items = $orders->buildItems($pending['qty'], $area);

            $order = DB::transaction(function () use ($orders, $pending, $area, $items, $request) {
                $customer = Customer::firstOrNew(['whatsapp' => $pending['whatsapp']]);
                if (! $customer->exists) {
                    $customer->type = 'Lainnya';
                }
                $customer->fill([
                    'name' => $pending['name'],
                    'address' => "{$pending['landmark']}, {$area->district}, {$area->city}",
                    'area_id' => $area->id,
                ])->save();

                return $orders->place($customer, $items, $pending['delivery_date'], 'website', $pending['notes'], $request->file('proof'));
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        session()->forget('pending_order');
        self::allow($order->code);

        return redirect()->route('pay.show', $order->code)->with('success', 'Bukti bayar terkirim. Pesananmu masuk antrean verifikasi staf.');
    }

    /** Pesanan yang sudah masuk: kode dan status verifikasi. */
    public function show(string $code)
    {
        abort_unless(in_array($code, session('payable_orders', []), true), 404);

        return view('public.ordered', [
            'order' => Order::with('items.product', 'customer')->where('code', $code)->firstOrFail(),
        ]);
    }
}
