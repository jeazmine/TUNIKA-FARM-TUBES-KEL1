<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MejaResource;
use App\Models\ProductionTable;
use Illuminate\Http\Request;

class MejaController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $tables = ProductionTable::query()
            ->with('product')
            ->active()
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($product) => $product->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('product_id')
            ->orderBy('number')
            ->paginate(10)
            ->withQueryString();

        return MejaResource::collection($tables);
    }

    public function show(ProductionTable $table)
    {
        abort_unless($table->is_active, 404, 'Data tidak ditemukan');

        return new MejaResource($table->load('product'));
    }
}
