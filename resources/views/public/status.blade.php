@extends('layouts.public')
@section('title', 'Status pesanan '.$order->code)

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 d-flex flex-column gap-4">
        @include('partials.flash')
        <div>
            <h1 class="h2 mb-1">Status pesanan {{ $order->code }}</h1>
            <a href="{{ route('customer.orders') }}">← Kembali ke Pesanan Saya</a>
        </div>

        @if ($order->status === 'ditolak')
            <form method="POST" action="{{ route('order.resubmit', $order->track_token) }}" enctype="multipart/form-data" class="card" novalidate>
                @csrf
                <div class="card-body d-flex flex-column gap-3">
                    <h2 class="h5 mb-0">Unggah ulang bukti transfer</h2>
                    <p class="mb-0">Bukti sebelumnya belum bisa diterima: {{ $order->payment_reject_note ?: 'tidak sesuai' }}. Unggah bukti yang benar, lalu staf akan mengeceknya lagi.</p>
                    <div>
                        <label class="form-label" for="proof">Bukti transfer</label>
                        <input class="form-control @error('proof') is-invalid @enderror" type="file" id="proof" name="proof" accept="image/jpeg,image/png,application/pdf">
                        @error('proof') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">JPG, PNG, atau PDF. Maksimal 2 MB.</div>
                    </div>
                    <div><button type="submit" class="btn btn-primary">Kirim bukti baru</button></div>
                </div>
            </form>
        @endif

        @include('public._order-card', ['order' => $order, 'public' => true])
        @include('public._complaints')

        <div><a class="btn btn-outline-secondary" href="{{ route('catalog') }}">Pesan lagi</a></div>
    </div>
</div>
@endsection
