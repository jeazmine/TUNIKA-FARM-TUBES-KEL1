<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    // Menampilkan halaman registrasi
    public function showRegister()
    {
        return view('auth.customer.register');
    }

    // Proses registrasi pelanggan
    public function register(Request $request)
    {
        $request->merge([
            'whatsapp' => Customer::normalizeWhatsapp(
                $request->input('whatsapp')
            ),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'whatsapp' => [
                'required',
                'regex:/^08\d{8,11}$/',
                'unique:customers,whatsapp',
            ],
            'address' => ['required', 'string', 'min:5', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Format nomor WhatsApp tidak valid.',
            'whatsapp.unique' => 'Nomor WhatsApp sudah terdaftar.',
            'address.required' => 'Alamat wajib diisi.',
            'latitude.required' => 'Tentukan titik lokasi pengiriman pada peta.',
            'longitude.required' => 'Tentukan titik lokasi pengiriman pada peta.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $customer = Customer::create([
            'name' => $validated['name'],
            'whatsapp' => $validated['whatsapp'],
            'address' => $validated['address'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'password' => $validated['password'],
        ]);

        Auth::guard('customer')->login($customer);

        $request->session()->regenerate();

        return redirect()
            ->route('customer.account')
            ->with('success', 'Registrasi berhasil! Selamat datang di Tunika Farm.');
    }

    // Menampilkan halaman login
    public function showLogin()
    {
        return view('auth.customer.login');
    }

    // Proses login pelanggan
    public function login(Request $request)
    {
        $request->merge([
            'whatsapp' => Customer::normalizeWhatsapp(
                $request->input('whatsapp')
            ),
        ]);

        $credentials = $request->validate([
            'whatsapp' => ['required', 'regex:/^08\d{8,11}$/'],
            'password' => ['required', 'string'],
        ], [
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Format nomor WhatsApp tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (! Auth::guard('customer')->attempt($credentials)) {
            throw ValidationException::withMessages([
                'whatsapp' => 'Nomor WhatsApp atau password salah.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(route('customer.account'))
            ->with('success', 'Berhasil login. Selamat datang kembali!');
    }

    // Menampilkan akun dan riwayat pesanan
    public function account()
    {
        $customer = Auth::guard('customer')->user();

        $orders = $customer->orders()
            ->with('items.product')
            ->latest('id')
            ->limit(3)
            ->get();

        return view('auth.customer.account', compact(
            'customer',
            'orders'
        ));
    }

    // Logout pelanggan
    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();

        $request->session()->regenerateToken();

        return redirect()
            ->route('catalog')
            ->with('success', 'Kamu berhasil logout.');
    }
}
