@extends('layouts.app')
@section('title', 'Pesanan')

@section('content')
@include('partials.page-head', [
    'title' => 'Pesanan',
    'sub' => 'Pesanan dari website dan WhatsApp, termasuk yang belum dibayar',
    'actions' => '<a class="btn btn-primary" href="'.route('orders.create').'">+ Catat pesanan dari WA</a>',
])

<div class="card"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end mb-3">
        <div class="col-md-4">
            <label class="form-label" for="q">Cari</label>
            <input class="form-control" type="search" id="q" name="q" value="{{ $q }}" placeholder="Kode atau nama pembeli">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="semua" @selected($status === 'semua')>Semua</option>
                @foreach (\App\Models\Order::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="bayar">Pembayaran</label>
            <select class="form-select" id="bayar" name="bayar">
                <option value="semua" @selected($payment === 'semua')>Semua</option>
                <option value="belum" @selected($payment === 'belum')>Menunggu pembayaran</option>
                <option value="cek" @selected($payment === 'cek')>Perlu dicek</option>
                <option value="lunas" @selected($payment === 'lunas')>Lunas</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="urut">Urutkan</label>
            <select class="form-select" id="urut" name="urut">
                <option value="kirim" @selected($sort === 'kirim')>Kirim terdekat</option>
                <option value="kirim_desc" @selected($sort === 'kirim_desc')>Kirim terbaru</option>
                <option value="terbaru" @selected($sort === 'terbaru')>Baru dibuat</option>
                <option value="total" @selected($sort === 'total')>Total terbesar</option>
            </select>
        </div>
        <div class="col-6 col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Terapkan</button>
            <a class="btn btn-outline-secondary" href="{{ route('orders.index') }}" title="Hapus filter">Reset</a>
        </div>
    </form>

    <p class="small text-muted">{{ $orders->total() }} pesanan</p>
    @if ($orders->isEmpty())
        <p class="text-center text-muted py-4 mb-0">Tidak ada pesanan yang cocok dengan pencarian atau filter.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle" style="min-width: 900px">
                <thead><tr><th>Kode</th><th>Pembeli</th><th>Isi pesanan</th><th>Tgl kirim</th><th class="text-end">Total</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td><strong>{{ $order->code }}</strong><div class="small text-muted">{{ ucfirst($order->source) }}</div></td>
                            <td>{{ $order->customer->name }}<div class="small text-muted">{{ $order->customer->type }}</div></td>
                            <td>{{ $order->itemsText() }}</td>
                            <td class="text-nowrap">{{ tgl($order->delivery_date) }}</td>
                            <td class="text-end text-nowrap">{{ rupiah($order->total) }}</td>
                            <td>@include('partials.status', ['order' => $order])</td>
                            <td>@include('partials.order-actions', ['order' => $order])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    @endif
</div></div>
@endsection
