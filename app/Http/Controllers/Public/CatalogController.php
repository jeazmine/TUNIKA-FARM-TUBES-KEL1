<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Area;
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
    // Katalog tetap bisa dilihat tanpa login.
    public function index()
    {
        return view('public.catalog', [
            'products' => Product::where('is_active', true)
                ->orderBy('name')
                ->get(),

            'deliveryDates' => Order::deliveryDates(),

            'areas' => Area::orderBy('city')
                ->orderBy('district')
                ->get(),
        ]);
    }

    // Menyimpan pesanan sementara ke session.
    public function store(
        Request $request,
        OrderService $orders,
        ShippingService $shipping
    ) {
        $customer = Auth::guard('customer')->user();

        // Pastikan pelanggan sudah login.
        if (! $customer) {
            return redirect()->route('customer.login');
        }

        $validator = Validator::make($request->all(), [
            'area_id' => ['required', 'exists:areas,id'],
            'landmark' => ['required', 'string', 'min:3', 'max:150'],
            'delivery_date' => [
                'required',
                Rule::in(Order::deliveryDates()),
            ],
            'notes' => ['nullable', 'string', 'max:200'],
            'qty' => ['array'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'area_id.required' => 'Pilih kota dan kecamatan pengiriman.',
            'area_id.exists' => 'Kecamatan yang dipilih tidak dikenal. Pilih ulang kota dan kecamatan.',
            'landmark.required' => 'Isi patokan lokasi, misalnya nama jalan, warna pagar, atau dekat warung.',
            'landmark.min' => 'Patokan lokasi terlalu singkat.',
            'delivery_date.in' => 'Pilih salah satu hari kirim (Senin, Rabu, atau Jumat).',
        ]);

        // Periksa jumlah produk dan tampilkan semua error sekaligus.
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

        // Hitung ongkir di server.
        $quote = $shipping->quote(
            Area::findOrFail($data['area_id']),
            isset($data['lat']) ? (float) $data['lat'] : null,
            isset($data['lng']) ? (float) $data['lng'] : null,
        );

        if ($quote['error']) {
            throw ValidationException::withMessages([
                'area_id' => $quote['error'],
            ]);
        }

        // Simpan data sementara beserta ID pelanggan yang login.
        session()->put('pending_order', [
            'customer_id' => $customer->id,
            'name' => $customer->name,
            'whatsapp' => $customer->whatsapp,

            'area_id' => (int) $data['area_id'],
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
