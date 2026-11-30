@extends('layouts.app')
@section('title', 'Pengeluaran')

@section('content')
@include('partials.page-head', ['title' => 'Pengeluaran', 'sub' => 'Catat setiap biaya supaya laporan laba akurat'])

<div class="row g-3">
    <div class="col-xl-4">
        <form method="POST" action="{{ route('expenses.store') }}" class="card" novalidate>
            @csrf
            <div class="card-body d-flex flex-column gap-3">
                <h2 class="card-title mb-0">Tambah pengeluaran</h2>
                @include('expenses._fields', ['expense' => null])
                <div><button class="btn btn-primary" type="submit">Simpan pengeluaran</button></div>
            </div>
        </form>
    </div>
    <div class="col-xl-8">
        <div class="card"><div class="card-body">
            <form method="GET" class="row g-2 align-items-end mb-3">
                <div class="col-md-6"><label class="form-label" for="q">Cari keterangan</label><input class="form-control" type="search" id="q" name="q" value="{{ $q }}" placeholder="Contoh: nutrisi"></div>
                <div class="col-md-4"><label class="form-label" for="kategori">Kategori</label>
                    <select class="form-select" id="kategori" name="kategori">
                        <option value="semua">Semua</option>
                        @foreach ($categories as $c)<option value="{{ $c }}" @selected($category === $c)>{{ $c }}</option>@endforeach
                    </select></div>
                <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Cari</button></div>
            </form>
            <p class="small text-muted">{{ $expenses->total() }} catatan · total <strong class="num">{{ rupiah($total) }}</strong></p>
            <div class="table-responsive">
                <table class="table align-middle" style="min-width: 680px">
                    <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th class="text-end">Jumlah</th><th>Oleh</th>@if (auth()->user()->isPemilik())<th class="text-end">Aksi</th>@endif</tr></thead>
                    <tbody>
                        @forelse ($expenses as $e)
                            <tr>
                                <td class="text-nowrap">{{ tgl($e->spent_at) }}</td><td>{{ $e->category }}</td><td>{{ $e->description }}</td>
                                <td class="text-end text-nowrap">{{ rupiah($e->amount) }}</td><td>{{ $e->user?->name ?? '—' }}</td>
                                @if (auth()->user()->isPemilik())
                                    <td><div class="d-flex gap-1 justify-content-end">
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('expenses.edit', $e) }}">Ubah</a>
                                        <form method="POST" action="{{ route('expenses.destroy', $e) }}" data-confirm="Hapus pengeluaran &quot;{{ $e->description }}&quot;?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                        </form>
                                    </div></td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->isPemilik() ? 6 : 5 }}" class="text-center text-muted py-4">Tidak ada pengeluaran yang cocok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $expenses->links() }}
        </div></div>
    </div>
</div>
@endsection
