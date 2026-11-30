{{-- Tombol aksi sesuai status pesanan --}}
<div class="d-flex flex-wrap gap-1 justify-content-end">
    @if (!($hideDetail ?? false))
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('orders.show', $order) }}">Detail</a>
    @endif
    @foreach ($order->allowedNextStatuses() as $next)
        @php
            $label = ['dikonfirmasi' => 'Konfirmasi', 'ditolak' => 'Tolak', 'dikirim' => 'Kirim', 'dibatalkan' => 'Batalkan', 'selesai' => 'Selesai'][$next];
            $danger = in_array($next, ['ditolak', 'dibatalkan']);
            $confirm = $next === 'ditolak' ? "Tolak pesanan {$order->code}?" : ($next === 'dibatalkan' ? "Batalkan {$order->code}? Stok akan dikembalikan." : null);
        @endphp
        <form method="POST" action="{{ route('orders.status', $order) }}" @if($confirm) data-confirm="{{ $confirm }}" @endif>
            @csrf @method('PATCH')
            <input type="hidden" name="status" value="{{ $next }}">
            <button type="submit" class="btn btn-sm {{ $danger ? 'btn-outline-danger' : 'btn-primary' }}">{{ $label }}</button>
        </form>
    @endforeach
    @if (! $order->isPaid() && ! $order->isClosed())
        <form method="POST" action="{{ route('orders.payment.verify', $order) }}" data-confirm="Pastikan uang {{ rupiah($order->total) }} dari {{ $order->customer->name }} sudah masuk rekening.">
            @csrf @method('PATCH')
            <button type="submit" class="btn btn-sm btn-outline-primary">{{ $order->payment_submitted_at ? 'Benarkan pembayaran' : 'Tandai lunas' }}</button>
        </form>
    @endif
</div>
