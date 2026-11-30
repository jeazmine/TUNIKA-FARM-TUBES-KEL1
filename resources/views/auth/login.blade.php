@extends('layouts.public')
@section('title', 'Login staf')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
        <form method="POST" action="{{ route('login.attempt') }}" class="card" novalidate>
            @csrf
            <div class="card-body p-4 d-flex flex-column gap-3">
                <div>
                    <h1 class="h3 mb-1">Masuk</h1>
                    <p class="text-muted mb-0">Khusus pemilik dan staf Tunika Farm. Pembeli cukup memesan di halaman Pesan Sayur.</p>
                </div>
                <div>
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" autofocus>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="form-label" for="password">Kata sandi</label>
                    <input class="form-control @error('password') is-invalid @enderror" type="password" id="password" name="password" autocomplete="current-password">
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                    <label class="form-check-label" for="remember">Ingat saya</label>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Masuk</button>
                @if (app()->environment('local'))
                    <div class="border-top pt-3 small text-muted">
                        <div class="eyebrow mb-1">Akun demo</div>
                        Pemilik: pemilik@tunika.id / pemilik123<br>
                        Staf: staf@tunika.id / staf123
                    </div>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection
