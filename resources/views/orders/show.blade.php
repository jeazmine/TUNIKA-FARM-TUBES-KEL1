
@extends('layouts.app')
@section('title', 'Pesanan '.$order->code)

@section('content')
@php($isPdf = $order->payment_proof && str_ends_with(strtolower($order->payment_proof), '.pdf'))
<a class="d-inline-block mb-2" href="{{ route('orders.index') }}">← Kembali ke daftar pesanan</a>
@include('partials.page-head', ['title' => 'Pesanan '.$order->code, 'sub' => 'Dibuat '.tgl($order->created_at, 'j F Y, H.i').' lewat '.ucfirst($order->source)])

<div class="row g-3">
    <div class="col-lg-7 d-flex flex-column gap-3">
        <div class="card"><div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="card-title mb-0">Pembeli</h2>
                @include('partials.status', ['order' => $order])
            </div>
            <dl class="info-grid mb-0">
                <div><dt>Nama</dt><dd>{{ $order->customer->name }}</dd></div>
                <div><dt>WhatsApp</dt><dd class="num">{{ $order->customer->whatsapp }}</dd></div>
                <div><dt>Tanggal kirim</dt><dd>{{ tgl($order->delivery_date, 'l, j F Y') }}</dd></div>
                @if ($order->paid_at)
                    <div><dt>Dibayar</dt><dd>{{ tgl($order->paid_at, 'j F Y') }}</dd></div>
                @endif
                <div class="wide"><dt>Alamat</dt><dd>{{ $order->customer->address }}</dd></div>
                <div>
                    <dt>Jarak kirim</dt>
                    <dd>
                        @if ($order->shipping_distance_km > 0)
                            {{ \App\Services\ShippingService::kmText($order->shipping_distance_km) }}
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div><dt>Sumber jarak</dt><dd>{{ \App\Services\ShippingService::sourceText($order->distance_source) }}</dd></div>
                @if ($order->mapUrl())
                    <div class="wide">
                        <dt>Titik antar</dt>
                        <dd><a href="{{ $order->mapUrl() }}" target="_blank" rel="noopener">Lihat di peta</a></dd>
                    </div>
                @endif
                @if ($order->notes)
                    <div class="wide"><dt>Catatan</dt><dd>{{ $order->notes }}</dd></div>
                @endif
            </dl>
        </div></div>

        <div class="card"><div class="card-body">
            <h2 class="card-title">Rincian</h2>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Sayur</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-end">Harga/kg</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>{{ $item->product->name }}</td>
                                <td class="text-end">{{ fmt_kg($item->qty_kg) }}</td>
                                <td class="text-end">{{ rupiah($item->price_per_kg) }}</td>
                                <td class="text-end">{{ rupiah($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td colspan="3">Subtotal sayur</td>
                            <td class="text-end">{{ rupiah($order->subtotal) }}</td>
                        </tr>
                        <tr>
                            <td colspan="3">Ongkir</td>
                            <td class="text-end">{{ rupiah($order->shipping_fee) }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="fw-bold">Total</td>
                            <td class="text-end fw-bold">{{ rupiah($order->total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-3">
        <section class="card" id="verifikasi" aria-labelledby="proofHead">
            <div class="card-body d-flex flex-column gap-3">
                <h2 class="card-title mb-0" id="proofHead">Bukti transfer</h2>
                @if ($order->payment_proof)
                    @if ($isPdf)
                        <a class="btn btn-outline-secondary align-self-start" href="{{ route('orders.proof', $order) }}" target="_blank" rel="noopener">Buka bukti (PDF)</a>
                    @else
                        <a href="{{ route('orders.proof', $order) }}" target="_blank" rel="noopener" class="proof-thumb" title="Klik untuk membuka ukuran penuh">
                            <img src="{{ route('orders.proof', $order) }}" alt="Bukti transfer {{ $order->code }}" width="240">
                        </a>
                        <div class="small text-muted">Klik gambar untuk membuka ukuran penuh.</div>
                    @endif
                    <div class="small">
                        Masuk {{ tgl($order->payment_submitted_at, 'j F Y, H.i') }}.
                        Cocokkan nominal <strong>{{ rupiah($order->total) }}</strong> dengan mutasi rekening.
                    </div>
                @else
                    <p class="text-muted mb-0">Tidak ada file bukti untuk pesanan ini.</p>
                @endif

                @if ($order->status === 'menunggu_verifikasi')
                    <form method="POST" action="{{ route('orders.payment.verify', $order) }}" data-confirm="Pastikan uang {{ rupiah($order->total) }} dari {{ $order->customer->name }} sudah masuk rekening.">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-primary w-100">Pembayaran benar</button>
                    </form>

                    <form method="POST" action="{{ route('orders.payment.reject', $order) }}" class="d-flex flex-column gap-2 pt-3 border-top" data-confirm="Tolak bukti bayar {{ $order->code }}? Stok akan dikembalikan.">
                        @csrf
                        @method('PATCH')
                        <label class="form-label mb-0" for="reason">Bukti tidak cocok? Tulis alasannya</label>
                        <input class="form-control @error('reason') is-invalid @enderror" id="reason" name="reason" maxlength="200" placeholder="Contoh: nominal kurang Rp 10.000" value="{{ old('reason') }}">
                        @error('reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <button type="submit" class="btn btn-outline-danger">Tolak bukti</button>
                    </form>
                @endif
            </div>
        </section>

        @if (in_array($order->status, ['diproses', 'dikirim']))
            <div class="card">
                <div class="card-body d-flex flex-column gap-3">
                    <h2 class="card-title mb-0">Langkah berikutnya</h2>
                    @include('partials.order-actions', ['order' => $order, 'hideDetail' => true])

                    @if ($order->status === 'diproses')
                        <form method="POST" action="{{ route('orders.cancel', $order) }}" class="d-flex flex-column gap-2 pt-3 border-top" data-confirm="Batalkan {{ $order->code }}? Stok akan dikembalikan.">
                            @csrf
                            @method('PATCH')
                            <label class="form-label mb-0" for="cancelReason">Batalkan pesanan (alasan wajib)</label>
                            <input class="form-control @error('reason') is-invalid @enderror" id="cancelReason" name="reason" maxlength="200" placeholder="Contoh: pembeli minta batal" value="{{ old('reason') }}">
                            @error('reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <button type="submit" class="btn btn-outline-danger">Batalkan pesanan</button>
                        </form>
                    @endif
                </div>
            </div>
        @elseif ($order->isClosed())
            <div class="alert alert-secondary mb-0">
                <strong>{{ $order->statusLabel() }}.</strong>
                Alasan: {{ $order->closeReason() ?? '—' }}
            </div>
        @endif
    </div>
</div>
@endsection
