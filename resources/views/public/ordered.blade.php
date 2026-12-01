@extends('layouts.public')
@section('title', 'Pesanan '.$order->code)

@section('content')
<div class="row justify-content-center">
    <div class="col-xl-8 d-flex flex-column gap-4">
        @include('partials.flash')

        <div>
            <div class="eyebrow mb-1" style="color: var(--tf-green)">Bukti bayar kami terima</div>
            <h1 class="h2 mb-1">Pesanan {{ $order->code }}</h1>
            <p class="text-muted mb-0">
                @if ($order->status === 'menunggu_verifikasi') Staf Tunika Farm sedang mencocokkan bukti dengan mutasi rekening. Simpan kode ini untuk memantau status di Cek Pesanan.
                @elseif ($order->isClosed()) Pesanan ini {{ strtolower($order->statusLabel()) }}@if ($order->closeReason()). Alasan: {{ $order->closeReason() }}@endif.
                @else Pembayaran sudah dibenarkan. Sayur dikirim pada {{ tgl($order->delivery_date, 'l, j F Y') }}. @endif
            </p>
        </div>

        <div class="pay-total">
            <div class="label">Kode pesananmu</div>
            <div class="amount">{{ $order->code }}</div>
            <div class="code">{{ rupiah($order->total) }} · kirim {{ tgl($order->delivery_date, 'l, j F Y') }} · <span class="badge badge-sun">{{ $order->statusLabel() }}</span></div>
        </div>

        <div class="row g-4 align-items-start">
            <div class="col-md-7"><div class="card"><div class="card-body">
                <h2 class="h6 mb-3">Isi pesanan</h2>
                <table class="table table-sm mb-0">
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr><td>{{ $item->product->name }}<div class="small text-muted">{{ fmt_kg($item->qty_kg) }} × {{ rupiah($item->price_per_kg) }}</div></td><td class="text-end">{{ rupiah($item->subtotal) }}</td></tr>
                        @endforeach
                        <tr><td class="fw-bold">Total</td><td class="text-end fw-bold">{{ rupiah($order->total) }}</td></tr>
                    </tbody>
                </table>
            </div></div></div>
            <div class="col-md-5"><div class="card"><div class="card-body">
                <h2 class="h6 mb-3">Setelah ini</h2>
                <ol class="pay-steps small mb-0">
                    <li>Staf memverifikasi bukti transfer.</li>
                    <li>Pesanan diproses dan disiapkan.</li>
                    <li>Sayur dikirim pada {{ tgl($order->delivery_date, 'l, j F') }}.</li>
                </ol>
            </div></div></div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="{{ route('track', ['kode' => $order->code]) }}">Cek status pesanan</a>
            <a class="btn btn-outline-secondary" href="{{ route('catalog') }}">Pesan lagi</a>
        </div>
    </div>
</div>
@endsection
