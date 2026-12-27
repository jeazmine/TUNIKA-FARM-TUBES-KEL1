<a class="card text-decoration-none text-reset" href="{{ route('order.status', $order->track_token) }}">
    <div class="card-body d-flex flex-column gap-2">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2 class="h5 mb-0">{{ $order->code }}</h2>
            <div class="d-flex flex-wrap gap-2">
                @if ($c = $order->complaints->first())
                    <span class="badge {{ $c->badge() }}">Komplain: {{ $c->statusLabel() }}</span>
                @endif
                @include('partials.status', ['order' => $order])
            </div>
        </div>
        <div class="small text-muted">
            Dipesan {{ tgl($order->created_at, 'j M Y') }} · Dikirim {{ tgl($order->delivery_date, 'l, j M Y') }}
        </div>
        <div class="small">{{ $order->itemsText() }}</div>
        <div class="fw-bold num">{{ rupiah($order->total) }}</div>
    </div>
</a>
