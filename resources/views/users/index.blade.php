@extends('layouts.app')
@section('title', 'Kelola pengguna')

@section('content')
@include('partials.page-head', [
    'title' => 'Kelola pengguna',
    'sub' => 'Kelola akun internal Owner dan Staff untuk mengakses sistem administrasi',
    'actions' => '<a class="btn btn-primary" href="'.route('users.create').'">+ Tambah pengguna</a>',
])

<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Akun Pemilik dan Staf</h5>
        <div class="small text-muted">
            Akun internal untuk mengakses sistem administrasi.
        </div>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle" style="min-width: 600px">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($users as $u)
                        <tr>
                            <td class="fw-bold">
                                {{ $u->name }}

                                @if($u->is(auth()->user()))
                                    <span class="small text-muted fw-normal">
                                        (kamu)
                                    </span>
                                @endif
                            </td>

                            <td>{{ $u->email }}</td>

                            <td>
                                <span class="badge {{ $u->isPemilik() ? 'text-bg-info' : 'text-bg-secondary' }}">
                                    {{ $u->roleLabel() }}
                                </span>
                            </td>

                            <td>
                                <div class="d-flex gap-1 justify-content-end">
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="{{ route('users.edit', $u) }}">
                                        Detail
                                    </a>

                                    @unless ($u->is(auth()->user()))
                                        <form method="POST"
                                              action="{{ route('users.destroy', $u) }}"
                                              data-confirm="Hapus akun {{ $u->name }}?">
                                            @csrf
                                            @method('DELETE')

                                            <button class="btn btn-sm btn-outline-danger" type="submit">
                                                Hapus
                                            </button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted">
                                Belum ada pengguna internal.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
