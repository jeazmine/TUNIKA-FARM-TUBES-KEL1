@extends('layouts.app')
@section('title', 'Tambah meja')

@section('content')
@include('partials.page-head', ['title' => 'Tambah meja', 'sub' => 'Meja produksi'])

<form method="POST" action="{{ route('tables.store') }}" class="card" novalidate style="max-width: 560px">
    @csrf
    <div class="card-body d-flex flex-column gap-3">
        <div>
            <label class="form-label" for="product_id">Sayur</label>
            <select class="form-select @error('product_id') is-invalid @enderror" id="product_id" name="product_id" required>
                <option value="">Pilih sayur…</option>
                @foreach ($choices as $c)
                    <option value="{{ $c['product']->id }}" @selected((string) old('product_id', $selected === $c['key'] ? $c['product']->id : '') === (string) $c['product']->id)>{{ $c['product']->name }}</option>
                @endforeach
            </select>
            @error('product_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">Meja hanya bisa ditanami sayur yang dipilih di sini.</div>
        </div>
        <div>
            <label class="form-label" for="jumlah">Jumlah meja</label>
            <input class="form-control @error('jumlah') is-invalid @enderror" type="number" min="1" max="20" step="1" id="jumlah" name="jumlah" value="{{ old('jumlah', 1) }}" required>
            @error('jumlah') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">1 sampai 20. Nomor meja otomatis melanjutkan nomor terakhir sayur itu.</div>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">Tambah meja</button>
            <a class="btn btn-outline-secondary" href="{{ route('tables.index', array_filter(['sayur' => $selected])) }}">Batal</a>
        </div>
    </div>
</form>
@endsection
