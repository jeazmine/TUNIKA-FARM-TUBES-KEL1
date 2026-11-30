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
            'types' => Customer::TYPES,
            'areas' => Area::orderBy('city')->orderBy('district')->get(),
        ]);
    }

    public function store(Request $request, OrderService $orders)
    {
        $request->merge(['whatsapp' => Customer::normalizeWhatsapp($request->input('whatsapp'))]);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'type' => ['required', Rule::in(Customer::TYPES)],
            'whatsapp' => ['required', 'regex:/^08\d{8,11}$/'],
            'area_id' => ['required', 'exists:areas,id'],
            'address' => ['required', 'string', 'min:8', 'max:255'],
            'delivery_date' => ['required', Rule::in(Order::deliveryDates())],
            'notes' => ['nullable', 'string', 'max:200'],
            'qty' => ['array'],
        ], [
            'whatsapp.regex' => 'Nomor WhatsApp harus diawali 08 dan berisi 10–13 angka.',
            'area_id.required' => 'Pilih kota dan kecamatan pengiriman.',
            'area_id.exists' => 'Kecamatan yang dipilih tidak dikenal. Pilih ulang kota dan kecamatan.',
            'address.required' => 'Isi alamat lengkap pengiriman.',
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

        // Pelanggan dikenali dari nomor WhatsApp; jika sudah ada, datanya diperbarui.
        $customer = Customer::updateOrCreate(
            ['whatsapp' => $data['whatsapp']],
            ['name' => $data['name'], 'type' => $data['type'], 'address' => $data['address'], 'area_id' => $data['area_id']]
        );

        $order = $orders->create($customer, $items, $data['delivery_date'], 'website', $data['notes'] ?? null);

        PaymentController::allow($order->code);

        return redirect()->route('pay.show', $order->code);
    }
}
