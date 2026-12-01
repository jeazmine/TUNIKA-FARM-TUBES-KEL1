<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\ProductionTable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductionTableController extends Controller
{
    public function index()
    {
        $tables = ProductionTable::with('product')->orderBy('number')->get();

        return view('tables.index', [
            'tables' => $tables,
            'counts' => $tables->countBy('status'),
        ]);
    }

    public function edit(ProductionTable $table)
    {
        return view('tables.edit', [
            'table' => $table,
            'products' => Product::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, ProductionTable $table)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['kosong', 'tanam'])],
            'product_id' => ['exclude_if:status,kosong', 'required', 'exists:products,id'],
            'planted_at' => ['exclude_if:status,kosong', 'required', 'date', 'before_or_equal:today'],
        ], [
            'planted_at.required' => 'Isi tanggal mulai tanam (hari pertama biji ditanam).',
            'planted_at.before_or_equal' => 'Tanggal mulai tanam tidak boleh di masa depan.',
        ]);

        if ($data['status'] === 'kosong') {
            $data += ['product_id' => null, 'planted_at' => null];
        }

        $table->update($data);
        $table->syncStoredStatus();
        ActivityLog::record("Mengubah {$table->label()} menjadi {$table->statusLabel()}");

        return redirect()->route('tables.index')->with('success', "{$table->label()} diperbarui.");
    }

    /** Mulai tanam cepat dari kartu meja kosong: tanggal mulai otomatis hari ini. */
    public function plant(Request $request, ProductionTable $table)
    {
        $data = $request->validate(
            ['product_id' => ['required', Rule::exists('products', 'id')->where('is_active', true)]],
            ['product_id.required' => 'Pilih sayur yang mau ditanam.']
        );

        if ($table->status !== 'kosong') {
            return back()->withErrors(['product_id' => "{$table->label()} sedang ditanami. Pakai tombol Ubah untuk koreksi."]);
        }

        $table->update($data + ['planted_at' => today()]);
        $table->syncStoredStatus();
        ActivityLog::record("Mulai tanam {$table->label()} · {$table->product->name}");

        return redirect()->route('tables.index')
            ->with('success', "{$table->label()} mulai ditanami {$table->product->name}.")
            ->with('baru_ditanam', $table->id);
    }
}
