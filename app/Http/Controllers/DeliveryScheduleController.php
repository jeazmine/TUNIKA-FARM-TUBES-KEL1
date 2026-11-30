<?php

namespace App\Http\Controllers;

use App\Models\Order;

/** Pesanan yang belum selesai, dikelompokkan per hari kirim. */
class DeliveryScheduleController extends Controller
{
    public function index()
    {
        $groups = Order::visible()->with('customer', 'items.product')
            ->whereIn('status', Order::OPEN)
            ->orderBy('delivery_date')->orderBy('id')
            ->get()
            ->groupBy(fn ($o) => $o->delivery_date->toDateString());

        return view('schedule.index', compact('groups'));
    }
}
