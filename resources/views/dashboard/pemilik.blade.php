@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="admin-welcome mb-4">
    <div>
        <div class="admin-welcome-eyebrow">TUNIKA FARM · SMART HYDROPONIC FARM</div>
        <h1>Selamat datang, {{ auth()->user()->name }}!</h1>
        <p>Pantau aktivitas dan perkembangan bisnis Tunika Farm dari satu tempat.</p>
    </div>
    <div class="admin-welcome-leaf" aria-hidden="true">🌿</div>
</div>
@php
    $diff = $prevIncome ? round(($income - $prevIncome) / $prevIncome * 100) : null;
    $profit = $income - $expense;
    $max = max(1, $weeks->max('value'));
    $soldMax = max(1, $bestSellers->max('qty'));
@endphp
@include('partials.page-head', [
    'title' => 'Ringkasan bisnis',
    'sub' => tgl(today(), 'l, j F Y'),
    'actions' => '<a class="btn btn-outline-secondary" href="'.route('orders.index', ['status' => 'menunggu_verifikasi']).'">'.$checkCount.' perlu diverifikasi</a><a class="btn btn-primary" href="'.route('reports.index').'">Laporan keuangan</a>',
])

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><div class="kpi feature">
        <div class="kpi-label">Omzet {{ tgl(today(), 'F') }}</div>
        <div class="kpi-value">{{ rupiah($income) }}</div>
        <div class="small {{ $diff === null ? 'text-muted' : ($diff >= 0 ? 'text-success' : 'text-danger') }}">
            {{ $diff === null ? 'Dari pesanan yang sudah lunas' : ($diff >= 0 ? '+' : '').$diff.'% dari bulan lalu' }}
        </div>
    </div></div>
    <div class="col-sm-6 col-xl-3"><div class="kpi">
        <div class="kpi-label">Pengeluaran bulan ini</div>
        <div class="kpi-value">{{ rupiah($expense) }}</div>
        <div class="small text-muted">Bibit, nutrisi, listrik, dll.</div>
    </div></div>
    <div class="col-sm-6 col-xl-3"><div class="kpi">
        <div class="kpi-label">Laba bersih</div>
        <div class="kpi-value {{ $profit >= 0 ? 'text-success' : 'text-danger' }}">{{ rupiah($profit) }}</div>
        <div class="small text-muted">Omzet dikurangi pengeluaran</div>
    </div></div>
    <div class="col-sm-6 col-xl-3"><div class="kpi {{ $checkCount ? 'attention' : '' }}">
        <div class="kpi-label">Perlu diverifikasi</div>
        <div class="kpi-value">{{ rupiah($checkTotal) }}</div>
        <div class="small text-muted">{{ $checkCount }} pesanan</div>
    </div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <div class="card h-100"><div class="card-body">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <h2 class="card-title mb-0">Penjualan per minggu</h2>
                <span class="small text-muted">8 minggu terakhir, berdasarkan tanggal kirim</span>
            </div>
            <div class="bar-chart" role="img" aria-label="Grafik batang penjualan mingguan">
                @foreach ($weeks as $w)
                    <div class="bar {{ $w['current'] ? 'current' : '' }}">
                        <span>{{ $w['value'] >= 1000000 ? number_format($w['value'] / 1000000, 1, ',', '.').' jt' : number_format($w['value'] / 1000, 0, ',', '.').' rb' }}</span>
                        <div style="height: {{ round($w['value'] / $max * 160) }}px"></div>
                    </div>
                @endforeach
            </div>
            <div class="bar-labels mt-1">@foreach ($weeks as $w)<span>{{ $w['label'] }}</span>@endforeach</div>
        </div></div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100"><div class="card-body d-flex flex-column gap-3">
            <h2 class="card-title mb-0">Sayur terlaris bulan ini</h2>
            @forelse ($bestSellers as $row)
                <div>
                    <div class="d-flex justify-content-between"><strong>{{ $row->product->name }}</strong><span class="num">{{ fmt_kg($row->qty) }}</span></div>
                    <div class="progress mt-1"><div class="progress-bar" style="width: {{ $row->qty / $soldMax * 100 }}%"></div></div>
                </div>
            @empty
                <p class="text-muted small mb-0">Belum ada penjualan bulan ini.</p>
            @endforelse
            <div class="border-top pt-3">
                <div class="eyebrow mb-2">Pelanggan teratas</div>
                @forelse ($topCustomers as $row)
                    <div class="d-flex justify-content-between py-1"><span>{{ $row->customer->name }}</span><strong class="num">{{ rupiah($row->spent) }}</strong></div>
                @empty
                    <p class="text-muted small mb-0">Belum ada data.</p>
                @endforelse
            </div>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-5">@include('partials.stock')</div>
    <div class="col-xl-7">
        <div class="card h-100"><div class="card-body">
            <h2 class="card-title">Aktivitas terbaru</h2>
            <ul class="list-group list-group-flush">
                @foreach ($logs as $log)
                    <li class="list-group-item px-0 d-flex justify-content-between gap-3">
                        <span><strong>{{ $log->actor }}</strong> · {{ $log->message }}</span>
                        <span class="small text-muted text-nowrap">{{ tgl($log->created_at, 'j M, H.i') }}</span>
                    </li>
                @endforeach
            </ul>
        </div></div>
    </div>
</div>
@endsection
