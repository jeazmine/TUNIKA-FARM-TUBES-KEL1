@extends('layouts.app')
@section('title', $customer->exists ? 'Ubah pelanggan' : 'Tambah pelanggan')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    #customerMap {
        width: 100%;
        height: 350px;
        border-radius: 10px;
        overflow: hidden;
        position: relative;
        z-index: 1;
    }

    #customerMap img,
    #customerMap .leaflet-tile {
        max-width: none !important;
        max-height: none !important;
    }

    #customerMapResults {
        max-height: 180px;
        overflow-y: auto;
    }
</style>
@endpush

@section('content')
@include('partials.page-head', [
    'title' => $customer->exists ? 'Ubah pelanggan' : 'Tambah pelanggan'
])

<form method="POST"
    action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}"
    class="card"
    style="max-width: 700px">

    @csrf
    @if ($customer->exists)
        @method('PUT')
    @endif

    <div class="card-body d-flex flex-column gap-3">

        <div>
            <label class="form-label" for="name">Nama pelanggan</label>
            <input class="form-control @error('name') is-invalid @enderror"
                id="name" name="name"
                value="{{ old('name', $customer->name) }}" required>
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div>
            <label class="form-label" for="whatsapp">WhatsApp</label>
            <input class="form-control @error('whatsapp') is-invalid @enderror"
                id="whatsapp" name="whatsapp"
                inputmode="tel"
                value="{{ old('whatsapp', $customer->whatsapp) }}"
                placeholder="08xxxxxxxxxx" required>
            @error('whatsapp')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div>
            <label class="form-label" for="address">Alamat lengkap</label>
            <textarea class="form-control @error('address') is-invalid @enderror"
                id="address" name="address" rows="3"
                placeholder="Masukkan alamat atau patokan pelanggan"
                required>{{ old('address', $customer->address) }}</textarea>
            @error('address')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div>
            <label class="form-label">Tentukan lokasi di peta</label>
            <p class="text-muted small mb-2">
                Cari nama daerah atau alamat, lalu pilih hasil yang sesuai.
                Kamu juga bisa klik peta atau menggeser pin.
            </p>

            <div class="input-group mb-2">
                <input type="text"
                    class="form-control"
                    id="customerLocationSearch"
                    placeholder="Cari alamat atau nama daerah, misalnya Cibadak">
                <button type="button" class="btn btn-outline-primary"
                    id="customerMapSearch">Cari</button>
            </div>

            <div id="customerMapResults" class="list-group mb-2" hidden></div>

            <div class="d-flex gap-2 mb-2">
                <button type="button" class="btn btn-outline-secondary"
                    id="customerMapClear">Hapus titik</button>
            </div>

            <div id="customerMapStatus" class="small text-muted mb-2" aria-live="polite">
                Pilih lokasi pelanggan pada peta.
            </div>

            <div id="customerMap"
                data-search-url="{{ route('location.search') }}"
                data-reverse-url="{{ route('location.reverse') }}"
                data-farm-lat="{{ config('tunika.farm.lat') }}"
                data-farm-lng="{{ config('tunika.farm.lng') }}">
            </div>

            <input type="hidden" name="latitude" id="customerLatitude"
                value="{{ old('latitude', $customer->latitude) }}">

            <input type="hidden" name="longitude" id="customerLongitude"
                value="{{ old('longitude', $customer->longitude) }}">

            @error('latitude')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror

            @error('longitude')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">Simpan</button>
            <a class="btn btn-outline-secondary"
                href="{{ route('customers.index') }}">Batal</a>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mapBox = document.getElementById('customerMap');
    if (!mapBox || typeof L === 'undefined') return;

    const latInput = document.getElementById('customerLatitude');
    const lngInput = document.getElementById('customerLongitude');
    const searchInput = document.getElementById('customerLocationSearch');
    const searchButton = document.getElementById('customerMapSearch');
    const clearButton = document.getElementById('customerMapClear');
    const results = document.getElementById('customerMapResults');
    const status = document.getElementById('customerMapStatus');

    const farmLat = Number(mapBox.dataset.farmLat);
    const farmLng = Number(mapBox.dataset.farmLng);
    const savedLat = Number(latInput.value);
    const savedLng = Number(lngInput.value);
    const hasSavedPoint = latInput.value !== '' && lngInput.value !== '' &&
        Number.isFinite(savedLat) && Number.isFinite(savedLng);
    const center = hasSavedPoint ? [savedLat, savedLng] : [farmLat, farmLng];

    const map = L.map('customerMap').setView(center, hasSavedPoint ? 16 : 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    let marker = null, searchTimer = null, reverseTimer = null;
    let searchController = null, reverseController = null;

    async function updateAddress(lat, lng) {
        clearTimeout(reverseTimer);
        reverseTimer = setTimeout(async () => {
            if (reverseController) reverseController.abort();
            reverseController = new AbortController();
            status.textContent = 'Mencari alamat titik pin...';
            try {
                const url = new URL(mapBox.dataset.reverseUrl, window.location.origin);
                url.searchParams.set('lat', lat);
                url.searchParams.set('lng', lng);
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: reverseController.signal
                });
                const data = await response.json();
                if (!response.ok) throw new Error(data.pesan_error || 'Alamat belum ditemukan.');
                status.textContent = data.label
                    ? 'Alamat titik pin: ' + data.label
                    : 'Alamat tidak ditemukan. Koordinat tetap tersimpan.';
            } catch (error) {
                if (error.name !== 'AbortError') status.textContent = 'Alamat tidak dapat dimuat. Koordinat tetap tersimpan.';
            }
        }, 350);
    }

    function setPoint(point, zoom = 16) {
        const lat = Number(point.lat), lng = Number(point.lng);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
        const position = [lat, lng];
        if (!marker) {
            marker = L.marker(position, { draggable: true }).addTo(map);
            marker.on('dragend', () => setPoint(marker.getLatLng(), map.getZoom()));
        } else marker.setLatLng(position);
        map.setView(position, zoom);
        updateAddress(lat, lng);
    }

    if (hasSavedPoint) setPoint({ lat: savedLat, lng: savedLng });
    map.on('click', event => setPoint(event.latlng));

    async function searchAddress() {
        const query = searchInput.value.trim();
        if (query.length < 3) return;
        if (searchController) searchController.abort();
        searchController = new AbortController();
        results.hidden = false;
        results.innerHTML = '<div class="list-group-item small">Sedang mencari alamat...</div>';
        try {
            const url = new URL(mapBox.dataset.searchUrl, window.location.origin);
            url.searchParams.set('q', query);
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: searchController.signal
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.pesan_error || 'Pencarian gagal.');
            results.innerHTML = '';
            if (!data.length) {
                results.innerHTML = '<div class="list-group-item small text-muted">Alamat tidak ditemukan.</div>';
                return;
            }
            data.forEach(item => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'list-group-item list-group-item-action small text-start';
                button.textContent = item.label;
                button.addEventListener('click', () => {
                    setPoint(item);
                    searchInput.value = item.label;
                    results.hidden = true;
                    results.innerHTML = '';
                });
                results.appendChild(button);
            });
        } catch (error) {
            if (error.name !== 'AbortError') {
                results.innerHTML = '';
                const message = document.createElement('div');
                message.className = 'list-group-item small text-danger';
                message.textContent = error.message || 'Pencarian gagal.';
                results.appendChild(message);
            }
        }
    }

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        if (searchInput.value.trim().length < 3) {
            results.hidden = true;
            return;
        }
        searchTimer = setTimeout(searchAddress, 450);
    });
    searchButton.addEventListener('click', searchAddress);
    searchInput.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            clearTimeout(searchTimer);
            searchAddress();
        }
        if (event.key === 'Escape') results.hidden = true;
    });

    clearButton.addEventListener('click', () => {
        latInput.value = '';
        lngInput.value = '';
        if (marker) { map.removeLayer(marker); marker = null; }
        results.hidden = true;
        status.textContent = 'Titik dihapus. Silakan pilih lokasi kembali.';
    });

    setTimeout(() => map.invalidateSize(true), 300);
    window.addEventListener('resize', () => map.invalidateSize(true));
});
</script>
@endpush
