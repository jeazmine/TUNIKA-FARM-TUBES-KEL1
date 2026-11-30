<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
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

    public function store(Request $request, OrderService $orders)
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
            $items = $orders->buildItems($request->input('qty', []), Area::find($request->input('area_id')));
        } catch (ValidationException $e) {
            $itemErrors = $e->errors();
        }
        $validator->after(function ($v) use ($itemErrors) {
            foreach ($itemErrors as $key => $messages) {
                $v->errors()->add($key, $messages[0]);
            }
        });
        $data = $validator->validate();

        // Alamat dibentuk dari pilihan kecamatan dan kota ditambah patokan yang diketik pembeli.
        $area = Area::findOrFail($data['area_id']);
        $address = "{$data['landmark']}, {$area->district}, {$area->city}";

        // Pelanggan dikenali dari nomor WhatsApp; jika sudah ada, datanya diperbarui.
        // Jenis pelanggan tidak lagi ditanyakan di form: pelanggan baru dicatat sebagai "Lainnya",
        // pelanggan lama tetap memakai jenis yang sudah tersimpan.
        $customer = Customer::firstOrNew(['whatsapp' => $data['whatsapp']]);
        if (! $customer->exists) {
            $customer->type = 'Lainnya';
        }
        $customer->fill(['name' => $data['name'], 'address' => $address, 'area_id' => $area->id])->save();

        $order = $orders->create($customer, $items, $data['delivery_date'], 'website', $data['notes'] ?? null);

        PaymentController::allow($order->code);

        return redirect()->route('pay.show', $order->code);
    }
}
