<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Daftar pesanan milik pelanggan yang sedang login. */
class CustomerOrderController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('status', 'semua');

        $orders = Auth::guard('customer')->user()->orders()
            ->with('items.product', 'complaints')
            ->when($filter === 'aktif', fn ($q) => $q->whereIn('status', Order::OPEN))
            ->when($filter === 'selesai', fn ($q) => $q->where('status', 'selesai'))
            ->when($filter === 'ditolak', fn ($q) => $q->whereIn('status', ['ditolak', 'dibatalkan']))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('public.my-orders', compact('orders', 'filter'));
    }
}
