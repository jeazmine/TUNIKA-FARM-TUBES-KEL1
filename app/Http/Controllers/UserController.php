<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Kelola akun pemilik, staf, dan akses akun pelanggan — khusus pemilik. */
class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('role')->orderBy('name')->get();

        $customers = Customer::query()
            ->select(['id', 'name', 'whatsapp', 'address', 'created_at'])
            ->latest()
            ->get();

        return view('users.index', compact('users', 'customers'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => 'staf'])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(6)],
            'role' => ['required', Rule::in(['pemilik', 'staf'])],
        ]);

        $user = User::create($data);
        ActivityLog::record("Menambah pengguna {$user->name}");

        return redirect()->route('users.index')->with('success', 'Akun ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $isSelf = $user->is($request->user());

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users')->ignore($user)],
            'password' => ['nullable', 'confirmed', Password::min(6)],
            'role' => [Rule::requiredIf(! $isSelf), Rule::in(['pemilik', 'staf'])],
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($isSelf) {
            unset($data['role']);
        }

        $user->update($data);
        ActivityLog::record("Mengubah pengguna {$user->name}");

        return redirect()->route('users.index')->with('success', 'Akun diperbarui.');
    }

    /**
     * Detail akun pelanggan untuk pemilik.
     * Password tidak pernah ditampilkan karena tersimpan dalam bentuk hash.
     */
    public function showCustomer(Customer $customer)
    {
        return view('users.customer-detail', compact('customer'));
    }

    /** Mengganti password akun pelanggan tanpa mengetahui password lamanya. */
    public function updateCustomerPassword(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password pelanggan minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        // Model Customer menggunakan cast password => hashed.
        $customer->password = $data['password'];
        $customer->save();

        ActivityLog::record("Mengganti password akun pelanggan {$customer->name}");

        return redirect()
            ->route('users.customers.show', $customer)
            ->with('success', 'Password pelanggan berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Kamu tidak bisa menghapus akunmu sendiri.']);
        }

        $user->delete();
        ActivityLog::record("Menghapus pengguna {$user->name}");

        return redirect()->route('users.index')->with('success', 'Akun dihapus.');
    }
}
