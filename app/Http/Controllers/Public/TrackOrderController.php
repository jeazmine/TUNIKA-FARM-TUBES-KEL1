<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Request;

/** Pembeli mengecek status pesanan dengan kode + nomor WhatsApp. */
class TrackOrderController extends Controller
{
    public function index(Request $request)
    {
        return view('public.track', ['order' => null, 'code' => $request->query('kode')]);
    }

    public function check(Request $request)
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'whatsapp' => Customer::normalizeWhatsapp($request->input('whatsapp')),
        ]);

        $data = $request->validate([
            'code' => ['required', 'regex:/^TF-\d+$/'],
            'whatsapp' => ['required', 'regex:/^08\d{8,11}$/'],
        ], [
            'code.regex' => 'Format kode: TF- diikuti angka, misalnya TF-0421.',
            'whatsapp.regex' => 'Nomor WhatsApp harus diawali 08 dan berisi 10–13 angka.',
        ]);

        $order = Order::with('items.product', 'customer')
            ->where('code', $data['code'])
            ->whereHas('customer', fn ($q) => $q->where('whatsapp', $data['whatsapp']))
            ->first();

        if (! $order) {
            return back()->withInput()->withErrors(['code' => 'Pesanan tidak ditemukan. Periksa kode dan nomor WhatsApp.']);
        }

        PaymentController::allow($order->code);

        return view('public.track', ['order' => $order, 'code' => $data['code']]);
    }
}
