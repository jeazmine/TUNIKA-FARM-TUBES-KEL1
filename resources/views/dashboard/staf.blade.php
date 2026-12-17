@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="admin-welcome mb-4">
    <div>
        <div class="admin-welcome-eyebrow">TUNIKA FARM · OPERASIONAL</div>
        <h1>Halo, {{ auth()->user()->name }}!</h1>
        <p>Kelola pekerjaan harian, pesanan, stok, dan kegiatan produksi dengan mudah.</p>
    </div>
    <div class="admin-welcome-leaf" aria-hidden="true">🌱</div>
</div>
@include('partials.page-head', [
    'title' => 'Pekerjaan hari ini',
    'sub' => tgl(today(), 'l, j F Y').(in_array(today()->dayOfWeekIso, [1, 3, 5]) ? ' · hari kirim' : ''),
    'actions' => '<a class="btn btn-outline-secondary" href="'.route('expenses.index').'">+ Pengeluaran</a><a class="btn btn-primary" href="'.route('harvests.index').'">+ Input panen</a>',
])

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="kpi feature">
        <div class="kpi-label">Perlu diverifikasi</div>
        <div class="kpi-value">{{ $pending->count() }} pesanan</div>
        <div class="small text-muted"><a class="text-white" href="{{ route('orders.index', ['status' => 'menunggu_verifikasi']) }}">Lihat daftar</a></div>
    </div></div>
    <div class="col-md-4"><div class="kpi">
        <div class="kpi-label">Kirim berikutnya</div>
        <div class="kpi-value">{{ $nextDate ? tgl($nextDate, 'j M') : '—' }}</div>
        <div class="small text-muted">{{ $nextDate ? $nextDeliveries->count().' pesanan · '.tgl($nextDate, 'l') : 'Belum ada jadwal' }}</div>
    </div></div>
    <div class="col-md-4"><div class="kpi">
        <div class="kpi-label">Meja siap panen</div>
        <div class="kpi-value">{{ $readyTables }} / {{ $totalTables }}</div>
        <div class="small text-muted">{{ $tableSummary->map(fn ($r) => $r['name'].' '.$r['ready'].' siap panen')->implode(' · ') }}</div>
        <div class="small text-muted">Estimasi ± {{ $tableSummary->map(fn ($r) => $r['name'].' '.fmt_kg($r['kg']))->implode(' · ') }}</div>
    </div></div>
</div>

<div class="card mb-3"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="card-title mb-0">Pesanan perlu diverifikasi</h2>
        <a class="small" href="{{ route('orders.index') }}">Semua pesanan</a>
    </div>
    @if ($pending->isEmpty())
        <p class="text-muted text-center py-4 mb-0">Tidak ada pesanan yang menunggu verifikasi.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0 order-table">
                <thead><tr><th>Kode</th><th>Pembeli</th><th class="d-none d-lg-table-cell">Isi</th><th>Kirim</th><th class="text-end">Total</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($pending as $order)
                        @include('partials.order-row', ['order' => $order])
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
