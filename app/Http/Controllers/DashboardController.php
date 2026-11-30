<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductionTable;

/** Satu URL dashboard, isi berbeda untuk pemilik dan staf. */
class DashboardController extends Controller
{
    public function index()
    {
        $products = Product::where('is_active', true)->withCount([
            'productionTables as ready_tables' => fn ($q) => $q->where('status', 'siap_panen'),
        ])->orderBy('name')->get();

        return auth()->user()->isPemilik()
            ? $this->pemilik($products)
            : $this->staf($products);
    }

    private function pemilik($products)
    {
        $start = today()->startOfMonth();
        $end = today()->endOfMonth();
        $prevStart = today()->subMonthNoOverflow()->startOfMonth();
        $prevEnd = today()->subMonthNoOverflow()->endOfMonth();

        $income = Order::paid()->whereBetween('paid_at', [$start, $end])->sum('total');
        $prevIncome = Order::paid()->whereBetween('paid_at', [$prevStart, $prevEnd])->sum('total');
        $expense = Expense::whereBetween('spent_at', [$start, $end])->sum('amount');

        // Grafik penjualan 8 minggu terakhir (berdasarkan tanggal kirim)
        $weeks = collect(range(7, 0))->map(function ($w) {
            $from = today()->startOfWeek()->subWeeks($w);
            $to = $from->copy()->endOfWeek();

            return [
                'label' => tgl($from, 'j M'),
                'value' => (int) Order::sold()->whereBetween('delivery_date', [$from, $to])->sum('total'),
                'current' => $w === 0,
            ];
        });

        $bestSellers = OrderItem::query()
            ->selectRaw('product_id, SUM(qty_kg) as qty')
            ->whereHas('order', fn ($q) => $q->sold()->whereBetween('delivery_date', [$start, $end]))
            ->groupBy('product_id')->orderByDesc('qty')->with('product')->get();

        $topCustomers = Order::sold()->whereBetween('delivery_date', [$start, $end])
            ->selectRaw('customer_id, SUM(total) as spent')
            ->groupBy('customer_id')->orderByDesc('spent')->limit(3)->with('customer')->get();

        return view('dashboard.pemilik', [
            'income' => $income,
            'prevIncome' => $prevIncome,
            'expense' => $expense,
            'checkTotal' => Order::awaitingVerification()->sum('total'),
            'checkCount' => Order::awaitingVerification()->count(),
            'newOrders' => Order::visible()->where('status', 'baru')->count(),
            'weeks' => $weeks,
            'bestSellers' => $bestSellers,
            'topCustomers' => $topCustomers,
            'products' => $products,
            'logs' => ActivityLog::latest()->limit(8)->get(),
        ]);
    }

    private function staf($products)
    {
        $pending = Order::visible()->with('customer', 'items.product')->where('status', 'baru')->orderBy('delivery_date')->get();

        $nextDate = Order::visible()->whereIn('status', Order::OPEN)->whereDate('delivery_date', '>=', today())->min('delivery_date');
        $nextDeliveries = $nextDate
            ? Order::visible()->with('customer', 'items.product')->whereIn('status', Order::OPEN)->whereDate('delivery_date', $nextDate)->get()
            : collect();

        return view('dashboard.staf', [
            'pending' => $pending,
            'nextDate' => $nextDate,
            'nextDeliveries' => $nextDeliveries,
            'readyTables' => ProductionTable::where('status', 'siap_panen')->count(),
            'totalTables' => ProductionTable::count(),
            'checkCount' => Order::awaitingVerification()->count(),
            'products' => $products,
        ]);
    }
}
