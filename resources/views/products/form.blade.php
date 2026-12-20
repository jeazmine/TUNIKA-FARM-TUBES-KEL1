@extends('layouts.app')
@section('title', $product->exists ? 'Ubah produk' : 'Tambah produk')

@section('content')
@include('partials.page-head', ['title' => $product->exists ? 'Ubah produk' : 'Tambah produk'])
<form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="card" enctype="multipart/form-data" novalidate style="max-width: 640px">
    @csrf
    @if ($product->exists) @method('PUT') @endif
    <div class="card-body d-flex flex-column gap-3">
        <div>
            <label class="form-label" for="name">Nama sayur</label>
            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $product->name) }}">
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="form-label" for="image">Foto sayur</label>
            @if ($product->image)
                <div class="mb-2">
                    <img src="{{ asset('storage/'.$product->image) }}" alt="Foto {{ $product->name }}"
                         style="width: 180px; height: 130px; object-fit: cover; border-radius: 12px;">
                </div>
            @endif
            <input class="form-control @error('image') is-invalid @enderror" type="file"
                   id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
            <div class="form-text">Format JPG, PNG, atau WEBP. Maksimal 4 MB. Kosongkan jika tidak ingin mengganti foto.</div>
            @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="row g-3">
            <div class="col-sm-6">
                <label class="form-label" for="price_per_kg">Harga per kg (Rp)</label>
                <input class="form-control @error('price_per_kg') is-invalid @enderror" id="price_per_kg" name="price_per_kg" inputmode="numeric" value="{{ old('price_per_kg', $product->price_per_kg) }}">
                @error('price_per_kg') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="is_active">Tampil di halaman pembeli</label>
                <select class="form-select @error('is_active') is-invalid @enderror" id="is_active" name="is_active">
                    <option value="1" @selected(old('is_active', (int) $product->is_active) == 1)>Ya, dijual</option>
                    <option value="0" @selected(old('is_active', (int) $product->is_active) == 0)>Sembunyikan</option>
                </select>
                @error('is_active') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="stock_kg">Stok saat ini (kg)</label>
                <input class="form-control @error('stock_kg') is-invalid @enderror" type="number" step="0.1" min="0" id="stock_kg" name="stock_kg" value="{{ old('stock_kg', $product->stock_kg) }}">
                <div class="form-text">Untuk koreksi stok setelah cek fisik.</div>
                @error('stock_kg') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="min_stock_kg">Stok minimum (kg)</label>
                <input class="form-control @error('min_stock_kg') is-invalid @enderror" type="number" step="0.1" min="0" id="min_stock_kg" name="min_stock_kg" value="{{ old('min_stock_kg', $product->min_stock_kg) }}">
                @error('min_stock_kg') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
        <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Simpan</button><a class="btn btn-outline-secondary" href="{{ route('products.index') }}">Batal</a></div>
    </div>
</form>
@endsection
