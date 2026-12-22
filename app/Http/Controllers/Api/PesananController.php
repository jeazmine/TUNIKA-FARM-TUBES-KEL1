<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PesananResource;
use App\Models\Order;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->validate([
            'status' => ['nullable', 'string'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $orders = Order::with(['customer', 'items.product'])
            ->when($filter['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filter['search'] ?? null, function ($q, $search) {
                // Dikelompokkan supaya orWhere tidak membatalkan filter status.
                $q->where(fn ($w) => $w
                    ->where('code', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")));
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return PesananResource::collection($orders);
    }

    public function show(Order $order)
    {
        return new PesananResource($order->load(['customer', 'items.product']));
    }
}
