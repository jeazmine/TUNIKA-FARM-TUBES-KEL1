
@extends('layouts.public')

@section('title', 'Akun Saya')

@section('content')
<div class="py-4">

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h3 class="fw-bold mb-1">Halo, {{ $customer->name }}!</h3>
                    <p class="text-muted mb-0">
                        Selamat datang di akun pelanggan Tunika Farm.
                    </p>
                </div>

                <form action="{{ route('customer.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger">
                        Keluar
                    </button>
                </form>
            </div>

            <hr>

            <h5 class="fw-bold mb-3">Informasi Akun</h5>

            <div class="mb-2">
                <span class="text-muted">Nama:</span>
                <strong>{{ $customer->name }}</strong>
            </div>

            <div class="mb-2">
                <span class="text-muted">WhatsApp:</span>
                <strong>{{ $customer->whatsapp }}</strong>
            </div>

            <div class="mb-2">
                <span class="text-muted">Alamat:</span>
                <strong>{{ $customer->address ?: '-' }}</strong>
            </div>

            <a href="{{ route('catalog') }}"
               class="btn btn-success mt-3">
                Mulai Belanja
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-3">Riwayat Pesanan</h4>

            @forelse ($orders as $order)
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <strong>Pesanan #{{ $order->getKey() }}</strong>

                        <span class="badge bg-secondary">
                            {{ $order->status ?? 'Diproses' }}
                        </span>
                    </div>

                    <small class="text-muted">
                        {{ $order->created_at?->format('d M Y, H:i') }}
                    </small>

                    @if ($order->getAttribute('total') !== null)
                        <div class="mt-2 fw-semibold">
                            Rp{{ number_format($order->total, 0, ',', '.') }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="text-center py-4">
                    <p class="text-muted mb-2">
                        Kamu belum memiliki riwayat pesanan.
                    </p>
                    <a href="{{ route('catalog') }}" class="btn btn-success">
                        Pesan Sekarang
                    </a>
                </div>
            @endforelse

            <div class="mt-3">
                {{ $orders->links() }}
            </div>
        </div>
    </div>

</div>
@endsection
