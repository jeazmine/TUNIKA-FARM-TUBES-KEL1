@extends('layouts.app')
@section('title', 'Pesanan '.$order->code)

@section('content')
<a class="small d-inline-block mb-2" href="{{ route('orders.index') }}">← Kembali ke daftar pesanan</a>
@include('partials.page-head', ['title' => 'Pesanan '.$order->code, 'sub' => 'Dibuat '.tgl($order->created_at, 'j F Y, H.i').' lewat '.ucfirst($order->source)])

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card"><div class="card-body">
            <div class="mb-3">@include('partials.status', ['order' => $order])</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Sayur</th><th class="text-end">Jumlah</th><th class="text-end">Harga/kg</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr><td>{{ $item->product->name }}</td><td class="text-end">{{ fmt_kg($item->qty_kg) }}</td><td class="text-end">{{ rupiah($item->price_per_kg) }}</td><td class="text-end">{{ rupiah($item->subtotal) }}</td></tr>
                        @endforeach
                        <tr><td colspan="3" class="fw-bold">Total</td><td class="text-end fw-bold">{{ rupiah($order->total) }}</td></tr>
                    </tbody>
                </table>
            </div>
            @if ($order->notes) <div class="alert alert-light border mb-3">Catatan: {{ $order->notes }}</div> @endif
            @if (! $order->isPaid() && ! $order->isClosed())
                <section class="border rounded-3 p-3 mb-3" style="background: var(--tf-sun-soft)" aria-labelledby="payHead">
                    <h2 class="h6" id="payHead">{{ $order->payment_submitted_at ? 'Pembayaran perlu dicek' : 'Belum dibayar' }}</h2>
                    @if ($order->payment_proof)
                        @php($isPdf = str_ends_with(strtolower($order->payment_proof), '.pdf'))
                        <p class="small mb-2">Bukti masuk {{ tgl($order->payment_submitted_at, 'j F Y, H.i') }}. Cocokkan nominal {{ rupiah($order->total) }} dengan mutasi rekening.</p>
                        @if ($isPdf)
                            <a class="btn btn-sm btn-outline-secondary mb-2" href="{{ route('orders.proof', $order) }}" target="_blank" rel="noopener">Buka bukti (PDF)</a>
                        @else
                            <a href="{{ route('orders.proof', $order) }}" target="_blank" rel="noopener"><img src="{{ route('orders.proof', $order) }}" alt="Bukti transfer {{ $order->code }}" class="img-fluid rounded-3 mb-2" style="max-height: 320px"></a>
                        @endif
                    @else
                        <p class="small mb-2">Belum ada bukti bayar. Pembeli belum membayar, atau membayar langsung (misalnya lewat WhatsApp). Tandai lunas setelah uang diterima.</p>
                    @endif
                    @if ($order->payment_submitted_at)
                    <form method="POST" action="{{ route('orders.payment.reject', $order) }}" class="d-flex flex-wrap gap-2 align-items-start" data-confirm="Tolak bukti bayar {{ $order->code }}? Pesanan kembali ke Menunggu pembayaran sampai pembeli mengirim ulang.">
                        @csrf @method('PATCH')
                        <div class="flex-grow-1" style="min-width: 220px">
                            <label class="form-label small mb-1" for="reason">Alasan jika ditolak</label>
                            <input class="form-control @error('reason') is-invalid @enderror" id="reason" name="reason" maxlength="200" placeholder="Contoh: nominal kurang Rp 10.000" value="{{ old('reason') }}">
                            @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <button type="submit" class="btn btn-outline-danger align-self-end">Tolak bukti</button>
                    </form>
                    @endif
                </section>
            @endif
            <div class="d-flex justify-content-start">@include('partials.order-actions', ['order' => $order, 'hideDetail' => true])</div>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card"><div class="card-body d-flex flex-column gap-2">
            <div><div class="eyebrow">Pembeli</div>{{ $order->customer->name }} · {{ $order->customer->type }}</div>
            <div><div class="eyebrow">WhatsApp</div><span class="num">{{ $order->customer->whatsapp }}</span></div>
            <div><div class="eyebrow">Alamat</div>{{ $order->customer->address }}</div>
            <div><div class="eyebrow">Tanggal kirim</div>{{ tgl($order->delivery_date, 'l, j F Y') }}</div>
            @if ($order->paid_at) <div><div class="eyebrow">Dibayar</div>{{ tgl($order->paid_at, 'j F Y') }}</div> @endif
        </div></div>
    </div>
</div>
@endsection
