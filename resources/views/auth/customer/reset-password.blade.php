@extends('layouts.public')
@section('title', 'Buat Password Baru')
@section('content')
<div class="row justify-content-center py-5"><div class="col-md-6 col-lg-5">
<div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4 p-md-5">
<h3 class="fw-bold mb-2">Buat Password Baru</h3>
<p class="text-muted">Buat password baru untuk akun Tunika Farm.</p>
@if ($errors->any()) <div class="alert alert-danger">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div> @endif
<form method="POST" action="{{ route('customer.password.update') }}">@csrf
<div class="mb-3"><label class="form-label">Password Baru</label><input type="password" name="password" class="form-control" minlength="8" autocomplete="new-password" required><div class="form-text">Password harus minimal 8 karakter.</div></div>
<div class="mb-3"><label class="form-label">Konfirmasi Password Baru</label><input type="password" name="password_confirmation" class="form-control" minlength="8" autocomplete="new-password" required></div>
<button class="btn btn-success w-100" type="submit">Simpan Password Baru</button>
</form>
</div></div></div></div>
@endsection
