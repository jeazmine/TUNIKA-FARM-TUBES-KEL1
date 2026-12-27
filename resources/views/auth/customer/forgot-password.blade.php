@extends('layouts.public')
@section('title', 'Lupa Password')
@section('content')
<div class="row justify-content-center py-5"><div class="col-md-6 col-lg-5">
<div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4 p-md-5">
<h3 class="fw-bold mb-2">Lupa Password?</h3>
<p class="text-muted">Masukkan nomor WhatsApp yang terdaftar untuk memulai verifikasi.</p>
@if (session('status')) <div class="alert alert-info">{{ session('status') }}</div> @endif
@if ($errors->any()) <div class="alert alert-danger">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div> @endif
<form method="POST" action="{{ route('customer.password.otp.send') }}">@csrf
<div class="mb-3"><label class="form-label">Nomor WhatsApp</label><input type="tel" name="whatsapp" class="form-control" value="{{ old('whatsapp') }}" placeholder="08xxxxxxxxxx" required></div>
<button class="btn btn-success w-100" type="submit">Buat Kode OTP</button>
</form>
<div class="text-center mt-3"><a href="{{ route('customer.login') }}" class="text-success text-decoration-none">Kembali ke Login</a></div>
</div></div></div></div>
@endsection
