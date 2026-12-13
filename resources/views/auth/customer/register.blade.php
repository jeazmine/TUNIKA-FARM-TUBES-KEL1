@extends('layouts.public')

@section('title', 'Daftar Pelanggan')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    #registerMap {
        height: 320px;
        width: 100%;
        border-radius: 12px;
        overflow: hidden;
        position: relative;
        z-index: 1;
    }

    #registerMap img,
    #registerMap .leaflet-tile {
        max-width: none !important;
        max-height: none !important;
    }

    #locationResults {
        max-height: 220px;
        overflow-y: auto;
    }
</style>
@endpush

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-7 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <img src="{{ asset('img/logo.png') }}" alt="Tunika Farm"
                         style="width: 85px; height: 85px; object-fit: contain;">
                    <h3 class="fw-bold mt-3">Buat Akun</h3>
                    <p class="text-muted">Daftar untuk mulai memesan sayuran segar Tunika Farm.</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('customer.register.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control"
                               value="{{ old('name') }}" placeholder="Masukkan nama lengkap" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor WhatsApp</label>
                        <input type="tel" name="whatsapp" class="form-control"
                               value="{{ old('whatsapp') }}" placeholder="08xxxxxxxxxx" required>
                        <small class="text-muted">Gunakan nomor WhatsApp aktif.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat / Patokan</label>
                        <textarea name="address" class="form-control" rows="3"
                                  placeholder="Contoh: Rumah pagar hitam, dekat masjid"
                                  required>{{ old('address') }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tentukan Lokasi Pengiriman</label>
                        <p class="small text-muted mb-2">
                            Cari alamat atau klik peta untuk menentukan titik lokasi rumah.
                        </p>

                        <div class="input-group mb-2">
                            <input type="text" id="locationSearch" class="form-control"
                                   placeholder="Cari alamat atau nama tempat">
                            <button type="button" id="searchLocation" class="btn btn-outline-success">Cari</button>
                        </div>

                        <div id="locationResults" class="list-group mb-3"></div>

                        <div id="registerMap"
                             data-search-url="{{ route('location.search') }}"
                             data-farm-lat="{{ env('FARM_LAT', '-6.8800418018873') }}"
                             data-farm-lng="{{ env('FARM_LNG', '106.77580288543375') }}">
                        </div>

                        <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                        <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">

                        @error('latitude')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                        @error('longitude')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror

                        <small class="text-muted d-block mt-2">
                            Pastikan pin berada tepat di lokasi pengiriman.
                        </small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control"
                               placeholder="Minimal 8 karakter" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" class="form-control"
                               placeholder="Ulangi password" required>
                    </div>

                    <button type="submit" class="btn btn-success w-100 py-2">Daftar Sekarang</button>
                </form>

                <div class="text-center mt-4">
                    <span class="text-muted">Sudah punya akun?</span>
                    <a href="{{ route('customer.login') }}"
                       class="text-success fw-semibold text-decoration-none">Masuk di sini</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mapElement = document.getElementById('registerMap');
    if (!mapElement || typeof L === 'undefined') {
        console.error('Elemen peta atau library Leaflet tidak ditemukan.');
        return;
    }

    const farmLat = Number(mapElement.dataset.farmLat);
    const farmLng = Number(mapElement.dataset.farmLng);
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const resultsBox = document.getElementById('locationResults');
    const searchInput = document.getElementById('locationSearch');
    const searchButton = document.getElementById('searchLocation');

    const oldLat = Number(latInput.value);
    const oldLng = Number(lngInput.value);
    const hasOldLocation = latInput.value !== '' && lngInput.value !== '' &&
        Number.isFinite(oldLat) && Number.isFinite(oldLng);

    const initialPosition = hasOldLocation ? [oldLat, oldLng] : [farmLat, farmLng];
    const map = L.map('registerMap').setView(initialPosition, hasOldLocation ? 17 : 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    const marker = L.marker(initialPosition, { draggable: true }).addTo(map);

    function updateCoordinates(position) {
        latInput.value = Number(position.lat).toFixed(7);
        lngInput.value = Number(position.lng).toFixed(7);
    }

    function selectLocation(location) {
        const position = { lat: Number(location.lat), lng: Number(location.lng) };
        if (!Number.isFinite(position.lat) || !Number.isFinite(position.lng)) {
            alert('Koordinat lokasi tidak valid.');
            return;
        }
        marker.setLatLng(position);
        map.setView(position, 17);
        updateCoordinates(position);
        resultsBox.innerHTML = '';
    }

    updateCoordinates(marker.getLatLng());

    marker.on('dragend', function () {
        updateCoordinates(marker.getLatLng());
    });

    map.on('click', function (event) {
        marker.setLatLng(event.latlng);
        updateCoordinates(event.latlng);
    });

    async function searchLocation() {
        const query = searchInput.value.trim();
        if (query.length < 3) {
            resultsBox.innerHTML = '';
            alert('Masukkan minimal 3 karakter untuk pencarian.');
            return;
        }

        searchButton.disabled = true;
        searchButton.textContent = 'Mencari...';
        resultsBox.innerHTML = '<div class="list-group-item">Sedang mencari lokasi...</div>';

        try {
            const url = new URL(mapElement.dataset.searchUrl, window.location.origin);
            url.searchParams.set('q', query);

            const response = await fetch(url, {
                headers: { 'Accept': 'application/json' }
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.pesan_error || 'Pencarian lokasi gagal. Silakan coba lagi.');
            }

            if (!Array.isArray(result) || result.length === 0) {
                resultsBox.innerHTML = '<div class="list-group-item text-muted">Lokasi tidak ditemukan.</div>';
                return;
            }

            resultsBox.innerHTML = '';
            result.forEach(function (location) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'list-group-item list-group-item-action text-start';
                button.textContent = location.label || 'Lokasi tanpa nama';
                button.addEventListener('click', function () {
                    selectLocation(location);
                });
                resultsBox.appendChild(button);
            });
        } catch (error) {
            console.error('Pencarian lokasi:', error);
            resultsBox.innerHTML = '';
            const message = document.createElement('div');
            message.className = 'list-group-item text-danger';
            message.textContent = error.message || 'Gagal mencari lokasi. Silakan coba lagi.';
            resultsBox.appendChild(message);
        } finally {
            searchButton.disabled = false;
            searchButton.textContent = 'Cari';
        }
    }

    searchButton.addEventListener('click', searchLocation);
    searchInput.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            searchLocation();
        }
    });

    setTimeout(function () {
        map.invalidateSize(true);
    }, 300);

    window.addEventListener('resize', function () {
        map.invalidateSize(true);
    });
});
</script>
@endpush
