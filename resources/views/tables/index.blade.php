@extends('layouts.app')
@section('title', 'Meja produksi')

@section('content')
@php
    $umur = \App\Models\ProductionTable::UMUR_PANEN_HARI;
    $kg = \App\Models\ProductionTable::ESTIMASI_KG_PER_MEJA;
@endphp
@include('partials.page-head', ['title' => 'Meja produksi', 'sub' => $tables->count().' meja '.$current['name'], 'actions' => auth()->user()->isPemilik() ? '<a class="btn btn-primary" href="'.e(route('tables.create', ['sayur' => $current['key']])).'">+ Tambah meja</a>' : null])

<div class="seg mb-3" role="group" aria-label="Pilih sayur">
    @foreach ($choices as $c)
        <a class="seg-btn {{ $c['key'] === $current['key'] ? 'active' : '' }}" href="{{ route('tables.index', ['sayur' => $c['key']]) }}" @if ($c['key'] === $current['key']) aria-current="page" @endif>{{ $c['name'] }} · {{ $c['count'] }} meja</a>
    @endforeach
</div>

@error('product_id') <div class="alert alert-danger" role="alert">{{ $message }}</div> @enderror

@if ($tables->isEmpty())
    <div class="card"><div class="card-body text-center py-5">
        <p class="fw-semibold {{ auth()->user()->isPemilik() ? 'mb-3' : 'mb-0' }}">Belum ada meja untuk {{ $current['name'] }}</p>
        @if (auth()->user()->isPemilik())
            <a class="btn btn-primary" href="{{ route('tables.create', ['sayur' => $current['key']]) }}">Tambah meja</a>
        @endif
    </div></div>
@else
<div class="row g-3 mb-3" id="mejaSummary">
    <div class="col-6 col-md-4"><div class="kpi">
        <div class="kpi-label">Kosong</div>
        <div class="kpi-value"><span data-count="kosong">{{ $counts['kosong'] ?? 0 }}</span> meja</div>
    </div></div>
    <div class="col-6 col-md-4"><div class="kpi">
        <div class="kpi-label">Tanam</div>
        <div class="kpi-value"><span data-count="tanam">{{ $counts['tanam'] ?? 0 }}</span> meja</div>
    </div></div>
    <div class="col-12 col-md-4"><div class="kpi feature">
        <div class="kpi-label">Siap panen</div>
        <div class="kpi-value"><span data-count="siap_panen">{{ $counts['siap_panen'] ?? 0 }}</span> meja</div>
        <div class="small text-muted">Estimasi ± <span data-estimate>{{ ($counts['siap_panen'] ?? 0) * $kg }}</span> kg {{ $current['product']?->shortName() }}</div>
    </div></div>
</div>

<div class="card"><div class="card-body">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <h2 class="card-title mb-0">Status meja</h2>
        <div class="small text-muted d-flex flex-wrap gap-3" aria-label="Arti warna status">
            <span><i class="legend-dot" style="background: var(--tf-green)"></i>Siap panen</span>
            <span><i class="legend-dot" style="background: #9BCB7C"></i>Tanam</span>
            <span><i class="legend-dot" style="border: 1px dashed var(--tf-muted)"></i>Kosong</span>
        </div>
    </div>

    <div class="meja-grid" id="mejaGrid">
        @foreach ($tables as $table)
            @php
                $status = $table->status;
                $age = $table->ageInDays();
                $anim = $newlyPlanted == $table->id ? 'tanam' : ($newlyHarvested == $table->id ? 'panen' : null);
            @endphp
            <article class="meja-card" data-state="{{ $status }}" data-id="{{ $table->id }}" data-age="{{ $age }}" data-plant="{{ $table->product?->plantType() }}">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <h3 class="h6 mb-0">{{ $table->label() }}</h3>
                    <span class="meja-badge" data-badge>{{ \App\Models\ProductionTable::STATUSES[$status] }}</span>
                </div>
                <div class="meja-art">
                    <x-meja-hidroponik :meja="$table" :anim="$anim" :tipe="$anim === 'panen' ? $harvestedType : null" />
                </div>

                @if ($status === 'kosong')
                    <div class="small text-muted">Belum ditanami · siap diisi {{ $table->product->shortName() }}</div>
                    <form method="POST" action="{{ route('tables.plant', $table) }}" class="d-flex flex-column gap-2">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-primary text-nowrap">Mulai tanam</button>
                    </form>
                @else
                    <div class="fw-bold">{{ $table->product?->name }}</div>
                    <div class="when-tanam">
                        <div class="small">Mulai tanam {{ tgl($table->planted_at, 'j M Y') }} · hari ke-<span data-age-text>{{ $age }}</span></div>
                        <div class="progress my-2" role="progressbar" aria-label="Umur tanaman" aria-valuemin="0" aria-valuemax="{{ $umur }}" aria-valuenow="{{ min($age, $umur) }}" style="height: 8px">
                            <div class="progress-bar" data-progress style="width: {{ min(100, round($age / $umur * 100)) }}%; background: var(--tf-green)"></div>
                        </div>
                        <div class="small text-muted"><span data-progress-text>{{ min($age, $umur) }}/{{ $umur }}</span> hari · perkiraan panen {{ tgl($table->harvestDate(), 'j M Y') }}</div>
                    </div>
                    <div class="when-siap">
                        <div class="small">Hari ke-<span data-age-text>{{ $age }}</span> · estimasi ± {{ $kg }} kg</div>
                        <a class="btn btn-sm btn-primary mt-2" href="{{ route('harvests.index', ['meja' => $table->id]) }}">Panen</a>
                    </div>
                @endif

                <div class="mt-auto"><a class="btn btn-sm btn-outline-secondary" href="{{ route('tables.edit', $table) }}">Ubah</a></div>
            </article>
        @endforeach
    </div>
    <p class="small text-muted mt-3 mb-0">Estimasi stok = jumlah meja siap panen × rata-rata {{ $kg }} kg. Setelah panen, isi bobot asli di Input Panen supaya stok tidak lagi berupa perkiraan.</p>
</div></div>
@endif
@endsection

