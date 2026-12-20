@extends('layouts.public')

@section('title', $product->name)

@section('content')
<section class="container py-5" style="max-width: 980px;">
    <a href="{{ route('catalog') }}" class="text-success text-decoration-none fw-semibold">
        ← Kembali ke katalog
    </a>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mt-3">
        <div class="row g-0">
            <div class="col-md-5">
                <div class="product-visual h-100 d-flex align-items-center justify-content-center"
                     style="min-height: 300px; overflow: hidden;">
                    @if ($product->image)
                        <img src="{{ asset('storage/'.$product->image) }}"
                             alt="Foto {{ $product->name }}"
                             style="width: 100%; height: 100%; min-height: 300px; object-fit: cover;">
                    @else
                        @include('partials.leaf', ['size' => 96, 'color' => '#1F5A37'])
                    @endif
                </div>
            </div>

            <div class="col-md-7">
                <div class="card-body p-4 p-lg-5">
                    <span class="badge rounded-pill text-bg-success mb-3">Sayuran hidroponik</span>
                    <h1 class="fw-bold mb-3">{{ $product->name }}</h1>

                    <p class="text-muted">
                        Sayuran segar hasil budidaya hidroponik Tunika Farm.
                        Produk dipanen dan disiapkan sesuai jadwal pengiriman.
                    </p>

                    <div class="border-top border-bottom py-3 my-4">
                        <div class="text-muted small">Harga per kilogram</div>
                        <div class="fs-3 fw-bold" style="color: var(--tf-green)">
                            {{ rupiah($product->price_per_kg) }}/kg
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <span class="text-muted">Ketersediaan stok</span>
                        @if ($product->stock_kg > 0)
                            <strong class="text-success">{{ fmt_kg($product->stock_kg) }} tersedia</strong>
                        @else
                            <strong class="text-danger">Stok habis</strong>
                        @endif
                    </div>

                    @auth('customer')
                        <a href="{{ route('catalog') }}#pesan" class="btn btn-success px-4"
                           @if ($product->stock_kg < 1) aria-disabled="true" @endif>
                            Lanjut ke pemesanan
                        </a>
                    @else
                        <a href="{{ route('customer.login') }}" class="btn btn-success px-4">
                            Masuk untuk memesan
                        </a>
                        <a href="{{ route('customer.register') }}" class="btn btn-outline-success px-4 ms-2">
                            Daftar akun
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
