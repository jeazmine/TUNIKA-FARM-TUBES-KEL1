@extends('layouts.app')
@section('title', 'Pelanggan')

@section('content')
@include('partials.page-head', [
    'title' => 'Pelanggan',
    'sub' => 'Pembeli dari website tercatat otomatis, pelanggan WhatsApp dicatat staf.',
    'actions' => '<a class="btn btn-primary" href="'.route('customers.create').'">+ Tambah pelanggan</a>',
])

<div class="card">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end mb-3">
            <div class="col-md-6">
                <label class="form-label" for="q">Cari</label>
                <input class="form-control" type="search" id="q"
                    name="q" value="{{ $q }}"
                    placeholder="Nama atau nomor WhatsApp">
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100" type="submit">Cari</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle" style="min-width: 900px">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>WhatsApp</th>
                        <th>Lokasi</th>
                        <th>Alamat</th>
                        <th class="text-end">Pesanan</th>
                        <th class="text-end">Total belanja</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $c)
                        <tr>
                            <td class="fw-bold">{{ $c->name }}</td>
                            <td class="num">{{ $c->whatsapp }}</td>
                            <td>
                                @if ($c->latitude !== null && $c->longitude !== null)
                                    <span class="text-success small">
                                        <i class="bi bi-geo-alt-fill"></i>
                                        Lokasi tersimpan
                                    </span>
                                    <div class="small text-muted">
                                        {{ $c->latitude }}, {{ $c->longitude }}
                                    </div>
                                    <a class="small" target="_blank"
                                        rel="noopener"
                                        href="https://www.google.com/maps?q={{ $c->latitude }},{{ $c->longitude }}">
                                        Lihat peta
                                    </a>
                                @else
                                    <span class="text-danger small">
                                        Lokasi belum ditandai
                                    </span>
                                @endif
                            </td>
                            <td>{{ $c->address }}</td>
                            <td class="text-end">{{ $c->orders_count }}</td>
                            <td class="text-end text-nowrap">{{ rupiah($c->spent) }}</td>
                            <td>
                                <div class="d-flex gap-1 justify-content-end">
                                    <a class="btn btn-sm btn-outline-secondary"
                                        href="{{ route('customers.edit', $c) }}">
                                        Ubah
                                    </a>

                                    @if (auth()->user()->isPemilik())
                                        <form method="POST"
                                            action="{{ route('customers.destroy', $c) }}"
                                            data-confirm="Hapus pelanggan {{ $c->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"
                                                type="submit">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Tidak ada pelanggan yang cocok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $customers->links() }}
    </div>
</div>
@endsection
