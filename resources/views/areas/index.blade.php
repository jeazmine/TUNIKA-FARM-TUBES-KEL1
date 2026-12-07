@extends('layouts.app')
@section('title', 'Area Pengiriman')

@section('content')
@include('partials.page-head', [
    'title' => 'Area Pengiriman',
    'sub' => 'Jarak ke kebun dipakai untuk menghitung ongkir',
    'actions' => '<a class="btn btn-primary" href="'.route('areas.create').'">+ Tambah area</a>',
])

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table align-middle" style="min-width: 680px">
            <thead><tr><th>Kota / Kabupaten</th><th>Kecamatan</th><th class="text-end">Jarak</th><th class="text-end">Ongkir</th><th class="text-end">Pelanggan</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse ($areas as $a)
                    <tr>
                        <td>{{ $a->city }}</td>
                        <td class="fw-bold">{{ $a->district }}</td>
                        <td class="text-end text-nowrap">{{ $a->distanceText() }}</td>
                        <td class="text-end text-nowrap">{{ $a->distance_km > config('tunika.ongkir.maks_km') ? 'Di luar jangkauan' : rupiah(\App\Services\ShippingService::fee($a->distance_km)) }}</td>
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
