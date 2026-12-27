@extends('layouts.app')
@section('title', 'Detail pelanggan')

@section('content')
@include('partials.page-head', [
    'title' => 'Detail pelanggan',
    'sub' => 'Informasi akun pelanggan',
])

<div class="card mb-4" style="max-width: 760px">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Informasi Pelanggan</h5>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4 text-muted">Nama lengkap</dt>
            <dd class="col-sm-8">{{ $customer->name }}</dd>
            <dt class="col-sm-4 text-muted">Nomor WhatsApp</dt>
            <dd class="col-sm-8">{{ $customer->whatsapp }}</dd>
            <dt class="col-sm-4 text-muted">Alamat</dt>
            <dd class="col-sm-8">{{ $customer->address }}</dd>
            <dt class="col-sm-4 text-muted">Tanggal daftar</dt>
            <dd class="col-sm-8">{{ $customer->created_at?->format('d/m/Y H:i') ?? '-' }}</dd>
        </dl>
    </div>
</div>

<div class="alert alert-info" style="max-width: 760px">
    <strong>Keamanan akun:</strong> Password pelanggan hanya dapat diatur oleh pelanggan melalui proses verifikasi OTP. Pemilik dan staf tidak memiliki akses untuk mengganti password pelanggan.
</div>

<a class="btn btn-outline-secondary" href="{{ route('users.index') }}">Kembali</a>
@endsection
