<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Harvest;
use App\Models\Product;
use App\Models\ProductionTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Input panen: stok bertambah sesuai bobot asli, meja kembali kosong. */
class HarvestController extends Controller
{
    public function index(Request $request)
    {
        $start = today()->startOfMonth();

        return view('harvests.index', [
            'readyTables' => ProductionTable::with('product')->active()->ready()->orderBy('product_id')->orderBy('number')->get(),
            'selected' => $request->query('meja'),
            'harvests' => Harvest::with('product', 'productionTable', 'user')->latest('harvested_at')->latest('id')->paginate(15),
            'monthTotals' => Product::orderBy('name')->get()->map(fn ($p) => [
                'name' => $p->name,
                'kg' => Harvest::where('product_id', $p->id)->where('harvested_at', '>=', $start)->sum('weight_kg'),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'production_table_id' => ['required', Rule::exists('production_tables', 'id')->where(fn ($q) => $q->where('is_active', true)->whereDate('planted_at', '<=', today()->subDays(ProductionTable::UMUR_PANEN_HARI)->toDateString()))],
            'harvested_at' => ['required', 'date', 'before_or_equal:today'],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:100'],
        ], [
            'production_table_id.exists' => 'Pilih meja yang sudah siap panen (umur tanaman minimal ' . ProductionTable::UMUR_PANEN_HARI . ' hari).',
            'weight_kg.max' => 'Bobot satu meja biasanya di bawah 100 kg. Periksa lagi.',
        ]);

        $table = ProductionTable::with('product')->find($data['production_table_id']);

        $plantType = $table->product->plantType();

        DB::transaction(function () use ($data, $table) {
            Harvest::create($data + ['product_id' => $table->product_id, 'user_id' => auth()->id()]);
            Product::whereKey($table->product_id)->increment('stock_kg', $data['weight_kg']);
            ActivityLog::record("Panen {$table->label()} · {$table->product->name} ".fmt_kg($data['weight_kg']));
            $table->update(['status' => 'kosong', 'planted_at' => null]);
        });

        // Kembali ke halaman meja supaya tanamannya terlihat menyusut dan meja jadi kosong.
        return redirect()->route('tables.index', ['sayur' => $plantType])
            ->with('success', "Panen {$table->label()} tercatat. Stok {$table->product->name} bertambah ".fmt_kg($data['weight_kg']).'.')
            ->with('baru_dipanen', $table->id)
            ->with('baru_dipanen_tipe', $plantType);
    }
}
