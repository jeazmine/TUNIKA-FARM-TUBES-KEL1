<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /** Daftar pesanan dengan pencarian, filter, dan urutan. */
    public function index(Request $request)
    {
        $status = $request->query('status', 'aktif');
        $sort = $request->query('urut', 'kirim');
        $q = trim((string) $request->query('q'));

        $orders = Order::with('customer', 'items.product')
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

        return view('orders.index', compact('orders', 'status', 'sort', 'q'));
    }

    /** Form untuk staf mencatat pesanan WhatsApp. */
    public function create(ShippingService $shipping)
    {
        $customers = Customer::orderBy('name')->get();

        $quotes = $customers
            ->filter(fn ($c) => $c->latitude !== null && $c->longitude !== null)
            ->mapWithKeys(fn ($c) => [
                $c->id => $shipping->quoteForPoint(
                    (float) $c->latitude,
                    (float) $c->longitude
                ),
            ]);

        return view('orders.create', [
            'customers' => $customers,
            'quotes' => $quotes,
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'deliveryDates' => Order::deliveryDates(),
        ]);
    }

    public function store(Request $request, OrderService $orders, ShippingService $shipping)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => ['required', 'exists:customers,id'],
            'delivery_date' => ['required', Rule::in(Order::deliveryDates())],
            'notes' => ['nullable', 'string', 'max:200'],
            'qty' => ['array'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'delivery_date.in' => 'Pilih salah satu hari kirim (Senin, Rabu, atau Jumat).',
            'proof.required' => 'Unggah bukti transfer dari pelanggan.',
            'proof.mimes' => 'Bukti harus berupa JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran bukti maksimal 2 MB.',
        ]);

        $customer = Customer::find($request->input('customer_id'));

        if ($customer && (
            $customer->latitude === null ||
            $customer->longitude === null
        )) {
            throw ValidationException::withMessages([
                'customer_id' => "Lokasi {$customer->name} belum ditandai. Lengkapi lokasi melalui menu Pelanggan terlebih dahulu.",
            ]);
        }

        $items = [];
        $itemErrors = [];

        try {
            $items = $orders->buildItems($request->input('qty', []));
        } catch (ValidationException $e) {
            $itemErrors = $e->errors();
        }

        $validator->after(function ($v) use ($itemErrors) {
            foreach ($itemErrors as $key => $messages) {
                $v->errors()->add($key, $messages[0]);
            }
        });

        $data = $validator->validate();

        // Hitung ongkir berdasarkan koordinat pelanggan.
        $quote = $shipping->quoteForPoint(
            (float) $customer->latitude,
            (float) $customer->longitude
        );

        if ($quote['error']) {
            throw ValidationException::withMessages([
                'customer_id' => $quote['error'],
            ]);
        }

        $order = $orders->place(
            $customer,
            $items,
            $data['delivery_date'],
            'whatsapp',
            $data['notes'] ?? null,
            $request->file('proof'),
            $quote,
            verified: true
        );

        return redirect()->route('orders.show', $order)
            ->with('success', "Pesanan {$order->code} tersimpan dan langsung diproses (lunas).");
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
