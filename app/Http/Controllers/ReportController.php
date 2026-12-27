<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Laporan keuangan — khusus pemilik. Pemasukan = pesanan lunas (per tanggal bayar). */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        return view('reports.index', $this->build($request));
    }

    public function salesMonthly(Request $request)
    {
        $validated = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $month = (int) ($validated['bulan'] ?? today()->month);
        $year = (int) ($validated['tahun'] ?? today()->year);
        $from = Carbon::create($year, $month, 1)->startOfDay();
        $to = $from->copy()->endOfMonth()->endOfDay();

        $orders = Order::paid()
            ->whereBetween('paid_at', [$from->toDateString(), $to->toDateString()])
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        $daily = $orders->groupBy(fn (Order $order) => $order->paid_at->toDateString())
            ->map(fn ($rows) => [
                'count' => $rows->count(),
                'total' => $rows->sum('total'),
            ]);

        return view('reports.sales-monthly', [
            'month' => $month,
            'year' => $year,
            'from' => $from,
            'to' => $to,
            'orders' => $orders,
            'daily' => $daily,
            'transactionCount' => $orders->count(),
            'revenue' => $orders->sum('total'),
            'years' => collect(range(max(2000, today()->year - 9), today()->year))
                ->push($year)->unique()->sortDesc()->values(),
        ]);
    }

    public function csv(Request $request)
    {
        $r = $this->build($request);
        $name = "laporan-tunika-farm_{$r['from']->toDateString()}_{$r['to']->toDateString()}.csv";

        return response()->streamDownload(function () use ($r) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // agar Excel membaca huruf dengan benar
            fputcsv($out, ['Laporan Keuangan Tunika Farm'], ';');
            fputcsv($out, ['Periode', $r['from']->toDateString().' s.d. '.$r['to']->toDateString()], ';');
            fputcsv($out, [], ';');
            fputcsv($out, ['Penjualan sayur', $r['goodsIncome']], ';');
            fputcsv($out, ['Ongkir', $r['shippingIncome']], ';');
            fputcsv($out, ['Total pemasukan', $r['income']], ';');
            fputcsv($out, ['Total pengeluaran', $r['expense']], ';');
            fputcsv($out, ['Laba bersih', $r['profit']], ';');
            fputcsv($out, [], ';');
            fputcsv($out, ['Tanggal', 'Jenis', 'Kategori', 'Keterangan', 'Jumlah (Rp)'], ';');
            foreach ($r['transactions'] as $t) {
                fputcsv($out, [$t['date']->toDateString(), $t['type'], $t['category'], $t['description'], $t['amount']], ';');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(Request $request)
    {
        $r = $this->build($request);

        return Pdf::loadView('reports.pdf', $r)
            ->setPaper('a4')
            ->download("laporan-tunika-farm_{$r['from']->toDateString()}_{$r['to']->toDateString()}.pdf");
    }

    private function build(Request $request): array
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], ['sampai.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);

        $from = Carbon::parse($request->query('dari', today()->startOfMonth()))->startOfDay();
        $to = Carbon::parse($request->query('sampai', today()))->endOfDay();

        $paid = Order::paid()->with('customer')
            ->whereDate('paid_at', '>=', $from->toDateString())->whereDate('paid_at', '<=', $to->toDateString())->get();

        // Tiap pesanan jadi baris "Penjualan sayur" dan, bila ada, baris "Ongkir".
        $incomeRows = $paid->flatMap(function ($o) {
            $row = fn (string $category, int $amount) => [
                'date' => $o->paid_at, 'type' => 'Pemasukan', 'category' => $category,
                'description' => "{$o->code} · {$o->customer->name}", 'amount' => $amount,
            ];

            return array_filter([
                $row('Penjualan sayur', $o->total - $o->shipping_fee),
                $o->shipping_fee > 0 ? $row('Ongkir', $o->shipping_fee) : null,
            ]);
        });

        $incomeDetails = $paid->map(fn ($o) => [
            'date' => $o->paid_at,
            'code' => $o->code,
            'customer' => $o->customer->name,
            'amount' => $o->total,
        ]);

        $expenseDetails = Expense::with('user')
            ->whereDate('spent_at', '>=', $from->toDateString())
            ->whereDate('spent_at', '<=', $to->toDateString())
            ->orderBy('spent_at')
            ->orderBy('id')
            ->get();

        $expenseRows = $expenseDetails
            ->map(fn ($e) => [
                'date' => $e->spent_at, 'type' => 'Pengeluaran', 'category' => $e->category,
                'description' => $e->description, 'amount' => $e->amount,
            ]);

        $transactions = $incomeRows->concat($expenseRows)->sortBy(fn ($t) => $t['date']->toDateString())->values();

        $daily = $transactions->groupBy(fn ($t) => $t['date']->toDateString())->sortKeys()->map(fn ($rows) => [
            'in' => $rows->where('type', 'Pemasukan')->sum('amount'),
            'out' => $rows->where('type', 'Pengeluaran')->sum('amount'),
        ]);

        $income = $incomeRows->sum('amount');
        $expense = $expenseRows->sum('amount');

        return [
            'from' => $from,
            'to' => $to,
            'transactions' => $transactions,
            'incomeDetails' => $incomeDetails,
            'expenseDetails' => $expenseDetails,
            'daily' => $daily,
            'byCategory' => $expenseRows->groupBy('category')->map->sum('amount')->sortDesc(),
            'income' => $income,
            'goodsIncome' => $paid->sum(fn ($o) => $o->total - $o->shipping_fee),
            'shippingIncome' => $paid->sum('shipping_fee'),
            'expense' => $expense,
            'profit' => $income - $expense,
            'paidCount' => $paid->count(),
        ];
    }
}
