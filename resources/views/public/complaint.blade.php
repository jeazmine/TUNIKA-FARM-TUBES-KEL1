@extends('layouts.public')
@section('title', 'Ajukan komplain '.$order->code)

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 d-flex flex-column gap-4">
        @include('partials.flash')
        <div>
            <h1 class="h2 mb-1">Ajukan komplain {{ $order->code }}</h1>
            <a href="{{ route('order.status', $order->track_token) }}">Kembali ke status pesanan</a>
        </div>

        <form method="POST" action="{{ route('complaint.store', $order->track_token) }}" enctype="multipart/form-data" class="card" novalidate>
            @csrf
            <div class="card-body d-flex flex-column gap-3">
                <div>
                    <label class="form-label" for="type">Apa masalahnya?</label>
                    <select class="form-select @error('type') is-invalid @enderror" id="type" name="type">
                        <option value="">Pilih jenis masalah</option>
                        @foreach (\App\Models\Complaint::TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="row g-3">
                    <div class="col-sm-8">
                        <label class="form-label" for="order_item_id">Sayur yang bermasalah</label>
                        <select class="form-select" id="order_item_id" name="order_item_id">
                            <option value="">Seluruh pesanan</option>
                            @foreach ($order->items as $item)
                                <option value="{{ $item->id }}" @selected(old('order_item_id') == $item->id)>{{ $item->product->name }} ({{ fmt_kg($item->qty_kg) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="qty_kg">Berapa kg?</label>
                        <input class="form-control @error('qty_kg') is-invalid @enderror" type="number" step="0.1" min="0.1" id="qty_kg" name="qty_kg" value="{{ old('qty_kg') }}">
                        @error('qty_kg') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Kosongkan jika seluruh pesanan.</div>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="description">Ceritakan kejadiannya</label>
                    <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="4" maxlength="1000">{{ old('description') }}</textarea>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="form-label" for="photo">Foto bukti</label>
                    <input class="form-control @error('photo') is-invalid @enderror" type="file" id="photo" name="photo" accept="image/jpeg,image/png">
                    @error('photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Wajib untuk sayur rusak, salah, atau kurang. JPG atau PNG, maksimal 2 MB.</div>
                </div>
                <div>
                    <label class="form-label" for="requested">Penyelesaian yang diinginkan</label>
                    <select class="form-select @error('requested') is-invalid @enderror" id="requested" name="requested">
                        @foreach (\App\Models\Complaint::SOLUTIONS as $key => $label)
                            <option value="{{ $key }}" @selected(old('requested') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('requested') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="form-label" for="refund_account">Rekening untuk uang kembali</label>
                    <input class="form-control @error('refund_account') is-invalid @enderror" id="refund_account" name="refund_account" value="{{ old('refund_account') }}" placeholder="Bank, nomor rekening, atas nama">
                    @error('refund_account') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Isi hanya jika memilih uang kembali.</div>
                </div>
                <div><button type="submit" class="btn btn-primary">Kirim komplain</button></div>
            </div>
        </form>
    </div>
</div>
@endsection
