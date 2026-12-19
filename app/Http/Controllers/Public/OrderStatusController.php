<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** Halaman status pesanan lewat link unik (token), khusus pemilik pesanan. */
class OrderStatusController extends Controller
{
    public function show(string $token)
    {
        return view('public.status', ['order' => $this->find($token)]);
    }

    /** Bukti ditolak: pembeli boleh mengunggah ulang dari halaman ini. */
    public function resubmit(Request $request, string $token, OrderService $orders)
    {
        $order = $this->find($token);

        if ($order->status !== 'ditolak') {
            return redirect()->route('order.status', $token);
        }

        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'proof.required' => 'Pilih foto atau PDF bukti transfer.',
            'proof.mimes' => 'Bukti harus berupa JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran bukti maksimal 2 MB.',
            'proof.uploaded' => 'Unggahan gagal. Coba lagi dengan file yang lebih kecil.',
        ]);

        try {
            $orders->resubmitProof($order, $request->file('proof'));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('order.status', $token)->with('success', 'Bukti baru terkirim. Staf akan mengeceknya lagi.');
    }

    private function find(string $token): Order
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{32}$/', $token), 404);

        // Hanya pemilik pesanan yang boleh membuka; selain itu 404.
        $customerId = Auth::guard('customer')->id();
        abort_unless($customerId, 404);

        return Order::with('items.product', 'customer.area')
            ->where('track_token', $token)
            ->where('customer_id', $customerId)
            ->firstOrFail();
    }
}
