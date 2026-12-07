<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan Tunika Farm</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #16201A; }
        h1 { font-size: 16px; margin: 0 0 2px; color: #2E7A4D; }
        h2 { font-size: 12px; margin: 16px 0 6px; }
        .muted { color: #4E5E53; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #2E7A4D; color: #fff; text-align: left; padding: 5px; font-size: 9px; }
        td { padding: 4px 5px; border-bottom: 1px solid #D6DED6; }
        .r { text-align: right; }
        .summary td { font-size: 11px; padding: 6px; }
        .total td { font-weight: bold; border-top: 1.5px solid #16201A; }
    </style>
</head>
<body>
    <h1>Laporan Keuangan Tunika Farm</h1>
    <div class="muted">Periode {{ tgl($from, 'j F Y') }} – {{ tgl($to, 'j F Y') }} · dicetak {{ tgl(now(), 'j F Y, H.i') }} oleh {{ auth()->user()->name }}</div>

    <h2>Ringkasan</h2>
    <table class="summary">
        <tr><td>Penjualan sayur</td><td class="r">{{ rupiah($goodsIncome) }}</td></tr>
        <tr><td>Ongkir</td><td class="r">{{ rupiah($shippingIncome) }}</td></tr>
        <tr><td>Pemasukan ({{ $paidCount }} pesanan lunas)</td><td class="r">{{ rupiah($income) }}</td></tr>
        <tr><td>Pengeluaran</td><td class="r">{{ rupiah($expense) }}</td></tr>
        <tr class="total"><td>Laba bersih</td><td class="r">{{ rupiah($profit) }}</td></tr>
        <tr><td>Rata-rata per pesanan</td><td class="r">{{ $paidCount ? rupiah(round($income / $paidCount)) : '-' }}</td></tr>
    </table>

    <h2>Rekap harian</h2>
    <table>
        <thead><tr><th>Tanggal</th><th class="r">Pemasukan</th><th class="r">Pengeluaran</th><th class="r">Selisih</th></tr></thead>
        <tbody>
            @forelse ($daily as $date => $d)
                <tr><td>{{ tgl($date) }}</td><td class="r">{{ rupiah($d['in']) }}</td><td class="r">{{ rupiah($d['out']) }}</td><td class="r">{{ rupiah($d['in'] - $d['out']) }}</td></tr>
            @empty
                <tr><td colspan="4">Tidak ada transaksi di periode ini.</td></tr>
            @endforelse
            @if ($daily->isNotEmpty())
                <tr class="total"><td>Total</td><td class="r">{{ rupiah($income) }}</td><td class="r">{{ rupiah($expense) }}</td><td class="r">{{ rupiah($profit) }}</td></tr>
            @endif
        </tbody>
    </table>

    <h2>Pengeluaran per kategori</h2>
    <table>
        <thead><tr><th>Kategori</th><th class="r">Jumlah</th></tr></thead>
        <tbody>
            @forelse ($byCategory as $cat => $amount)
                <tr><td>{{ $cat }}</td><td class="r">{{ rupiah($amount) }}</td></tr>
            @empty
                <tr><td colspan="2">Tidak ada pengeluaran.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Detail transaksi</h2>
    <table>
        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Kategori</th><th>Keterangan</th><th class="r">Jumlah</th></tr></thead>
        <tbody>
            @forelse ($transactions as $t)
                <tr><td>{{ tgl($t['date']) }}</td><td>{{ $t['type'] }}</td><td>{{ $t['category'] }}</td><td>{{ $t['description'] }}</td><td class="r">{{ rupiah($t['amount']) }}</td></tr>
            @empty
                <tr><td colspan="5">Tidak ada transaksi.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
