<span class="badge {{ status_badge($order->status) }}">{{ $order->statusLabel() }}</span>
@unless ($order->isClosed())
    @if ($order->isPaid())
        <span class="badge text-bg-success bg-opacity-75">Lunas</span>
    @elseif ($order->payment_submitted_at)
        <span class="badge badge-sun">Cek pembayaran</span>
    @else
        <span class="badge text-bg-light border">Menunggu pembayaran</span>
    @endif
@endunless
