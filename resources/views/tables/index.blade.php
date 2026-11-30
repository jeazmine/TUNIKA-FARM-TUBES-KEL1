@extends('layouts.app')
@section('title', 'Meja produksi')

@section('content')
@include('partials.page-head', ['title' => 'Meja produksi', 'sub' => $tables->count().' meja hidroponik'])

<div class="row g-3 mb-3">
    @foreach (\App\Models\ProductionTable::STATUSES as $key => $label)
        <div class="col-6 col-xl-3"><div class="kpi">
            <div class="kpi-label">{{ $label }}</div>
            <div class="kpi-value">{{ $counts[$key] ?? 0 }} meja</div>
            @if ($key === 'siap_panen') <div class="small text-muted">Estimasi ± {{ fmt_kg(($counts[$key] ?? 0) * \App\Models\Product::KG_PER_TABLE) }}</div> @endif
        </div></div>
    @endforeach
</div>

<div class="card"><div class="card-body">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <h2 class="card-title mb-0">Status meja</h2>
        <div class="small text-muted d-flex flex-wrap gap-3">
            <span><i class="legend-dot" style="background: var(--tf-green)"></i>Siap panen</span>
            <span><i class="legend-dot" style="background: var(--tf-grow)"></i>Tanam</span>
            <span><i class="legend-dot" style="background: var(--tf-seed)"></i>Semai</span>
            <span><i class="legend-dot" style="border: 1px dashed var(--tf-muted)"></i>Kosong</span>
        </div>
    </div>
    <div class="row g-3">
        @foreach ($tables as $table)
            <div class="col-6 col-md-4 col-xl-3">
                <div class="table-card {{ $table->status }}">
                    <div class="d-flex justify-content-between"><strong>{{ $table->label() }}</strong><span class="small fw-bold">{{ $table->statusLabel() }}</span></div>
                    <div class="fw-bold">{{ $table->product?->name ?? 'Belum ditanami' }}</div>
                    <div class="small">{{ $table->planted_at ? 'Tanam '.tgl($table->planted_at, 'j M').' · '.$table->ageInDays().' hari' : 'Siap diisi' }}</div>
                    @if ($table->status === 'siap_panen') <div class="small">Estimasi ± {{ \App\Models\Product::KG_PER_TABLE }} kg</div> @endif
                    <div class="actions">
                        <a class="btn btn-sm" href="{{ route('tables.edit', $table) }}">Ubah</a>
                        @if ($table->status === 'siap_panen')
                            <a class="btn btn-sm" href="{{ route('harvests.index', ['meja' => $table->id]) }}">Panen</a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <p class="small text-muted mt-3 mb-0">Estimasi stok = jumlah meja siap panen × rata-rata {{ \App\Models\Product::KG_PER_TABLE }} kg. Setelah panen, isi bobot asli di Input Panen supaya stok tidak lagi berupa perkiraan.</p>
</div></div>
@endsection
