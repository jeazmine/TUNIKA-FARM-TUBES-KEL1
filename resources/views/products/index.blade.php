@extends('layouts.app')
@section('title', 'Produk & harga')

@section('content')
@include('partials.page-head', [
    'title' => 'Produk & harga',
    'sub' => 'Sayur yang tampil di halaman pembeli',
    'actions' => '<a class="btn btn-primary" href="'.route('products.create').'">+ Tambah produk</a>',
])
<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table align-middle" style="min-width: 780px">
            <thead><tr><th>Foto</th><th>Nama</th><th class="text-end">Harga/kg</th><th class="text-end">Stok</th><th class="text-end">Stok minimum</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @foreach ($products as $p)
                    <tr>
                        <td>
                            @if ($p->image)
                                <img src="{{ asset('storage/'.$p->image) }}" alt="Foto {{ $p->name }}"
                                     style="width: 64px; height: 52px; object-fit: cover; border-radius: 9px;">
                            @else
                                <span class="text-muted small">Belum ada</span>
                            @endif
                        </td>
                        <td class="fw-bold">{{ $p->name }}</td><td class="text-end">{{ rupiah($p->price_per_kg) }}</td>
                        <td class="text-end">{{ fmt_kg($p->stock_kg) }} @if($p->isLow())<span class="badge text-bg-warning">Menipis</span>@endif</td>
                        <td class="text-end">{{ fmt_kg($p->min_stock_kg) }}</td>
                        <td>{!! $p->is_active ? '<span class="badge text-bg-success">Dijual</span>' : '<span class="badge text-bg-secondary">Disembunyikan</span>' !!}</td>
                        <td><div class="d-flex gap-1 justify-content-end">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('products.edit', $p) }}">Ubah</a>
                            <form method="POST" action="{{ route('products.destroy', $p) }}" data-confirm="Hapus produk {{ $p->name }}?">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                            </form>
                        </div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="small text-muted mb-0">Mengubah harga tidak mengubah total pesanan yang sudah dibuat, karena harga disimpan di setiap item pesanan.</p>
</div></div>
@endsection
