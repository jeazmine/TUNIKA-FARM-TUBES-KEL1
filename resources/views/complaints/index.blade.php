@extends('layouts.app')
@section('title', 'Komplain & Retur')

@section('content')
@include('partials.page-head', ['title' => 'Komplain & Retur', 'sub' => 'Laporan masalah dari pembeli'])

<div class="card"><div class="card-body">
    <ul class="nav nav-pills gap-1 mb-3">
        @foreach (['aktif' => 'Perlu dikerjakan', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak', 'semua' => 'Semua'] as $key => $label)
            <li class="nav-item"><a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('complaints.index', ['status' => $key]) }}">{{ $label }}</a></li>
        @endforeach
    </ul>

    @if ($complaints->isEmpty())
        <p class="text-center text-muted py-4 mb-0">Tidak ada komplain di daftar ini.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle" style="min-width: 640px">
                <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Masalah</th><th>Diajukan</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach ($complaints as $complaint)
                        <tr>
                            <td>{{ $complaint->order->code }}</td>
                            <td>{{ $complaint->order->customer->name }}</td>
                            <td>{{ \App\Models\Complaint::TYPES[$complaint->type] }}</td>
                            <td>{{ tgl($complaint->created_at, 'j M Y') }}</td>
                            <td><span class="badge {{ $complaint->badge() }}">{{ $complaint->statusLabel() }}</span></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('complaints.show', $complaint) }}">Buka</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $complaints->links() }}
    @endif
</div></div>
@endsection
