<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /** Daftar pesanan dengan pencarian, filter, dan urutan. */
    public function index(Request $request)
    {
        $status = $request->query('status', 'aktif');
        $sort = $request->query('urut', 'kirim');
        $q = trim((string) $request->query('q'));
        $deliveryDate = $request->query('tanggal');

        $request->validate([
            'tanggal' => ['nullable', 'date'],
        ]);

        $orders = Order::with('customer', 'items.product')
            ->when($deliveryDate, fn ($x) => $x->whereDate('delivery_date', $deliveryDate))
            ->when($status === 'aktif', fn ($x) => $x->whereIn('status', Order::OPEN))
            ->when(array_key_exists($status, Order::STATUSES), fn ($x) => $x->where('status', $status))
            ->when($q !== '', fn ($x) => $x->where(function ($w) use ($q) {
                $w->where('code', 'like', "%$q%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$q%"));
            }))
            ->when($sort === 'kirim', fn ($x) => $x->orderBy('delivery_date')->orderBy('id'))
            ->when($sort === 'kirim_desc', fn ($x) => $x->orderByDesc('delivery_date')->orderByDesc('id'))
            ->when($sort === 'terbaru', fn ($x) => $x->latest())
            ->when($sort === 'total', fn ($x) => $x->orderByDesc('total'))
            ->paginate(15)->withQueryString();

        return view('orders.index', compact('orders', 'status', 'sort', 'q', 'deliveryDate'));
    }

    public function show(Order $order)
    {
        $order->load('customer', 'items.product');

        return view('orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order, OrderService $orders)
    {
        $request->validate([
            'status' => ['required', Rule::in(['dikirim', 'selesai'])],
        ]);

        $orders->changeStatus($order, $request->status);

        return back()->with(
            'success',
            "{$order->code} sekarang berstatus {$order->fresh()->statusLabel()}."
        );
    }

    public function verifyPayment(Order $order, OrderService $orders)
    {
        $orders->verifyPayment($order);

        return redirect()->route('orders.show', $order)
            ->with('success', 'Pembayaran dikonfirmasi. Kabari pelanggan?')
            ->with('kabari', true);
    }

    public function rejectPayment(Request $request, Order $order, OrderService $orders)
    {
        $data = $request->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:200']],
            [
                'reason.required' => 'Tulis alasan penolakan supaya pembeli tahu apa yang salah.',
                'reason.min' => 'Alasan terlalu singkat.',
            ]
        );

        $orders->rejectPayment($order, $data['reason']);

        return redirect()->route('orders.index')
            ->with('success', "Bukti bayar {$order->code} ditolak dan stok dikembalikan.");
    }

    public function cancel(Request $request, Order $order, OrderService $orders)
    {
        $data = $request->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:200']],
            [
                'reason.required' => 'Tulis alasan pembatalan.',
                'reason.min' => 'Alasan terlalu singkat.',
            ]
        );

        $orders->cancel($order, $data['reason']);

        return redirect()->route('orders.index')
            ->with('success', "{$order->code} dibatalkan dan stok dikembalikan.");
    }

    /** Bukti disimpan di storage privat. */
    public function proof(Order $order)
    {
        abort_unless(
            $order->payment_proof && Storage::exists($order->payment_proof),
            404
        );

        return Storage::response($order->payment_proof);
    }
}
