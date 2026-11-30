@extends('layouts.app')
@section('title', $area->exists ? 'Ubah area' : 'Tambah area')

@section('content')
@include('partials.page-head', ['title' => $area->exists ? 'Ubah area' : 'Tambah area'])
<form method="POST" action="{{ $area->exists ? route('areas.update', $area) : route('areas.store') }}" class="card" novalidate style="max-width: 640px">
    @csrf
    @if ($area->exists) @method('PUT') @endif
    <div class="card-body d-flex flex-column gap-3">
        <div>
            <label class="form-label" for="city">Kota / Kabupaten</label>
            <input class="form-control @error('city') is-invalid @enderror" id="city" name="city" list="cityList" value="{{ old('city', $area->city) }}" autocomplete="off">
            <datalist id="cityList">@foreach ($cities as $city)<option value="{{ $city }}">@endforeach</datalist>
            @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="form-label" for="district">Kecamatan</label>
            <input class="form-control @error('district') is-invalid @enderror" id="district" name="district" value="{{ old('district', $area->district) }}" autocomplete="off">
            @error('district') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="form-label" for="distance_km">Jarak ke kebun (km)</label>
            <input class="form-control @error('distance_km') is-invalid @enderror" id="distance_km" name="distance_km" inputmode="decimal" value="{{ old('distance_km', $area->exists ? rtrim(rtrim(number_format($area->distance_km, 1, ',', ''), '0'), ',') : '') }}" placeholder="Contoh: 12,5">
            <div class="form-text">Sampai {{ \App\Models\Area::FAR_KM }} km minimal {{ \App\Models\Area::MIN_KG_NEAR }} kg, di atas itu minimal {{ \App\Models\Area::MIN_KG_FAR }} kg.</div>
            @error('distance_km') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Simpan</button><a class="btn btn-outline-secondary" href="{{ route('areas.index') }}">Batal</a></div>
    </div>
</form>
@endsection
