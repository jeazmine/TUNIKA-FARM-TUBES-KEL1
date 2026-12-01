@extends('layouts.app')
@section('title', 'Catat pesanan')

@section('content')
@include('partials.page-head', ['title' => 'Catat pesanan dari WhatsApp', 'sub' => 'Pembayaran diterima lewat contact person, jadi bukti transfer wajib diunggah'])

<form method="POST" action="{{ route('orders.store') }}" class="card" enctype="multipart/form-data" novalidate style="max-width: 760px">
    @csrf
    <div class="card-body d-flex flex-column gap-3">
        <div>
            <label class="form-label" for="customer_id">Pelanggan</label>
            <select class="form-select @error('customer_id') is-invalid @enderror" id="customer_id" name="customer_id">
                <option value="">Pilih pelanggan…</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }} ({{ $customer->type }}) · {{ $customer->area ? $customer->area->label().', '.$customer->area->distanceText().', min. '.$customer->area->minKg().' kg' : 'area belum diisi' }}</option>
                @endforeach
            </select>
            @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">Pelanggan baru? <a href="{{ route('customers.create') }}">Tambahkan dulu</a>.</div>
        </div>
        <div class="row g-3">
            @foreach ($products as $product)
                <div class="col-sm-6">
                    <label class="form-label" for="qty-{{ $product->id }}">{{ $product->name }} (kg)</label>
                    <input type="number" class="form-control @error('qty.'.$product->id) is-invalid @enderror" id="qty-{{ $product->id }}" name="qty[{{ $product->id }}]" value="{{ old('qty.'.$product->id, 0) }}" min="0" step="0.1" inputmode="decimal">
                    <div class="form-text">Stok {{ fmt_kg($product->stock_kg) }} · {{ rupiah($product->price_per_kg) }}/kg</div>
                    @error('qty.'.$product->id) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            @endforeach
        </div>
        <div class="form-text mt-0">Minimal dihitung dari total kg semua sayur, sesuai jarak area pelanggan.</div>
        @error('qty') <div class="text-danger small">{{ $message }}</div> @enderror
        <div>
            <label class="form-label" for="delivery_date">Tanggal kirim</label>
            <select class="form-select @error('delivery_date') is-invalid @enderror" id="delivery_date" name="delivery_date">
                <option value="">Pilih hari kirim…</option>
                @foreach ($deliveryDates as $date)
                    <option value="{{ $date }}" @selected(old('delivery_date') === $date)>{{ tgl($date, 'l, j F Y') }}</option>
                @endforeach
            </select>
            @error('delivery_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="form-label" for="notes">Catatan</label>
            <input class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" value="{{ old('notes') }}" maxlength="200">
            @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="form-label" for="proof">Bukti transfer</label>
            <input class="form-control @error('proof') is-invalid @enderror" type="file" id="proof" name="proof" accept="image/jpeg,image/png,application/pdf">
            @error('proof') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">JPG, PNG, atau PDF, maksimal 2 MB. Pesanan langsung berstatus Diproses (lunas).</div>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">Simpan pesanan</button>
            <a class="btn btn-outline-secondary" href="{{ route('orders.index') }}">Batal</a>
        </div>
    </div>
</form>
@endsection
