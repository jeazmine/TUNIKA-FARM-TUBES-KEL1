@extends('layouts.app')
@section('title', 'Input panen')

@section('content')
@include('partials.page-head', ['title' => 'Input panen', 'sub' => 'Stok bertambah sesuai bobot asli hasil panen'])

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <form method="POST" action="{{ route('harvests.store') }}" class="card h-100" novalidate>
            @csrf
            <div class="card-body d-flex flex-column gap-3">
                <h2 class="card-title mb-0">Catat panen</h2>
                @if ($readyTables->isEmpty())
                    <div class="alert alert-warning mb-0">Belum ada meja siap panen (umur tanaman minimal 45 hari). Lihat umur tanaman di menu <a href="{{ route('tables.index') }}">Meja Produksi</a>.</div>
                @else
                    <div>
                        <label class="form-label" for="production_table_id">Meja</label>
                        <select class="form-select @error('production_table_id') is-invalid @enderror" id="production_table_id" name="production_table_id">
                            <option value="">Pilih meja siap panen…</option>
                            @foreach ($readyTables as $t)
                                <option value="{{ $t->id }}" @selected(old('production_table_id', $selected) == $t->id)>{{ $t->fullLabel() }}</option>
                            @endforeach
                        </select>
                        @error('production_table_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Sayur hasil panen otomatis mengikuti jenis meja.</div>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="harvested_at">Tanggal panen</label>
                            <input class="form-control @error('harvested_at') is-invalid @enderror" type="date" id="harvested_at" name="harvested_at" max="{{ today()->toDateString() }}" value="{{ old('harvested_at', today()->toDateString()) }}">
                            @error('harvested_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="weight_kg">Bobot hasil panen (kg)</label>
                            <input class="form-control @error('weight_kg') is-invalid @enderror" type="number" step="0.1" min="0" id="weight_kg" name="weight_kg" value="{{ old('weight_kg') }}" placeholder="Contoh: 29.5">
                            @error('weight_kg') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div><button class="btn btn-primary" type="submit">Simpan panen</button></div>
                @endif
            </div>
        </form>
    </div>
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
            <h2 class="card-title">Panen bulan ini</h2>
            @foreach ($monthTotals as $row)
                <div class="d-flex justify-content-between py-2 border-bottom"><span>{{ $row['name'] }}</span><strong class="num">{{ fmt_kg($row['kg']) }}</strong></div>
            @endforeach
        </div></div>
    </div>
</div>

<div class="card"><div class="card-body">
    <h2 class="card-title">Riwayat panen</h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Tanggal</th><th>Meja</th><th>Sayur</th><th class="text-end">Bobot</th><th>Dicatat oleh</th></tr></thead>
            <tbody>
                @forelse ($harvests as $h)
                    <tr><td>{{ tgl($h->harvested_at) }}</td><td>{{ $h->productionTable->label() }}</td><td>{{ $h->product->name }}</td><td class="text-end">{{ fmt_kg($h->weight_kg) }}</td><td>{{ $h->user?->name ?? '—' }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada catatan panen.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $harvests->links() }}
</div></div>
@endsection
