<div class="card h-100">
    <div class="card-body d-flex flex-column gap-3">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="card-title mb-0">Stok siap jual</h2>
            <a class="small" href="{{ route('tables.index') }}">Lihat meja</a>
        </div>
        @foreach ($products as $product)
            @php($pct = min(100, $product->stock_kg / max($product->min_stock_kg * 4, 1) * 100))
            <div>
                <div class="d-flex justify-content-between">
                    <strong>{{ $product->name }}</strong>
                    <span class="num">{{ fmt_kg($product->stock_kg) }} @if($product->isLow()) <span class="badge text-bg-warning">Menipis</span> @endif</span>
                </div>
                <div class="progress my-1" role="progressbar" aria-label="Stok {{ $product->name }}" aria-valuenow="{{ round($pct) }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar {{ $product->isLow() ? 'bg-warning' : '' }}" style="width: {{ $pct }}%"></div>
                </div>
                <div class="small text-muted">Estimasi dari meja siap panen: ± {{ fmt_kg($product->ready_tables * \App\Models\Product::KG_PER_TABLE) }} · minimum {{ fmt_kg($product->min_stock_kg) }}</div>
            </div>
        @endforeach
    </div>
</div>
