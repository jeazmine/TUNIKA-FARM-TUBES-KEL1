<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Daftar pesanan milik pelanggan yang sedang login. */
class CustomerOrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Auth::guard('customer')->user()->orders()
            ->with('items.product')
            ->latest('id')
            ->paginate(10);

        return view('public.my-orders', compact('orders'));
    }
}
