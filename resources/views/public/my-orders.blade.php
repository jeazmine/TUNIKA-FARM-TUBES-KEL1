@extends('layouts.public')
@section('title', 'Pesanan Saya')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 d-flex flex-column gap-4">
        @include('partials.flash')
        <h1 class="h2 mb-0">Pesanan Saya</h1>

        <ul class="nav nav-pills gap-1" aria-label="Filter pesanan">
            @foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak/Dibatalkan'] as $key => $label)
                <li class="nav-item">
                    <a class="nav-link {{ $filter === $key ? 'active' : '' }}"
                       href="{{ route('customer.orders', $key === 'semua' ? [] : ['status' => $key]) }}"
                       @if ($filter === $key) aria-current="page" @endif>{{ $label }}</a>
                </li>
            @endforeach
        </ul>

        @forelse ($orders as $order)
            @include('public._my-order-card', ['order' => $order])
        @empty
            <div class="card card-body text-center py-5">
                <p class="text-muted mb-3">Belum ada pesanan</p>
                <div><a class="btn btn-primary" href="{{ route('catalog') }}#pesan">Pesan sayur</a></div>
            </div>
        @endforelse

        {{ $orders->links() }}
    </div>
</div>
@endsection
