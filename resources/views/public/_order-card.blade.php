@php($steps = ['menunggu_verifikasi' => 'Menunggu verifikasi', 'diproses' => 'Diproses', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai'])
@php($index = array_search($order->status, array_keys($steps)))
<section class="card" aria-live="polite">
    <div class="card-body d-flex flex-column gap-3">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            <div><div class="eyebrow">Pesanan</div><h2 class="h4 mb-0">{{ $order->code }}</h2></div>
            <div>@include('partials.status', ['order' => $order])</div>
        </div>
        @if ($order->isClosed())
            <div class="alert alert-danger mb-0 d-flex flex-wrap align-items-center justify-content-between gap-2" role="status">
                <span><strong>Pesanan {{ strtolower($order->statusLabel()) }}.</strong>@if ($order->closeReason()) Alasan: {{ $order->closeReason() }}@endif</span>
                <a class="btn btn-primary btn-sm" href="{{ route('catalog') }}#pesan">Pesan lagi</a>
            </div>
        @else
            @if ($order->status === 'menunggu_verifikasi')
                <div class="alert alert-info mb-0" role="status">Bukti bayar sudah diterima dan sedang dicek staf.</div>
            @endif
            <div class="timeline">
                @foreach ($steps as $key => $label)
                    <div class="step {{ $loop->index <= $index ? 'done' : '' }}">{{ $label }}</div>
                @endforeach
            </div>
        @endif
        <div class="row g-3 small">
            <div class="col-sm-6"><div class="eyebrow">Pemesan</div>{{ $order->customer->name }}</div>
            <div class="col-sm-6"><div class="eyebrow">Tanggal kirim</div>{{ tgl($order->delivery_date, 'l, j F Y') }}</div>
            @if ($public ?? false)
                <div class="col-sm-6"><div class="eyebrow">Nomor WhatsApp</div><span class="num">{{ mask_whatsapp($order->customer->whatsapp) }}</span></div>
                <div class="col-sm-6"><div class="eyebrow">Alamat</div>{{ $order->customer->area ? $order->customer->area->district.', '.$order->customer->area->city : '-' }}</div>
            @else
                <div class="col-12"><div class="eyebrow">Alamat</div>{{ $order->customer->address }}</div>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Sayur</th><th class="text-end">Jumlah</th><th class="text-end">Harga/kg</th><th class="text-end">Subtotal</th></tr></thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr><td>{{ $item->product->name }}</td><td class="text-end">{{ fmt_kg($item->qty_kg) }}</td><td class="text-end">{{ rupiah($item->price_per_kg) }}</td><td class="text-end">{{ rupiah($item->subtotal) }}</td></tr>
                    @endforeach
                    <tr><td colspan="3">Subtotal sayur</td><td class="text-end">{{ rupiah($order->subtotal) }}</td></tr>
                    <tr><td colspan="3">Ongkir @if ($order->shipping_distance_km > 0)<span class="small text-muted">({{ \App\Services\ShippingService::kmText($order->shipping_distance_km) }})</span>@endif</td><td class="text-end">{{ rupiah($order->shipping_fee) }}</td></tr>
                    <tr><td colspan="3" class="fw-bold">Total</td><td class="text-end fw-bold">{{ rupiah($order->total) }}</td></tr>
                </tbody>
            </table>
        </div>
        @if ($order->notes) <p class="small text-muted mb-0">Catatan: {{ $order->notes }}</p> @endif
    </div>
</section>
