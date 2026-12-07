{{-- Titik antar di peta (opsional). Tanpa titik, ongkir dihitung dari jarak kecamatan. --}}
<input type="hidden" name="lat" id="lat" value="{{ old('lat') }}">
<input type="hidden" name="lng" id="lng" value="{{ old('lng') }}">

<details class="map-picker" id="mapPicker" data-search-url="{{ route('location.search') }}"
         data-farm-lat="{{ config('tunika.farm.lat') }}" data-farm-lng="{{ config('tunika.farm.lng') }}" @if (old('lat')) open @endif>
    <summary>Tandai lokasi di peta <span class="text-muted fw-normal">(opsional, ongkir lebih akurat)</span></summary>
    <div class="d-flex flex-column gap-2 pt-2">
        <div class="input-group">
            <input type="search" class="form-control" id="mapQuery" maxlength="150" placeholder="Cari alamat, nama jalan, atau tempat" aria-label="Cari alamat">
            <button class="btn btn-outline-primary" type="button" id="mapSearch">Cari</button>
        </div>
        <div id="mapResults" class="list-group map-results" hidden></div>
        <div id="mapCanvas" class="map-canvas" role="application" aria-label="Peta titik antar. Klik peta untuk menaruh titik, lalu geser bila perlu."></div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-sm btn-outline-secondary" type="button" id="mapLocate">Pakai lokasi saya</button>
            <button class="btn btn-sm btn-outline-secondary" type="button" id="mapClear" hidden>Hapus titik</button>
        </div>
        <div class="small text-muted" id="mapStatus" aria-live="polite">Klik peta untuk menaruh titik. Titik bisa digeser.</div>
    </div>
</details>
<div class="small text-muted" id="mapOffline" hidden>Peta tidak tersedia, ongkir dihitung dari jarak kecamatan.</div>
