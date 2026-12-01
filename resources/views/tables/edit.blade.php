@extends('layouts.app')
@section('title', 'Ubah '.$table->fullLabel())

@section('content')
@include('partials.page-head', ['title' => 'Ubah '.$table->label(), 'sub' => $table->product?->name])

<form method="POST" action="{{ route('tables.update', $table) }}" class="card" novalidate style="max-width: 560px">
    @csrf @method('PUT')
    <div class="card-body d-flex flex-column gap-3">
        <div>
            <label class="form-label" for="status">Status</label>
            <select class="form-select @error('status') is-invalid @enderror" id="status" name="status">
                @foreach (['kosong' => 'Kosong', 'tanam' => 'Tanam'] as $key => $label)
                    <option value="{{ $key }}" @selected(old('status', $table->status === 'kosong' ? 'kosong' : 'tanam') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">Status Siap panen terjadi otomatis setelah {{ \App\Models\ProductionTable::UMUR_PANEN_HARI }} hari.</div>
        </div>
        <div>
            <span class="form-label d-block">Sayur</span>
            <div class="fw-semibold">{{ $table->product?->name }}</div>
            <div class="form-text">Jenis sayur tetap untuk meja ini. @error('product_id') <span class="text-danger">{{ $message }}</span> @enderror</div>
        </div>
        <div>
            <label class="form-label" for="planted_at">Tanggal mulai tanam</label>
            <input class="form-control @error('planted_at') is-invalid @enderror" type="date" id="planted_at" name="planted_at" max="{{ today()->toDateString() }}" value="{{ old('planted_at', $table->planted_at?->toDateString()) }}">
            @error('planted_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">Hari pertama biji ditanam. Sayur siap panen {{ \App\Models\ProductionTable::UMUR_PANEN_HARI }} hari setelahnya. Untuk status Kosong, tanggal diabaikan.</div>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">Simpan</button>
            <a class="btn btn-outline-secondary" href="{{ route('tables.index') }}">Batal</a>
        </div>
    </div>
</form>

@if (auth()->user()->isPemilik())
    <div class="card mt-3" style="max-width: 560px"><div class="card-body">
        <h2 class="card-title">Nonaktifkan meja</h2>
        <p class="small text-muted">Meja yang tidak dipakai disembunyikan dan tidak ikut dihitung. Hanya meja yang kosong yang bisa dinonaktifkan.</p>
        <form method="POST" action="{{ route('tables.deactivate', $table) }}" data-confirm="Nonaktifkan {{ $table->label() }}?">
            @csrf @method('PATCH')
            <button class="btn btn-outline-danger" type="submit">Nonaktifkan {{ $table->label() }}</button>
        </form>
    </div></div>
@endif
@endsection
