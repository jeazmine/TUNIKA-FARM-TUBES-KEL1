@extends('layouts.public')
@section('title', 'Verifikasi OTP')
@section('content')
<div class="row justify-content-center py-5"><div class="col-md-6 col-lg-5">
<div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4 p-md-5">
<h3 class="fw-bold mb-2">Verifikasi OTP</h3>
<p class="text-muted">Masukkan kode OTP 6 digit. Kode berlaku selama 5 menit.</p>
@if (session('status')) <div class="alert alert-info">{{ session('status') }}</div> @endif
@if (session('demo_otp')) <div class="alert alert-warning"><strong>OTP DEMO (khusus lingkungan local):</strong> <span class="fs-4 fw-bold">{{ session('demo_otp') }}</span><div class="small">Kode ini hanya untuk pengujian, bukan pesan WhatsApp sungguhan.</div></div> @endif
@if ($errors->any()) <div class="alert alert-danger">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div> @endif
<form method="POST" action="{{ route('customer.password.otp.verify') }}">@csrf
<div class="mb-3"><label class="form-label">Kode OTP</label><input type="text" name="otp" class="form-control" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" autocomplete="one-time-code" required></div>
<button class="btn btn-success w-100" type="submit">Verifikasi</button>
</form>
</div></div></div></div>
@endsection
