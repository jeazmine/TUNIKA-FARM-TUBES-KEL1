@extends('layouts.public')
@section('title', 'Cek Pesanan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 d-flex flex-column gap-4">
        <div>
            <h1 class="h2 mb-1">Cek status pesanan</h1>
            <p class="text-muted mb-0">Masukkan kode pesanan dan nomor WhatsApp yang kamu pakai saat memesan.</p>
        </div>

        <form method="POST" action="{{ route('track.check') }}" class="card card-body" novalidate>
            @csrf
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label" for="code">Kode pesanan</label>
                    <input class="form-control @error('code') is-invalid @enderror" id="code" name="code" value="{{ old('code', $code) }}" placeholder="Contoh: TF-0026">
                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="whatsapp">Nomor WhatsApp</label>
                    <input class="form-control @error('whatsapp') is-invalid @enderror" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" inputmode="tel" placeholder="08xxxxxxxxxx">
                    @error('whatsapp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="mt-3"><button type="submit" class="btn btn-primary">Cek pesanan</button></div>
        </form>

        @if ($order)
            @php($steps = ['baru' => 'Diterima', 'dikonfirmasi' => 'Dikonfirmasi', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai'])
            @php($index = array_search($order->status, array_keys($steps)))
            <section class="card" aria-live="polite">
                <div class="card-body d-flex flex-column gap-3">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div><div class="eyebrow">Pesanan</div><h2 class="h4 mb-0">{{ $order->code }}</h2></div>
                        <div>@include('partials.status', ['order' => $order])</div>
                    </div>
                    @if ($order->canBePaidOnline())
                        <div class="alert alert-warning mb-0 d-flex flex-wrap align-items-center justify-content-between gap-2" role="status">
                            <span>{{ $order->payment_reject_note ? 'Bukti ditolak: '.$order->payment_reject_note : 'Pesanan ini belum dibayar, jadi belum diproses staf.' }}</span>
                            <a class="btn btn-primary btn-sm" href="{{ route('pay.show', $order->code) }}">{{ $order->payment_reject_note ? 'Kirim ulang bukti' : 'Bayar sekarang' }}</a>
                        </div>
                    @elseif (! $order->isPaid() && ! $order->isClosed())
                        <div class="alert alert-info mb-0" role="status">Bukti bayar sudah diterima dan sedang dicek staf.</div>
                    @endif
                    @if ($order->isClosed())
                        <div class="alert alert-warning mb-0">Pesanan ini {{ strtolower($order->statusLabel()) }}. Pesanan ini tidak diproses lagi.</div>
                    @else
                        <div class="timeline">
                            @foreach ($steps as $key => $label)
                                <div class="step {{ $loop->index <= $index ? 'done' : '' }}">{{ $label }}</div>
                            @endforeach
                        </div>
                    @endif
                    <div class="row g-3 small">
                        <div class="col-sm-6"><div class="eyebrow">Pemesan</div>{{ $order->customer->name }}</div>
                        <div class="col-sm-6"><div class="eyebrow">Tanggal kirim</div>{{ tgl($order->delivery_date, 'l, j F Y') }}</div>
                        <div class="col-12"><div class="eyebrow">Alamat</div>{{ $order->customer->address }}</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead><tr><th>Sayur</th><th class="text-end">Jumlah</th><th class="text-end">Harga/kg</th><th class="text-end">Subtotal</th></tr></thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr><td>{{ $item->product->name }}</td><td class="text-end">{{ fmt_kg($item->qty_kg) }}</td><td class="text-end">{{ rupiah($item->price_per_kg) }}</td><td class="text-end">{{ rupiah($item->subtotal) }}</td></tr>
                                @endforeach
                                <tr><td colspan="3" class="fw-bold">Total</td><td class="text-end fw-bold">{{ rupiah($order->total) }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                    @if ($order->notes) <p class="small text-muted mb-0">Catatan: {{ $order->notes }}</p> @endif
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
