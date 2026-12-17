@extends('layouts.app')
@section('title', 'Kelola pengguna')

@section('content')
@include('partials.page-head', [
    'title' => 'Kelola pengguna',
    'sub' => 'Kelola akun pemilik, staf, dan pelanggan yang mendaftar melalui website',
    'actions' => '<a class="btn btn-primary" href="'.route('users.create').'">+ Tambah pengguna</a>',
])

<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Akun Pemilik dan Staf</h5>
        <div class="small text-muted">Akun internal untuk mengakses sistem administrasi.</div>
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
                                    <span class="small text-muted fw-normal">(kamu)</span>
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
                                       href="{{ route('users.edit', $u) }}">Detail</a>
                                    @unless ($u->is(auth()->user()))
                                        <form method="POST"
                                              action="{{ route('users.destroy', $u) }}"
                                              data-confirm="Hapus akun {{ $u->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Belum ada pengguna internal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Akun Pelanggan</h5>
        <div class="small text-muted">Pelanggan yang membuat akun melalui halaman daftar website.</div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle" style="min-width: 800px">
                <thead>
                    <tr>
                        <th>Nama Pelanggan</th>
                        <th>Nomor WhatsApp</th>
                        <th>Alamat</th>
                        <th>Tanggal Daftar</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td class="fw-semibold">{{ $customer->name }}</td>
                            <td>{{ $customer->whatsapp }}</td>
                            <td style="min-width: 220px">{{ $customer->address }}</td>
                            <td>{{ $customer->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary"
                                   href="{{ route('users.customers.show', $customer) }}">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">
                                Belum ada pelanggan yang mendaftar melalui website.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
