<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\MidtransTransaction;
use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MidtransController extends Controller
{
    public function token(MidtransService $midtrans)
    {
        $pending = session('pending_order');
        $customer = Auth::guard('customer')->user();

        if (! isset($pending['shipping'], $pending['qty'])) {
            return response()->json(['message' => 'Data pesanan hilang, silakan pesan ulang.'], 422);
        }

        $trx = $midtrans->transaction($pending, $customer);

        return response()->json([
            'token' => $trx->snap_token,
            'finish' => route('midtrans.finish', $trx->midtrans_order_id),
            'paid' => $trx->status !== 'pending',
        ]);
    }

    public function finish(string $orderId, MidtransService $midtrans)
    {
        $trx = MidtransTransaction::where('midtrans_order_id', $orderId)
            ->where('customer_id', Auth::guard('customer')->id())
            ->firstOrFail();

        $midtrans->sync($trx);

        if ($trx->status === 'paid') {
            $code = Order::findOrFail($trx->order_id)->code;
            session()->forget('pending_order');
            PaymentController::allow($code);

            return redirect()->route('pay.show', $code)->with('success', 'Pembayaran berhasil. Pesananmu sedang diproses.');
        }

        $message = match ($trx->status) {
            'perlu_refund' => "Pembayaran diterima, tetapi stok habis. Hubungi Tunika Farm untuk refund (ref: {$orderId}).",
            'failed' => 'Pembayaran gagal atau kedaluwarsa. Silakan coba lagi.',
            default => 'Pembayaran belum selesai. Selesaikan pembayaran, lalu klik "Bayar online" lagi untuk cek status.',
        };

        return redirect()->route('pay.create')->with('success', $message);
    }

    /** Webhook dari server Midtrans. */
    public function notification(Request $request, MidtransService $midtrans)
    {
        $signature = hash('sha512', $request->input('order_id').$request->input('status_code')
            .$request->input('gross_amount').config('midtrans.server_key'));

        abort_unless(hash_equals($signature, (string) $request->input('signature_key')), 403);

        $trx = MidtransTransaction::where('midtrans_order_id', $request->input('order_id'))->first();
        if ($trx) {
            $midtrans->sync($trx);
        }

        return response()->json(['message' => 'OK']);
    }
}
