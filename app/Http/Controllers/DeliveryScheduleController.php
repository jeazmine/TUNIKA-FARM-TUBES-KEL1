<?php

namespace App\Http\Controllers;

use App\Models\Order;

/** Pesanan yang belum selesai, dikelompokkan per hari kirim. */
class DeliveryScheduleController extends Controller
{
    public function index(\\Illuminate\\Http\\Request $request)
    {
        $data = $request->validate([
            'tanggal' => ['nullable', 'date'],
        ]);

        $deliveryDate = $data['tanggal'] ?? null;

        $groups = Order::with('customer', 'items.product')
            ->whereIn('status', Order::OPEN)
            ->when($deliveryDate, fn ($query) => $query->whereDate('delivery_date', $deliveryDate))
            ->orderBy('delivery_date')->orderBy('id')
            ->get()
            ->groupBy(fn ($o) => $o->delivery_date->toDateString());

        return view('schedule.index', compact('groups', 'deliveryDate'));
    }
}
