@extends('layouts.app')
@section('title', 'Jadwal kirim')

@section('content')
@include('partials.page-head', ['title' => 'Jadwal kirim', 'sub' => 'Pesanan yang belum selesai, dikelompokkan per hari kirim'])

@forelse ($groups as $date => $orders)
    @php
        $d = \Illuminate\Support\Carbon::parse($date);
        $totals = $orders->flatMap->items->groupBy(fn ($i) => $i->product->name)->map->sum('qty_kg');
    @endphp
    <section class="card mb-3"><div class="card-body">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <h2 class="h5 mb-0">{{ tgl($d, 'l, j F Y') }}</h2>
            @if ($d->isToday()) <span class="badge text-bg-success">Hari ini</span>
            @elseif ($d->isPast()) <span class="badge text-bg-danger">Terlewat</span> @endif
            <span class="small text-muted">{{ $orders->count() }} pesanan · @foreach ($totals as $name => $kg){{ $name }} {{ fmt_kg($kg) }}@if(!$loop->last) · @endif @endforeach</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 order-table" style="min-width: 820px">
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td class="order-code"><a href="{{ route('orders.show', $order) }}">{{ $order->code }}</a></td>
                            <td>{{ $order->customer->name }}<div class="small text-muted order-items" title="{{ $order->customer->address }}">{{ $order->customer->address }}</div></td>
                            <td><div class="order-items" title="{{ $order->itemsText() }}">{{ $order->itemsText() }}</div></td>
                            <td class="text-nowrap">@include('partials.status', ['order' => $order])</td>
                            <td>@include('partials.order-actions', ['order' => $order])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div></section>
@empty
    <div class="card card-body text-center text-muted">Tidak ada pesanan yang perlu dikirim.</div>
@endforelse
@endsection
