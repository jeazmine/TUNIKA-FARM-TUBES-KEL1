@extends('layouts.app')
@section('title', 'Kelola pengguna')

@section('content')
@include('partials.page-head', [
    'title' => 'Kelola pengguna',
    'sub' => 'Akun yang bisa masuk ke sistem',
    'actions' => '<a class="btn btn-primary" href="'.route('users.create').'">+ Tambah pengguna</a>',
])
<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table align-middle" style="min-width: 600px">
            <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td class="fw-bold">{{ $u->name }} @if($u->is(auth()->user()))<span class="small text-muted fw-normal">(kamu)</span>@endif</td>
                        <td>{{ $u->email }}</td>
                        <td><span class="badge {{ $u->isPemilik() ? 'text-bg-info' : 'text-bg-secondary' }}">{{ $u->roleLabel() }}</span></td>
                        <td><div class="d-flex gap-1 justify-content-end">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('users.edit', $u) }}">Ubah</a>
                            @unless ($u->is(auth()->user()))
                                <form method="POST" action="{{ route('users.destroy', $u) }}" data-confirm="Hapus akun {{ $u->name }}?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                </form>
                            @endunless
                        </div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="alert alert-light border small mb-0">Staf bisa mengelola pesanan, meja, panen, pengeluaran, dan pelanggan. Hanya pemilik yang bisa melihat laporan keuangan, mengubah harga, dan mengelola pengguna.</div>
</div></div>
@endsection
