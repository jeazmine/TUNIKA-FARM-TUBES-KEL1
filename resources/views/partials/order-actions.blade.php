{{-- Satu tombol utama sesuai status + Detail. Tolak dan batalkan ada di halaman detail. --}}
<div class="order-actions">
    @if ($order->status === 'menunggu_verifikasi')
        <a class="btn btn-sm btn-primary btn-act" href="{{ route('orders.show', $order) }}#verifikasi">Verifikasi</a>
    @elseif (in_array($order->status, ['diproses', 'dikirim']))
        @php($next = $order->status === 'diproses' ? 'dikirim' : 'selesai')
        <form method="POST" action="{{ route('orders.status', $order) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="status" value="{{ $next }}">
            <button type="submit" class="btn btn-sm btn-primary btn-act">{{ $next === 'dikirim' ? 'Kirim' : 'Selesai' }}</button>
        </form>
    @endif
    @if (!($hideDetail ?? false))
        <a class="btn btn-sm btn-outline-secondary btn-act" href="{{ route('orders.show', $order) }}">Detail</a>
    @endif
</div>
