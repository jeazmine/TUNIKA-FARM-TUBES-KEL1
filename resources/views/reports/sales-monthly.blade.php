@extends('layouts.app')
@section('title', 'Laporan penjualan bulanan')

@section('content')
@php
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp
@include('partials.page-head', [
    'title' => 'Laporan penjualan bulanan',
    'sub' => 'Pesanan lunas yang tidak ditolak atau dibatalkan, dihitung berdasarkan tanggal pembayaran',
])

<form method="GET" class="card mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-sm-5 col-lg-3">
                <label class="form-label" for="bulan">Bulan</label>
                <select class="form-select" id="bulan" name="bulan">
                    @foreach ($months as $number => $label)
                        <option value="{{ $number }}" @selected($month === $number)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-4 col-lg-2">
                <label class="form-label" for="tahun">Tahun</label>
                <select class="form-select" id="tahun" name="tahun">
                    @foreach ($years as $availableYear)
                        <option value="{{ $availableYear }}" @selected($year === $availableYear)>{{ $availableYear }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-3 col-lg-2">
                <button class="btn btn-primary" type="submit">Tampilkan</button>
            </div>
        </div>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-sm-6">
        <div class="kpi">
            <div class="kpi-label">Transaksi berhasil</div>
            <div class="kpi-value">{{ number_format($transactionCount, 0, ',', '.') }}</div>
            <div class="small text-muted">{{ $months[$month] }} {{ $year }}</div>
        </div>
    </div>
    <div class="col-sm-6">
        <div class="kpi">
            <div class="kpi-label">Pendapatan penjualan</div>
            <div class="kpi-value text-success">{{ rupiah($revenue) }}</div>
            <div class="small text-muted">Berdasarkan pembayaran yang diterima bulan tersebut</div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="card-title">Rekap penjualan per tanggal</h2>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Tanggal pembayaran</th><th class="text-end">Transaksi</th><th class="text-end">Total penjualan</th></tr></thead>
                <tbody>
                    @forelse ($daily as $date => $summary)
                        <tr>
                            <td>{{ tgl($date) }}</td>
                            <td class="text-end">{{ number_format($summary['count'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ rupiah($summary['total']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">Tidak ada penjualan berhasil pada bulan ini.</td></tr>
                    @endforelse
                    @if ($daily->isNotEmpty())
                        <tr class="fw-bold"><td>Total bulan ini</td><td class="text-end">{{ number_format($transactionCount, 0, ',', '.') }}</td><td class="text-end">{{ rupiah($revenue) }}</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="card-title">Rincian transaksi penjualan</h2>
        <div class="table-responsive">
            <table class="table align-middle" style="min-width: 580px">
                <thead><tr><th>Kode pesanan</th><th>Tanggal pembayaran</th><th class="text-end">Total transaksi</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>{{ $order->code }}</td>
                            <td class="text-nowrap">{{ tgl($order->paid_at) }}</td>
                            <td class="text-end text-nowrap">{{ rupiah($order->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">Tidak ada transaksi yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
