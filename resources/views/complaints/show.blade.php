@extends('layouts.app')
@section('title', 'Komplain '.$complaint->order->code)

@section('content')
@include('partials.page-head', ['title' => 'Komplain '.$complaint->order->code, 'sub' => $complaint->order->customer->name])

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card"><div class="card-body d-flex flex-column gap-2">
            <div><span class="badge {{ $complaint->badge() }}">{{ $complaint->statusLabel() }}</span></div>
            <h2 class="h5 mb-0">{{ \App\Models\Complaint::TYPES[$complaint->type] }}</h2>
            <div>{{ $complaint->description }}</div>
            <div>Barang: {{ $complaint->itemText() }} (senilai {{ rupiah($complaint->maxRefund()) }})</div>
            <div>Permintaan pembeli: {{ \App\Models\Complaint::SOLUTIONS[$complaint->requested] }}</div>
            @if ($complaint->refund_account) <div>Rekening: {{ $complaint->refund_account }}</div> @endif
            <div>WhatsApp: {{ $complaint->order->customer->whatsapp }}</div>
            <a href="{{ route('orders.show', $complaint->order) }}">Lihat pesanan</a>
            @if ($complaint->photo)
                <img src="{{ route('complaints.photo', $complaint) }}" alt="Foto bukti komplain" class="img-fluid rounded-3 align-self-start" style="max-height: 360px">
            @endif
        </div></div>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-3">
        @if ($complaint->status === 'diajukan')
            <form method="POST" action="{{ route('complaints.process', $complaint) }}" class="card" novalidate>
                @csrf @method('PATCH')
                <div class="card-body d-flex flex-column gap-3">
                    <h2 class="h5 mb-0">Terima dan selesaikan</h2>
                    <div>
                        <label class="form-label" for="resolution">Penyelesaian</label>
                        <select class="form-select" id="resolution" name="resolution">
                            @foreach (\App\Models\Complaint::SOLUTIONS as $key => $label)
                                <option value="{{ $key }}" @selected(old('resolution', $complaint->requested) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="replacement_date">Tanggal kirim pengganti (jika kirim ulang)</label>
                        <input class="form-control @error('replacement_date') is-invalid @enderror" type="date" id="replacement_date" name="replacement_date" min="{{ today()->toDateString() }}" value="{{ old('replacement_date', today()->addDay()->toDateString()) }}">
                        @error('replacement_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="refund_amount">Uang kembali, Rp (jika retur)</label>
                        <input class="form-control @error('refund_amount') is-invalid @enderror" type="number" id="refund_amount" name="refund_amount" value="{{ old('refund_amount', $complaint->maxRefund()) }}">
                        @error('refund_amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="staff_note">Catatan untuk pembeli (opsional)</label>
                        <input class="form-control" id="staff_note" name="staff_note" maxlength="300" value="{{ old('staff_note') }}">
                    </div>
                    <button class="btn btn-primary" type="submit">Proses komplain</button>
                </div>
            </form>
            <form method="POST" action="{{ route('complaints.reject', $complaint) }}" class="card" data-confirm="Tolak komplain ini?" novalidate>
                @csrf @method('PATCH')
                <div class="card-body d-flex flex-column gap-2">
                    <label class="form-label mb-0" for="reason">Alasan menolak</label>
                    <input class="form-control @error('reason') is-invalid @enderror" id="reason" name="reason" maxlength="300">
                    @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <button class="btn btn-outline-danger" type="submit">Tolak komplain</button>
                </div>
            </form>
        @elseif ($complaint->status === 'diproses')
            <div class="card"><div class="card-body d-flex flex-column gap-3">
                @if ($complaint->resolution === 'refund')
                    <div>Transfer {{ rupiah($complaint->refund_amount) }} ke pembeli, lalu tandai selesai.</div>
                @else
                    <div>Kirim pengganti {{ tgl($complaint->replacement_date, 'l, j M Y') }}, lalu tandai selesai.</div>
                @endif
                <form method="POST" action="{{ route('complaints.finish', $complaint) }}" data-confirm="Penyelesaian sudah diterima pembeli?">
                    @csrf @method('PATCH')
                    <button class="btn btn-success" type="submit">Tandai selesai</button>
                </form>
            </div></div>
        @else
            <div class="card"><div class="card-body">
                Ditutup {{ tgl($complaint->resolved_at, 'j M Y') }}.
                @if ($complaint->staff_note) Catatan: {{ $complaint->staff_note }} @endif
            </div></div>
        @endif
    </div>
</div>
@endsection
