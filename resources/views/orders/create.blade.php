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
                    @php
                        $hasLocation = $customer->latitude !== null && $customer->longitude !== null;
                    @endphp
                    <option
                        value="{{ $customer->id }}"
                        data-fee="{{ $quotes[$customer->id]['fee'] ?? '' }}"
                        data-error="{{ $quotes[$customer->id]['error'] ?? ($hasLocation ? '' : 'Lokasi pelanggan belum ditandai. Silakan lengkapi lokasi melalui menu Pelanggan.') }}"
                        @selected(old('customer_id') == $customer->id)
                    >
                        {{ $customer->name }} · {{ $hasLocation ? 'Lokasi tersimpan' : 'Lokasi belum ditandai' }}
                    </option>
                @endforeach
            </select>
            @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">Pelanggan baru? <a href="{{ route('customers.create') }}">Tambahkan dulu</a>.</div>
        </div>

        <div class="row g-3">
            @foreach ($products as $product)
                <div class="col-sm-6">
                    <label class="form-label" for="qty-{{ $product->id }}">{{ $product->name }} (kg)</label>
                    <input type="number" class="form-control @error('qty.'.$product->id) is-invalid @enderror" id="qty-{{ $product->id }}" data-price="{{ $product->price_per_kg }}" name="qty[{{ $product->id }}]" value="{{ old('qty.'.$product->id, 0) }}" min="0" step="0.1" inputmode="decimal">
                    <div class="form-text">Stok {{ fmt_kg($product->stock_kg) }} · {{ rupiah($product->price_per_kg) }}/kg</div>
                    @error('qty.'.$product->id) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            @endforeach
        </div>

        <div class="form-text mt-0">Minimal 1 kg per jenis sayur.</div>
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

        <dl class="order-costs mb-0 border-top pt-2" aria-live="polite">
            <div><dt>Subtotal sayur</dt><dd class="num" id="waSubtotal">Rp 0</dd></div>
            <div><dt>Ongkir (berdasarkan jarak lokasi)</dt><dd class="num" id="waFee">Pilih pelanggan</dd></div>
            <div class="fw-bold"><dt class="fw-bold">Total yang harus ditransfer</dt><dd class="num" id="waTotal">—</dd></div>
        </dl>

        <div class="alert alert-danger small mb-0 d-none" id="waError" role="alert"></div>

        <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">Simpan pesanan</button>
            <a class="btn btn-outline-secondary" href="{{ route('orders.index') }}">Batal</a>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    (function () {
        const customer = document.getElementById('customer_id');
        const inputs = [...document.querySelectorAll('[data-price]')];
        const rupiah = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

        function update() {
            const goods = inputs.reduce(
                (s, i) => s + Math.round((parseFloat(i.value) || 0) * i.dataset.price),
                0
            );

            const picked = customer.selectedOptions[0];
            const error = picked?.dataset.error || '';
            const fee = picked?.dataset.fee && !error
                ? Number(picked.dataset.fee)
                : null;

            document.getElementById('waSubtotal').textContent = rupiah(goods);
            document.getElementById('waFee').textContent =
                fee !== null ? rupiah(fee) : (customer.value ? '—' : 'Pilih pelanggan');

            document.getElementById('waTotal').textContent =
                fee !== null ? rupiah(goods + fee) : '—';

            const box = document.getElementById('waError');
            box.textContent = error;
            box.classList.toggle('d-none', !error);
        }

        customer.addEventListener('change', update);
        inputs.forEach(i => i.addEventListener('input', update));
        update();
    })();
</script>
@endpush
