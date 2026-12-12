<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    // Menampilkan katalog produk.
    public function index()
    {
        return view('public.catalog', [
            'products' => Product::where('is_active', true)
                ->orderBy('name')
                ->get(),

            'deliveryDates' => Order::deliveryDates(),
        ]);
    }

    // Memvalidasi pesanan dan menyimpannya sementara ke session.
    public function store(
        Request $request,
        OrderService $orders,
        ShippingService $shipping
    ) {
        $customer = Auth::guard('customer')->user();

        if (!$customer) {
            return redirect()->route('customer.login');
        }

        $validator = Validator::make($request->all(), [
            'landmark' => ['required', 'string', 'min:3', 'max:150'],
            'delivery_date' => [
                'required',
                Rule::in(Order::deliveryDates()),
            ],
            'notes' => ['nullable', 'string', 'max:200'],
            'qty' => ['array'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'landmark.required' => 'Isi patokan lokasi pengiriman.',
            'landmark.min' => 'Patokan lokasi terlalu singkat.',
            'delivery_date.in' => 'Pilih salah satu hari kirim (Senin, Rabu, atau Jumat).',
            'lat.required' => 'Tandai titik lokasi pengiriman pada peta terlebih dahulu.',
            'lng.required' => 'Tandai titik lokasi pengiriman pada peta terlebih dahulu.',
        ]);

        // Periksa jumlah produk.
        $items = [];
        $itemErrors = [];

        try {
            $items = $orders->buildItems(
                $request->input('qty', [])
            );
        } catch (ValidationException $e) {
            $itemErrors = $e->errors();
        }

        $validator->after(function ($v) use ($itemErrors) {
            foreach ($itemErrors as $key => $messages) {
                $v->errors()->add($key, $messages[0]);
            }
        });

        $data = $validator->validate();

        // Hitung ulang ongkir di server berdasarkan koordinat.
        $quote = $shipping->quoteForPoint(
            (float) $data['lat'],
            (float) $data['lng']
        );

        if ($quote['error']) {
            throw ValidationException::withMessages([
                'lat' => $quote['error'],
            ]);
        }

        // Simpan pesanan sementara sampai pelanggan mengunggah bukti bayar.
        session()->put('pending_order', [
            'customer_id' => $customer->id,
            'name' => $customer->name,
            'whatsapp' => $customer->whatsapp,

            'landmark' => $data['landmark'],
            'delivery_date' => $data['delivery_date'],
            'notes' => $data['notes'] ?? null,

            'shipping' => $quote,

            'qty' => collect($items)
                ->mapWithKeys(fn ($i) => [
                    $i['product']->id => $i['qty'],
                ])
                ->all(),
        ]);

        return redirect()->route('pay.create');
    }
}
