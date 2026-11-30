<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Produk & harga — khusus pemilik. */
class ProductController extends Controller
{
    public function index()
    {
        return view('products.index', ['products' => Product::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('products.form', ['product' => new Product(['min_stock_kg' => 30, 'stock_kg' => 0, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $product = Product::create($this->validated($request));
        ActivityLog::record("Menambah produk {$product->name}");

        return redirect()->route('products.index')->with('success', 'Produk ditambahkan.');
    }

    public function edit(Product $product)
    {
        return view('products.form', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validated($request, $product));
        ActivityLog::record("Mengubah produk {$product->name}");

        return redirect()->route('products.index')->with('success', 'Produk diperbarui.');
    }

    public function destroy(Product $product)
    {
        if ($product->orderItems()->exists() || $product->productionTables()->exists()) {
            return back()->withErrors(['product' => "{$product->name} sudah dipakai di pesanan atau meja. Sembunyikan saja lewat tombol Ubah."]);
        }
        $product->delete();
        ActivityLog::record("Menghapus produk {$product->name}");

        return redirect()->route('products.index')->with('success', 'Produk dihapus.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $request->merge(['price_per_kg' => str_replace(['.', ' ', 'Rp'], '', (string) $request->input('price_per_kg'))]);

        return $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:60', Rule::unique('products')->ignore($product)],
            'price_per_kg' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'stock_kg' => ['required', 'numeric', 'min:0', 'max:100000'],
            'min_stock_kg' => ['required', 'numeric', 'min:0', 'max:100000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
