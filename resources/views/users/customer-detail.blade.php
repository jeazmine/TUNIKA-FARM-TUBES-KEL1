@extends('layouts.app')
@section('title', 'Detail pelanggan')

@section('content')
@include('partials.page-head', [
    'title' => 'Detail pelanggan',
    'sub' => 'Informasi akun pelanggan dan pengaturan password',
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

<div class="card" style="max-width: 760px">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Keamanan Akun</h5>
    </div>
    <div class="card-body">
        <div class="alert alert-light border small">
            Password lama tidak dapat dilihat karena disimpan dalam bentuk hash.
            Isi bagian di bawah ini jika pemilik ingin menetapkan password baru untuk pelanggan.
        </div>

        <form method="POST" action="{{ route('users.customers.password', $customer) }}">
            @csrf
            @method('PATCH')

            <div class="mb-3">
                <label class="form-label" for="password">Password Baru</label>
                <input class="form-control @error('password') is-invalid @enderror"
                       type="password"
                       id="password"
                       name="password"
                       minlength="8"
                       autocomplete="new-password"
                       required>
                <div class="form-text">Minimal 8 karakter.</div>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="password_confirmation">Konfirmasi Password Baru</label>
                <input class="form-control"
                       type="password"
                       id="password_confirmation"
                       name="password_confirmation"
                       minlength="8"
                       autocomplete="new-password"
                       required>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit">Simpan Password Baru</button>
                <a class="btn btn-outline-secondary" href="{{ route('users.index') }}">Kembali</a>
            </div>
        </form>
    </div>
</div>
@endsection
