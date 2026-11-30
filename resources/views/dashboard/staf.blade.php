@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@include('partials.page-head', [
    'title' => 'Pekerjaan hari ini',
    'sub' => tgl(today(), 'l, j F Y').(in_array(today()->dayOfWeekIso, [1, 3, 5]) ? ' · hari kirim' : ''),
    'actions' => '<a class="btn btn-outline-secondary" href="'.route('expenses.index').'">+ Pengeluaran</a><a class="btn btn-primary" href="'.route('harvests.index').'">+ Input panen</a>',
])

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><div class="kpi feature">
        <div class="kpi-label">Menunggu konfirmasi</div>
        <div class="kpi-value">{{ $pending->count() }} pesanan</div>
    </div></div>
    <div class="col-sm-6 col-xl-3"><div class="kpi">
        <div class="kpi-label">Kirim berikutnya</div>
        <div class="kpi-value">{{ $nextDate ? tgl($nextDate, 'j M') : '—' }}</div>
        <div class="small text-muted">{{ $nextDate ? $nextDeliveries->count().' pesanan · '.tgl($nextDate, 'l') : 'Belum ada jadwal' }}</div>
    </div></div>
    <div class="col-sm-6 col-xl-3"><div class="kpi">
        <div class="kpi-label">Meja siap panen</div>
        <div class="kpi-value">{{ $readyTables }} / {{ $totalTables }}</div>
        <div class="small text-muted">Estimasi ± {{ fmt_kg($readyTables * \App\Models\Product::KG_PER_TABLE) }}</div>
    </div></div>
    <div class="col-sm-6 col-xl-3"><div class="kpi {{ $checkCount ? 'attention' : '' }}">
        <div class="kpi-label">Bukti bayar perlu dicek</div>
        <div class="kpi-value">{{ $checkCount }} pesanan</div>
        <div class="small text-muted"><a href="{{ route('orders.index', ['bayar' => 'cek', 'status' => 'semua']) }}">Lihat daftar</a></div>
    </div></div>
</div>

<div class="card mb-3"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="card-title mb-0">Pesanan menunggu konfirmasi</h2>
        <a class="small" href="{{ route('orders.index') }}">Semua pesanan</a>
    </div>
    @if ($pending->isEmpty())
        <p class="text-muted text-center py-4 mb-0">Semua pesanan sudah diproses.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Kode</th><th>Pembeli</th><th>Isi</th><th>Kirim</th><th class="text-end">Total</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($pending as $order)
                        <tr>
                            <td class="fw-bold">{{ $order->code }}</td>
                            <td>{{ $order->customer->name }}<div class="small text-muted">{{ $order->customer->type }} · {{ ucfirst($order->source) }}</div></td>
                            <td>{{ $order->itemsText() }}</td>
                            <td class="text-nowrap">{{ tgl($order->delivery_date) }}</td>
                            <td class="text-end text-nowrap">{{ rupiah($order->total) }}</td>
                            <td>@include('partials.order-actions', ['order' => $order])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div></div>

<div class="row g-3">
    <div class="col-xl-6">@include('partials.stock')</div>
    <div class="col-xl-6">
        <div class="card h-100"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="card-title mb-0">Kirim {{ $nextDate ? tgl($nextDate, 'l, j F') : '' }}</h2>
                <a class="small" href="{{ route('schedule.index') }}">Jadwal lengkap</a>
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($nextDeliveries as $order)
                    <li class="list-group-item px-0 d-flex justify-content-between gap-2">
                        <span>{{ $order->customer->name }}<div class="small text-muted">{{ $order->itemsText() }}</div></span>
                        <span>@include('partials.status', ['order' => $order])</span>
                    </li>
                @empty
                    <li class="list-group-item px-0 text-muted">Belum ada pesanan untuk dikirim.</li>
                @endforelse
            </ul>
        </div></div>
    </div>
</div>
@endsection
