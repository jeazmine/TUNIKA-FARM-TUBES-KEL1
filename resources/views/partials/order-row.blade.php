{{-- Satu baris pesanan untuk tabel dashboard, Pesanan, dan Jadwal Kirim: tinggi seragam, tidak ada teks terpotong di kode. --}}
<tr>
    <td class="order-code"><a href="{{ route('orders.show', $order) }}">{{ $order->code }}</a></td>
    <td class="order-buyer">{{ $order->customer->name }}<div class="small text-muted">{{ ucfirst($order->source) }}</div></td>
    <td class="d-none d-lg-table-cell"><div class="order-items" title="{{ $order->itemsText() }}">{{ $order->itemsText() }}</div></td>
    <td class="text-nowrap">{{ tgl($order->delivery_date) }}</td>
    <td class="text-end text-nowrap">{{ rupiah($order->total) }}</td>
    <td class="text-nowrap">@include('partials.status', ['order' => $order])</td>
    <td>@include('partials.order-actions', ['order' => $order])</td>
</tr>
