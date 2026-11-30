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
            'status' => ['required', Rule::in(array_keys(ProductionTable::STATUSES))],
            'product_id' => ['exclude_if:status,kosong', 'required', 'exists:products,id'],
            'planted_at' => ['exclude_if:status,kosong', 'required', 'date', 'before_or_equal:today'],
        ]);

        if ($data['status'] === 'kosong') {
            $data += ['product_id' => null, 'planted_at' => null];
        }

        $table->update($data);
        ActivityLog::record("Mengubah {$table->label()} menjadi {$table->statusLabel()}");

        return redirect()->route('tables.index')->with('success', "{$table->label()} diperbarui.");
    }
}
