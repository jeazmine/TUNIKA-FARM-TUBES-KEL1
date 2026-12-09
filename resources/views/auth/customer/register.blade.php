
@extends('layouts.public')

@section('title', 'Daftar Pelanggan')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-7 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">

                <div class="text-center mb-4">
                    <img src="{{ asset('img/logo.png') }}"
                         alt="Tunika Farm"
                         style="width: 85px; height: 85px; object-fit: contain;">

                    <h3 class="fw-bold mt-3">Buat Akun</h3>
                    <p class="text-muted">
                        Daftar untuk mulai memesan sayuran segar Tunika Farm.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('customer.register.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap</label>
                        <input type="text"
                               name="name"
                               class="form-control"
                               value="{{ old('name') }}"
                               placeholder="Masukkan nama lengkap"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor WhatsApp</label>
                        <input type="tel"
                               name="whatsapp"
                               class="form-control"
                               value="{{ old('whatsapp') }}"
                               placeholder="08xxxxxxxxxx"
                               required>
                        <small class="text-muted">
                            Gunakan nomor WhatsApp aktif.
                        </small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat</label>
                        <textarea name="address"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Masukkan alamat lengkap"
                                  required>{{ old('address') }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password"
                               name="password"
                               class="form-control"
                               placeholder="Minimal 8 karakter"
                               required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Konfirmasi Password</label>
                        <input type="password"
                               name="password_confirmation"
                               class="form-control"
                               placeholder="Ulangi password"
                               required>
                    </div>

                    <button type="submit" class="btn btn-success w-100 py-2">
                        Daftar Sekarang
                    </button>
                </form>

                <div class="text-center mt-4">
                    <span class="text-muted">Sudah punya akun?</span>
                    <a href="{{ route('customer.login') }}"
                       class="text-success fw-semibold text-decoration-none">
                        Masuk di sini
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
