@extends('layouts.public')

@section('title', 'Pilih Login')

@section('content')
<div class="container py-5">
    <div class="text-center mb-5">
        <h1 class="fw-bold">Selamat Datang di Tunika Farm</h1>
        <p class="text-muted">
            Silakan pilih jenis akun untuk melanjutkan.
        </p>
    </div>

    <div class="row justify-content-center g-4">

        <div class="col-md-5 col-lg-4">
            <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center">
                <div class="mb-3 fs-1">🛒</div>
                <h3 class="fw-bold">Pelanggan</h3>
                <p class="text-muted">
                    Login untuk memesan sayuran dan melihat pesanan.
                </p>
                <a href="{{ route('customer.login') }}"
                   class="btn btn-success w-100 mt-auto">
                    Login Pelanggan
                </a>
                <a href="{{ route('customer.register') }}"
                   class="text-success text-decoration-none mt-3">
                    Belum punya akun? Daftar
                </a>
            </div>
        </div>

        <div class="col-md-5 col-lg-4">
            <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center">
                <div class="mb-3 fs-1">🔐</div>
                <h3 class="fw-bold">Admin / Owner</h3>
                <p class="text-muted">
                    Login untuk mengelola produk, pesanan, stok, dan laporan.
                </p>
                <a href="{{ route('login') }}"
                   class="btn btn-dark w-100 mt-auto">
                    Login Admin / Owner
                </a>
            </div>
        </div>

    </div>

    <div class="text-center mt-4">
        <a href="{{ route('catalog') }}"
           class="text-muted text-decoration-none">
            ← Kembali ke halaman utama
        </a>
    </div>
</div>
@endsection
