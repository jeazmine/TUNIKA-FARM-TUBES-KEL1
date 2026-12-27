<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Format nomor WhatsApp tidak valid.',
            'whatsapp.unique' => 'Nomor WhatsApp sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $customer = Customer::create([
            'name' => $validated['name'],
            'whatsapp' => $validated['whatsapp'],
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

    // Menampilkan formulir lupa password.
    public function showForgotPassword()
    {
        return view('auth.customer.forgot-password');
    }

    // Membuat OTP simulasi untuk proses pengujian awal.
    public function sendResetOtp(Request $request)
    {
        $data = $request->validate([
            'whatsapp' => ['required', 'string'],
        ], [
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $whatsapp = Customer::normalizeWhatsapp($data['whatsapp']);
        $customer = Customer::where('whatsapp', $whatsapp)->first();

        // Hapus data OTP sebelumnya agar kode lama tidak bisa dipakai.
        $request->session()->forget(['customer_reset_id', 'customer_reset_otp', 'customer_reset_expires', 'customer_reset_attempts']);

        if (! $customer) {
            return back()->with('status', 'Jika nomor terdaftar, proses verifikasi dapat dilanjutkan.');
        }

        $otp = (string) random_int(100000, 999999);
        $request->session()->put([
            'customer_reset_id' => $customer->id,
            'customer_reset_otp' => Hash::make($otp),
            'customer_reset_expires' => now()->addMinutes(5)->timestamp,
            'customer_reset_attempts' => 0,
        ]);

        // Hanya untuk simulasi lokal. Jangan tampilkan OTP pada production.
        if (app()->environment('local')) {
            $request->session()->flash('demo_otp', $otp);
        }

        return redirect()->route('customer.password.otp')
            ->with('status', 'Kode OTP simulasi berhasil dibuat. Kode berlaku selama 5 menit.');
    }

    public function showVerifyResetOtp(Request $request)
    {
        if (! $request->session()->has('customer_reset_id')) {
            return redirect()->route('customer.password.forgot')
                ->withErrors(['whatsapp' => 'Silakan mulai proses lupa password terlebih dahulu.']);
        }

        return view('auth.customer.verify-otp');
    }

    public function verifyResetOtp(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 digit.',
        ]);

        $expires = (int) $request->session()->get('customer_reset_expires', 0);
        $attempts = (int) $request->session()->get('customer_reset_attempts', 0);

        if (! $request->session()->has('customer_reset_id') || now()->timestamp > $expires || $attempts >= 5) {
            $request->session()->forget(['customer_reset_id', 'customer_reset_otp', 'customer_reset_expires', 'customer_reset_attempts']);
            return redirect()->route('customer.password.forgot')
                ->withErrors(['whatsapp' => 'OTP kedaluwarsa atau batas percobaan tercapai. Silakan minta OTP baru.']);
        }

        if (! Hash::check($request->input('otp'), $request->session()->get('customer_reset_otp', ''))) {
            $request->session()->put('customer_reset_attempts', $attempts + 1);
            return back()->withErrors(['otp' => 'Kode OTP salah. Silakan coba lagi.']);
        }

        $request->session()->put('customer_reset_verified', true);
        return redirect()->route('customer.password.reset');
    }

    public function showResetPassword(Request $request)
    {
        if (! $request->session()->get('customer_reset_verified') || ! $request->session()->has('customer_reset_id')) {
            return redirect()->route('customer.password.forgot');
        }

        return view('auth.customer.reset-password');
    }

    public function resetPassword(Request $request)
    {
        if (! $request->session()->get('customer_reset_verified') || ! $request->session()->has('customer_reset_id')) {
            return redirect()->route('customer.password.forgot');
        }

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $customer = Customer::find($request->session()->get('customer_reset_id'));
        if (! $customer) {
            $request->session()->invalidate();
            return redirect()->route('customer.password.forgot')
                ->withErrors(['whatsapp' => 'Akun pelanggan tidak ditemukan.']);
        }

        // Model Customer memiliki cast password => hashed.
        $customer->password = $data['password'];
        $customer->save();

        $request->session()->forget(['customer_reset_id', 'customer_reset_otp', 'customer_reset_expires', 'customer_reset_attempts', 'customer_reset_verified', 'demo_otp']);

        return redirect()->route('customer.login')
            ->with('success', 'Password berhasil diperbarui. Silakan masuk menggunakan password baru.');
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
