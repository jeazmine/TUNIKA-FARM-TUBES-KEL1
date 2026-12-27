@extends('layouts.public')

@section('title', 'Login Pelanggan')

@section('content')
<div class="row justify-content-center py-5">
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">

                <div class="text-center mb-4">
                    <img src="{{ asset('img/logo.png') }}"
                         alt="Tunika Farm"
                         style="width: 85px; height: 85px; object-fit: contain;">

                    <h3 class="fw-bold mt-3">Selamat Datang!</h3>
                    <p class="text-muted">
                        Masuk ke akun pelanggan Tunika Farm.
                    </p>
                </div>

                @if (session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('customer.login.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor WhatsApp</label>
                        <input type="tel"
                               name="whatsapp"
                               class="form-control"
                               value="{{ old('whatsapp') }}"
                               placeholder="08xxxxxxxxxx"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password"
                               name="password"
                               class="form-control"
                               placeholder="Masukkan password"
                               required>

                        <small class="text-danger d-block mt-1">
                            <i class="fas fa-exclamation-circle"></i>
                            Password minimal 8 karakter.
                        </small>
                    </div>

                    <div class="text-end mb-3">
                        <a href="{{ route('customer.password.forgot') }}"
                           class="text-success text-decoration-none small">
                            Lupa Password?
                        </a>
                    </div>

                    <button type="submit" class="btn btn-success w-100 py-2">
                        Masuk
                    </button>
                </form>

                <div class="text-center mt-4">
                    <span class="text-muted">Belum punya akun?</span>
                    <a href="{{ route('customer.register') }}"
                       class="text-success fw-semibold text-decoration-none">
                        Daftar sekarang
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
