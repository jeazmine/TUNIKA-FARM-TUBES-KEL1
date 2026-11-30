<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

/** Pembeli membayar lewat transfer dan mengunggah bukti langsung dari website. */
class PaymentController extends Controller
{
    /** Kode pesanan yang boleh dibuka sesi ini: baru memesan, atau lolos cek kode + WhatsApp. */
    public static function allow(string $code): void
    {
        session()->put('payable_orders', array_values(array_unique([...session('payable_orders', []), $code])));
    }

    public function show(string $code)
    {
        $order = $this->orderFor($code);

        return view('public.pay', [
            'order' => $order,
            'payment' => config('payment'),
            'configured' => filled(config('payment.account_number')) || filled(config('payment.qris_image')),
        ]);
    }

    public function store(Request $request, string $code, OrderService $orders)
    {
        $order = $this->orderFor($code);

        if (! $order->canBePaidOnline()) {
            return redirect()->route('pay.show', $code);
        }

        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'proof.required' => 'Pilih foto atau PDF bukti transfer.',
            'proof.mimes' => 'Bukti harus berupa JPG, PNG, WEBP, atau PDF.',
            'proof.max' => 'Ukuran bukti maksimal 4 MB.',
            'proof.uploaded' => 'Unggahan gagal. Coba lagi dengan file yang lebih kecil.',
        ]);

        $orders->submitProof($order, $request->file('proof'));

        return redirect()->route('pay.show', $code)->with('success', 'Bukti bayar terkirim. Staf akan mengecek dan mengonfirmasi pesananmu.');
    }

    private function orderFor(string $code): Order
    {
        abort_unless(in_array($code, session('payable_orders', []), true), 404);

        return Order::with('items.product', 'customer')->where('code', $code)->firstOrFail();
    }
}
