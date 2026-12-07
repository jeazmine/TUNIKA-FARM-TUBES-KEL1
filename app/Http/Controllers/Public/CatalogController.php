<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

/** Halaman pembeli: lihat sayur dan pesan tanpa login. */
class CatalogController extends Controller
{
    public function index()
    {
        return view('public.catalog', [
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'deliveryDates' => Order::deliveryDates(),
            'areas' => Area::orderBy('city')->orderBy('district')->get(),
        ]);
    }

    public function store(Request $request, OrderService $orders, ShippingService $shipping)
    {
        $request->merge(['whatsapp' => Customer::normalizeWhatsapp($request->input('whatsapp'))]);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'whatsapp' => ['required', 'regex:/^08\d{8,11}$/'],
            'area_id' => ['required', 'exists:areas,id'],
            'landmark' => ['required', 'string', 'min:3', 'max:150'],
            'delivery_date' => ['required', Rule::in(Order::deliveryDates())],
            'notes' => ['nullable', 'string', 'max:200'],
            'qty' => ['array'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'whatsapp.regex' => 'Nomor WhatsApp harus diawali 08 dan berisi 10–13 angka.',
            'area_id.required' => 'Pilih kota dan kecamatan pengiriman.',
            'area_id.exists' => 'Kecamatan yang dipilih tidak dikenal. Pilih ulang kota dan kecamatan.',
            'landmark.required' => 'Isi patokan lokasi, misalnya nama jalan, warna pagar, atau dekat warung.',
            'landmark.min' => 'Patokan lokasi terlalu singkat.',
            'delivery_date.in' => 'Pilih salah satu hari kirim (Senin, Rabu, atau Jumat).',
        ]);

        // Cek jumlah sayur bersamaan dengan isian lain, supaya semua error tampil sekaligus.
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

        // Ongkir selalu dihitung di server; angka dari browser tidak dipakai.
        $quote = $shipping->quote(
            Area::findOrFail($data['area_id']),
            isset($data['lat']) ? (float) $data['lat'] : null,
            isset($data['lng']) ? (float) $data['lng'] : null,
        );
        if ($quote['error']) {
            throw ValidationException::withMessages(['area_id' => $quote['error']]);
        }

        // Belum ada pesanan yang tersimpan: data ditahan di sesi sampai bukti transfer diunggah.
        session()->put('pending_order', [
            'name' => $data['name'],
            'whatsapp' => $data['whatsapp'],
            'area_id' => (int) $data['area_id'],
            'landmark' => $data['landmark'],
            'delivery_date' => $data['delivery_date'],
            'notes' => $data['notes'] ?? null,
            // Dikunci di sini supaya nominal yang ditransfer pembeli sama dengan yang disimpan.
            'shipping' => $quote,
            'qty' => collect($items)->mapWithKeys(fn ($i) => [$i['product']->id => $i['qty']])->all(),
        ]);

        return redirect()->route('pay.create');
    }
}
