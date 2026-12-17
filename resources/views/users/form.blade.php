@extends('layouts.app')
@section('title', $user->exists ? 'Detail pengguna' : 'Tambah pengguna')

@section('content')
@php($self = $user->exists && $user->is(auth()->user()))

@include('partials.page-head', [
    'title' => $user->exists ? 'Detail pengguna' : 'Tambah pengguna'
])

<form method="POST"
      action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}"
      class="card"
      novalidate
      style="max-width: 640px">

    @csrf
    @if ($user->exists)
        @method('PUT')
    @endif

    <div class="card-body d-flex flex-column gap-3">

        <div>
            <label class="form-label" for="name">Nama</label>
            <input class="form-control @error('name') is-invalid @enderror"
                   id="name"
                   name="name"
                   value="{{ old('name', $user->name) }}"
                   required>
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div>
            <label class="form-label" for="email">Email</label>
            <input class="form-control @error('email') is-invalid @enderror"
                   type="email"
                   id="email"
                   name="email"
                   value="{{ old('email', $user->email) }}"
                   required>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <hr>

        <div>
            <h6 class="mb-1">Keamanan Akun</h6>

            @if ($user->exists)
                <div class="alert alert-light border small">
                    Password saat ini tersimpan secara terenkripsi satu arah
                    sehingga tidak dapat ditampilkan. Kamu bisa menggantinya
                    dengan password baru di bawah ini.
                </div>
            @endif
        </div>

        <div class="row g-3">
            <div class="col-sm-6">
                <label class="form-label" for="password">
                    {{ $user->exists ? 'Password Baru' : 'Password' }}
                </label>

                <input class="form-control @error('password') is-invalid @enderror"
                       type="password"
                       id="password"
                       name="password"
                       autocomplete="new-password"
                       {{ $user->exists ? '' : 'required' }}>

                <div class="form-text">
                    {{ $user->exists ? 'Kosongkan jika tidak ingin mengganti password.' : 'Minimal 6 karakter.' }}
                </div>

                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-sm-6">
                <label class="form-label" for="password_confirmation">
                    Konfirmasi Password Baru
                </label>

                <input class="form-control"
                       type="password"
                       id="password_confirmation"
                       name="password_confirmation"
                       autocomplete="new-password">
            </div>
        </div>

        <div>
            <label class="form-label" for="role">Peran</label>

            <select class="form-select @error('role') is-invalid @enderror"
                    id="role"
                    name="role"
                    @disabled($self)>
                <option value="staf" @selected(old('role', $user->role) === 'staf')>
                    Staf
                </option>
                <option value="pemilik" @selected(old('role', $user->role) === 'pemilik')>
                    Pemilik
                </option>
            </select>

            @if ($self)
                <div class="form-text">
                    Kamu tidak bisa mengubah peranmu sendiri.
                </div>
            @endif

            @error('role')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">
                Simpan Perubahan
            </button>

            <a class="btn btn-outline-secondary"
               href="{{ route('users.index') }}">
                Kembali
            </a>
        </div>

    </div>
</form>
@endsection
