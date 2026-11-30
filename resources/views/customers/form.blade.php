@extends('layouts.app')
@section('title', $customer->exists ? 'Ubah pelanggan' : 'Tambah pelanggan')

@section('content')
@include('partials.page-head', ['title' => $customer->exists ? 'Ubah pelanggan' : 'Tambah pelanggan'])
<form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="card" novalidate style="max-width: 640px">
    @csrf
    @if ($customer->exists) @method('PUT') @endif
    <div class="card-body d-flex flex-column gap-3">
        <div>
            <label class="form-label" for="name">Nama</label>
            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $customer->name) }}">
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="row g-3">
            <div class="col-sm-6">
                <label class="form-label" for="type">Jenis</label>
                <select class="form-select @error('type') is-invalid @enderror" id="type" name="type">
                    <option value="">Pilih…</option>
                    @foreach ($types as $t)<option value="{{ $t }}" @selected(old('type', $customer->type) === $t)>{{ $t }}</option>@endforeach
                </select>
                @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="whatsapp">WhatsApp</label>
                <input class="form-control @error('whatsapp') is-invalid @enderror" id="whatsapp" name="whatsapp" inputmode="tel" value="{{ old('whatsapp', $customer->whatsapp) }}" placeholder="08xxxxxxxxxx">
                @error('whatsapp') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
        @include('partials.area-picker', ['areas' => $areas, 'selectedId' => old('area_id', $customer->area_id)])
        <div>
            <label class="form-label" for="address">Alamat lengkap</label>
            <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2">{{ old('address', $customer->address) }}</textarea>
            @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Simpan</button><a class="btn btn-outline-secondary" href="{{ route('customers.index') }}">Batal</a></div>
    </div>
</form>
@endsection
