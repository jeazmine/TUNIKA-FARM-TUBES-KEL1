@extends('layouts.app')
@section('title', 'Ubah '.$table->label())

@section('content')
@include('partials.page-head', ['title' => 'Ubah '.$table->label()])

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
            <label class="form-label" for="product_id">Sayur</label>
            <select class="form-select @error('product_id') is-invalid @enderror" id="product_id" name="product_id">
                <option value="">—</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected(old('product_id', $table->product_id) == $product->id)>{{ $product->name }}</option>
                @endforeach
            </select>
            @error('product_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="form-label" for="planted_at">Tanggal mulai tanam</label>
            <input class="form-control @error('planted_at') is-invalid @enderror" type="date" id="planted_at" name="planted_at" max="{{ today()->toDateString() }}" value="{{ old('planted_at', $table->planted_at?->toDateString()) }}">
            @error('planted_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">Hari pertama biji ditanam. Sayur siap panen {{ \App\Models\ProductionTable::UMUR_PANEN_HARI }} hari setelahnya. Untuk status Kosong, sayur dan tanggal diabaikan.</div>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">Simpan</button>
            <a class="btn btn-outline-secondary" href="{{ route('tables.index') }}">Batal</a>
        </div>
    </div>
</form>
@endsection
