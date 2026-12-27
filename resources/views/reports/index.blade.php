@extends('layouts.app')
@section('title', 'Laporan keuangan')

@section('content')
@php($query = ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()])
@include('partials.page-head', [
    'title' => 'Laporan keuangan',
    'sub' => 'Pemasukan dihitung dari pesanan yang sudah lunas, per tanggal bayar',
    'actions' => '<a class="btn btn-outline-secondary" href="'.route('reports.csv', $query).'">Export CSV</a><a class="btn btn-primary" href="'.route('reports.pdf', $query).'">Export PDF</a>',
])

<form method="GET" class="card mb-3" novalidate><div class="card-body">
    <div class="row g-2 align-items-end">
        <div class="col-sm-6 col-lg-3">
            <label class="form-label" for="dari">Dari tanggal</label>
            <input class="form-control @error('dari') is-invalid @enderror" type="date" id="dari" name="dari" value="{{ $from->toDateString() }}">
        </div>
        <div class="col-sm-6 col-lg-3">
            <label class="form-label" for="sampai">Sampai tanggal</label>
            <input class="form-control @error('sampai') is-invalid @enderror" type="date" id="sampai" name="sampai" value="{{ $to->toDateString() }}">
            @error('sampai') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-lg-6 d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="submit">Tampilkan</button>
            <a class="btn btn-outline-secondary" href="{{ route('reports.index') }}">Bulan ini</a>
            <a class="btn btn-outline-secondary" href="{{ route('reports.index', ['dari' => today()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'sampai' => today()->subMonthNoOverflow()->endOfMonth()->toDateString()]) }}">Bulan lalu</a>
            <a class="btn btn-outline-secondary" href="{{ route('reports.index', ['dari' => today()->subDays(29)->toDateString(), 'sampai' => today()->toDateString()]) }}">30 hari</a>
        </div>
    </div>
    <p class="small text-muted mt-2 mb-0">Periode: {{ tgl($from, 'j F Y') }} – {{ tgl($to, 'j F Y') }}</p>
</div></form>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><div class="kpi"><div class="kpi-label">Pemasukan</div><div class="kpi-value text-success">{{ rupiah($income) }}</div><div class="small text-muted">{{ $paidCount }} pesanan lunas</div><div class="small">Penjualan sayur <strong class="num">{{ rupiah($goodsIncome) }}</strong></div><div class="small">Ongkir <strong class="num">{{ rupiah($shippingIncome) }}</strong></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="kpi"><div class="kpi-label">Pengeluaran</div><div class="kpi-value">{{ rupiah($expense) }}</div><div class="small text-muted">{{ $byCategory->count() }} kategori</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="kpi"><div class="kpi-label">Laba bersih</div><div class="kpi-value {{ $profit >= 0 ? 'text-success' : 'text-danger' }}">{{ rupiah($profit) }}</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="kpi"><div class="kpi-label">Rata-rata per pesanan</div><div class="kpi-value">{{ $paidCount ? rupiah(round($income / $paidCount)) : '-' }}</div><div class="small text-muted">Dari {{ $paidCount }} pesanan lunas</div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <div class="card h-100"><div class="card-body">
            <h2 class="card-title">Rekap harian</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Tanggal</th><th class="text-end">Pemasukan</th><th class="text-end">Pengeluaran</th><th class="text-end">Selisih</th></tr></thead>
                    <tbody>
                        @forelse ($daily as $date => $d)
                            <tr>
                                <td>{{ tgl($date) }}</td>
                                <td class="text-end">{{ $d['in'] ? rupiah($d['in']) : '—' }}</td>
                                <td class="text-end">{{ $d['out'] ? rupiah($d['out']) : '—' }}</td>
                                <td class="text-end {{ $d['in'] - $d['out'] >= 0 ? 'text-success' : 'text-danger' }}">{{ rupiah($d['in'] - $d['out']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Tidak ada transaksi di periode ini.</td></tr>
                        @endforelse
                        @if ($daily->isNotEmpty())
                            <tr class="fw-bold"><td>Total</td><td class="text-end">{{ rupiah($income) }}</td><td class="text-end">{{ rupiah($expense) }}</td><td class="text-end">{{ rupiah($profit) }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100"><div class="card-body d-flex flex-column gap-3">
            <h2 class="card-title mb-0">Pengeluaran per kategori</h2>
            @forelse ($byCategory as $cat => $amount)
                <div>
                    <div class="d-flex justify-content-between"><span>{{ $cat }}</span><strong class="num">{{ rupiah($amount) }}</strong></div>
                    <div class="progress mt-1"><div class="progress-bar" style="width: {{ $amount / max($expense, 1) * 100 }}%"></div></div>
                </div>
            @empty
                <p class="text-muted small mb-0">Tidak ada pengeluaran.</p>
            @endforelse
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12">
        <div class="card"><div class="card-body">
            <h2 class="card-title">Rincian pemasukan · {{ $paidCount }} pesanan lunas</h2>
            <div class="table-responsive">
                <table class="table align-middle" style="min-width: 620px">
                    <thead><tr><th>Tanggal bayar</th><th>Kode pesanan</th><th>Pelanggan</th><th class="text-end">Jumlah</th></tr></thead>
                    <tbody>
                        @forelse ($incomeDetails as $detail)
                            <tr>
                                <td class="text-nowrap">{{ tgl($detail['date']) }}</td>
                                <td>{{ $detail['code'] }}</td>
                                <td>{{ $detail['customer'] }}</td>
                                <td class="text-end text-nowrap">{{ rupiah($detail['amount']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Tidak ada pemasukan di periode ini.</td></tr>
                        @endforelse
                        @if ($incomeDetails->isNotEmpty())
                            <tr class="fw-bold"><td colspan="3">Total pemasukan</td><td class="text-end">{{ rupiah($income) }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
    <div class="col-12">
        <div class="card"><div class="card-body">
            <h2 class="card-title">Rincian pengeluaran · {{ $expenseDetails->count() }} catatan</h2>
            <div class="table-responsive">
                <table class="table align-middle" style="min-width: 720px">
                    <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Oleh</th><th class="text-end">Jumlah</th></tr></thead>
                    <tbody>
                        @forelse ($expenseDetails as $detail)
                            <tr>
                                <td class="text-nowrap">{{ tgl($detail->spent_at) }}</td>
                                <td>{{ $detail->category }}</td>
                                <td>{{ $detail->description }}</td>
                                <td>{{ $detail->user?->name ?? '—' }}</td>
                                <td class="text-end text-nowrap">{{ rupiah($detail->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada pengeluaran di periode ini.</td></tr>
                        @endforelse
                        @if ($expenseDetails->isNotEmpty())
                            <tr class="fw-bold"><td colspan="4">Total pengeluaran</td><td class="text-end">{{ rupiah($expense) }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
@endsection
