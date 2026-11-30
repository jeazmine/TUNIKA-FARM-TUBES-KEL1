@extends('layouts.app')
@section('title', 'Area Pengiriman')

@section('content')
@include('partials.page-head', [
    'title' => 'Area Pengiriman',
    'sub' => 'Jarak ke kebun menentukan minimal pesanan',
    'actions' => '<a class="btn btn-primary" href="'.route('areas.create').'">+ Tambah area</a>',
])

<div class="card mb-3"><div class="card-body">
    <h2 class="card-title">Aturan minimal pesanan</h2>
    <p class="mb-0">Sampai {{ \App\Models\Area::FAR_KM }} km (termasuk tepat {{ \App\Models\Area::FAR_KM }} km): total pesanan minimal <strong>{{ \App\Models\Area::MIN_KG_NEAR }} kg</strong>. Di atas {{ \App\Models\Area::FAR_KM }} km: minimal <strong>{{ \App\Models\Area::MIN_KG_FAR }} kg</strong>. Dihitung dari total kg semua sayur dalam satu pesanan. Harga sama untuk semua pembeli.</p>
</div></div>

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table align-middle" style="min-width: 680px">
            <thead><tr><th>Kota / Kabupaten</th><th>Kecamatan</th><th class="text-end">Jarak</th><th class="text-end">Minimal pesanan</th><th class="text-end">Pelanggan</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse ($areas as $a)
                    <tr>
                        <td>{{ $a->city }}</td>
                        <td class="fw-bold">{{ $a->district }}</td>
                        <td class="text-end text-nowrap">{{ $a->distanceText() }}</td>
                        <td class="text-end text-nowrap">{{ $a->minKg() }} kg</td>
                        <td class="text-end">{{ $a->customers_count }}</td>
                        <td><div class="d-flex gap-1 justify-content-end">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('areas.edit', $a) }}">Ubah</a>
                            <form method="POST" action="{{ route('areas.destroy', $a) }}" data-confirm="Hapus area {{ $a->label() }}?">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                            </form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada area. Tambahkan area supaya pembeli bisa memesan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div></div>
@endsection
