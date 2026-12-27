@extends('layouts.app')
@section('title', 'Pesanan')

@section('content')
@include('partials.page-head', [
    'title' => 'Pesanan',
    'sub' => 'Pesanan yang sudah ada bukti bayarnya',
])

<div class="card"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end mb-3">
        <div class="col-12 col-lg-4">
            <label class="form-label" for="q">Cari</label>
            <input class="form-control" type="search" id="q" name="q" value="{{ $q }}" placeholder="Kode atau nama pembeli">
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label" for="tanggal">Tanggal kirim</label>
            <input class="form-control" type="date" id="tanggal" name="tanggal" value="{{ $deliveryDate }}">
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="semua" @selected($status === 'semua')>Semua</option>
                @foreach (\App\Models\Order::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label" for="urut">Urutkan</label>
            <select class="form-select" id="urut" name="urut">
                <option value="kirim" @selected($sort === 'kirim')>Kirim terdekat</option>
                <option value="kirim_desc" @selected($sort === 'kirim_desc')>Kirim terbaru</option>
                <option value="terbaru" @selected($sort === 'terbaru')>Baru dibuat</option>
                <option value="total" @selected($sort === 'total')>Total terbesar</option>
            </select>
        </div>
        <div class="col-12 col-lg-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Terapkan</button>
            <a class="btn btn-outline-secondary" href="{{ route('orders.index') }}" title="Hapus filter">Reset</a>
        </div>
    </form>

    <p class="small text-muted">{{ $orders->total() }} pesanan</p>
    @if ($orders->isEmpty())
        <p class="text-center text-muted py-4 mb-0">Tidak ada pesanan yang cocok dengan pencarian atau filter.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle order-table" style="min-width: 640px">
                <thead><tr><th>Kode</th><th>Pembeli</th><th class="d-none d-lg-table-cell">Isi pesanan</th><th>Tgl kirim</th><th class="text-end">Total</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        @include('partials.order-row', ['order' => $order])
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    @endif
</div></div>
@endsection
