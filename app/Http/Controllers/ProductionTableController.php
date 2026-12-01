<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\ProductionTable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductionTableController extends Controller
{
    public const TYPES = ['selada', 'pakcoy'];

    public function index(Request $request)
    {
        $type = in_array($request->query('sayur'), self::TYPES, true) ? $request->query('sayur') : 'selada';

        // Tombol pemilih: satu per sayur, lengkap dengan jumlah meja aktifnya.
        $choices = collect(self::TYPES)->map(function ($key) {
            $product = Product::forType($key);

            return [
                'key' => $key,
                'product' => $product,
                'name' => $product?->name ?? ucfirst($key),
                'count' => $product ? ProductionTable::active()->where('product_id', $product->id)->count() : 0,
            ];
        });
        $current = $choices->firstWhere('key', $type);

        // Siap panen dulu, lalu tanam (paling dekat panen di atas), lalu kosong.
        $tables = ProductionTable::with('product')->active()
            ->where('product_id', $current['product']?->id)->orderBy('number')->get()
            ->sortBy(fn ($t) => [['siap_panen' => 0, 'tanam' => 1, 'kosong' => 2][$t->status], -($t->ageInDays() ?? 0), $t->number])
            ->values();

        return view('tables.index', [
            'tables' => $tables,
            'counts' => $tables->countBy('status'),
            'choices' => $choices,
            'current' => $current,
            'newlyPlanted' => session('baru_ditanam'),
            'newlyHarvested' => session('baru_dipanen'),
            'harvestedType' => session('baru_dipanen_tipe'),
        ]);
    }

    public function edit(ProductionTable $table)
    {
        return view('tables.edit', ['table' => $table->load('product')]);
    }

    public function update(Request $request, ProductionTable $table)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['kosong', 'tanam'])],
            'product_id' => ['nullable', $this->sameCrop($table)],
            'planted_at' => ['exclude_if:status,kosong', 'required', 'date', 'before_or_equal:today'],
        ], [
            'planted_at.required' => 'Isi tanggal mulai tanam (hari pertama biji ditanam).',
            'planted_at.before_or_equal' => 'Tanggal mulai tanam tidak boleh di masa depan.',
        ]);
        unset($data['product_id']); // jenis sayur meja tidak bisa diganti dari sini

        if ($data['status'] === 'kosong') {
            $data['planted_at'] = null;
        }

        $table->update($data);
        $table->syncStoredStatus();
        ActivityLog::record("Mengubah {$table->label()} ({$table->product->shortName()}) menjadi {$table->statusLabel()}");

        return redirect()->route('tables.index', ['sayur' => $table->product->plantType()])->with('success', "{$table->label()} diperbarui.");
    }

    /** Mulai tanam cepat dari kartu meja kosong: sayur sesuai jenis meja, tanggal mulai hari ini. */
    public function plant(Request $request, ProductionTable $table)
    {
        $request->validate(['product_id' => ['nullable', $this->sameCrop($table)]]);
        $table->loadMissing('product');

        if (! $table->is_active) {
            return back()->withErrors(['product_id' => "{$table->label()} sudah dinonaktifkan."]);
        }
        if ($table->status !== 'kosong') {
            return back()->withErrors(['product_id' => "{$table->label()} sedang ditanami. Pakai tombol Ubah untuk koreksi."]);
        }

        $table->update(['planted_at' => today()]);
        $table->syncStoredStatus();
        ActivityLog::record("Mulai tanam {$table->label()} · {$table->product->name}");

        return redirect()->route('tables.index', ['sayur' => $table->product->plantType()])
            ->with('success', "{$table->label()} mulai ditanami {$table->product->name}.")
            ->with('baru_ditanam', $table->id);
    }

    /** Meja pakcoy hanya boleh ditanami pakcoy, meja selada hanya selada. */
    private function sameCrop(ProductionTable $table): \Closure
    {
        return function ($attribute, $value, $fail) use ($table) {
            if ($value !== null && $value !== '' && (int) $value !== (int) $table->product_id) {
                $fail("{$table->label()} khusus untuk ".($table->product?->name ?? 'sayur lain').'. Sayur lain tidak bisa ditanam di meja ini.');
            }
        };
    }
}
