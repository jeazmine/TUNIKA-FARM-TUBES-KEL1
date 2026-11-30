<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $customers = Customer::query()
            ->with('area')
            ->withCount('orders')
            ->withSum(['orders as spent' => fn ($x) => $x->whereIn('status', Order::SOLD)], 'total')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('whatsapp', 'like', "%$q%")))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('customers.index', compact('customers', 'q'));
    }

    public function create()
    {
        return view('customers.form', ['customer' => new Customer, 'types' => Customer::TYPES, 'areas' => $this->areas()]);
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validated($request));
        ActivityLog::record("Menambah pelanggan {$customer->name}");

        return redirect()->route('customers.index')->with('success', 'Pelanggan ditambahkan.');
    }

    public function edit(Customer $customer)
    {
        return view('customers.form', ['customer' => $customer, 'types' => Customer::TYPES, 'areas' => $this->areas()]);
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validated($request, $customer));
        ActivityLog::record("Mengubah pelanggan {$customer->name}");

        return redirect()->route('customers.index')->with('success', 'Data pelanggan diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->orders()->exists()) {
            return back()->withErrors(['customer' => "{$customer->name} punya riwayat pesanan, jadi tidak bisa dihapus."]);
        }
        $customer->delete();
        ActivityLog::record("Menghapus pelanggan {$customer->name}");

        return redirect()->route('customers.index')->with('success', 'Pelanggan dihapus.');
    }

    private function areas()
    {
        return Area::orderBy('city')->orderBy('district')->get();
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        $request->merge(['whatsapp' => Customer::normalizeWhatsapp($request->input('whatsapp'))]);

        return $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'type' => ['required', Rule::in(Customer::TYPES)],
            'whatsapp' => ['required', 'regex:/^08\d{8,11}$/', Rule::unique('customers')->ignore($customer)],
            'area_id' => ['required', 'exists:areas,id'],
            'address' => ['required', 'string', 'min:8', 'max:255'],
        ], [
            'area_id.required' => 'Pilih kota dan kecamatan pelanggan.',
            'area_id.exists' => 'Kecamatan yang dipilih tidak dikenal. Pilih ulang kota dan kecamatan.',
            'whatsapp.regex' => 'Nomor WhatsApp harus diawali 08 dan berisi 10–13 angka.',
            'whatsapp.unique' => 'Nomor ini sudah dipakai pelanggan lain.',
        ]);
    }
}
