@extends('layouts.public')

@section('title', 'Daftar Pelanggan')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<style>
    #registerMap {
        height: 340px;
        width: 100%;
        border-radius: 12px;
        overflow: hidden;
        background: #f2f4ef;
    }
    .map-help { font-size: .875rem; color: #6c757d; }
    #registerMapResults { max-height: 190px; overflow-y: auto; }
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

                    {{-- Alamat diisi otomatis dari hasil pencarian atau titik pin peta. --}}
                    <input type="hidden" name="address" id="address" value="{{ old('address') }}">

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="locationSearch">Cari Lokasi Pengiriman</label>
                        <p class="map-help mb-2">
                            Ketik alamat atau nama tempat, lalu pilih saran pencarian. Kamu juga bisa menggeser pin.
                        </p>

                        <input type="search" id="locationSearch" class="form-control mb-2"
                               placeholder="Contoh: Cibadak, Sukabumi"
                               autocomplete="off">
                        <div id="registerMapResults" class="list-group mb-2" hidden></div>

                        <div id="registerMap"
                             data-search-url="{{ route('location.search') }}"
                             data-reverse-url="{{ route('location.reverse') }}"
                             data-farm-lat="{{ config('tunika.farm.lat', '-6.8800418018873') }}"
                             data-farm-lng="{{ config('tunika.farm.lng', '106.77580288543375') }}">
                        </div>
                        <div id="registerMapStatus" class="small text-muted mt-2" aria-live="polite">
                            Pilih lokasi pada peta atau cari alamat di atas.
                        </div>

                        <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                        <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">

                        @error('latitude')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                        @error('longitude')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror

                        <small class="map-help d-block mt-2">
                            Alamat titik pin akan ditampilkan di sini. Pastikan lokasinya sudah tepat.
                        </small>
                        <div id="mapError" class="alert alert-warning small mt-2 mb-0" hidden></div>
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
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mapElement = document.getElementById('registerMap');
    if (!mapElement || typeof L === 'undefined') return;

    const searchInput = document.getElementById('locationSearch');
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const addressInput = document.getElementById('address');
    const results = document.getElementById('registerMapResults');
    const status = document.getElementById('registerMapStatus');
    const errorBox = document.getElementById('mapError');

    const farm = [
        Number(mapElement.dataset.farmLat || -6.8800418),
        Number(mapElement.dataset.farmLng || 106.7758029)
    ];
    const oldPoint = [Number(latInput.value), Number(lngInput.value)];
    const hasOldPoint = latInput.value !== '' && lngInput.value !== '' &&
        oldPoint.every(Number.isFinite);

    const map = L.map(mapElement).setView(hasOldPoint ? oldPoint : farm, hasOldPoint ? 16 : 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    let marker = null;
    let reverseTimer = null;
    let searchTimer = null;
    let searchController = null;
    let reverseController = null;

    async function updateAddress(lat, lng) {
        clearTimeout(reverseTimer);
        reverseTimer = setTimeout(async function () {
            if (reverseController) reverseController.abort();
            reverseController = new AbortController();
            status.textContent = 'Mencari alamat titik pin...';
            try {
                const url = new URL(mapElement.dataset.reverseUrl, window.location.origin);
                url.searchParams.set('lat', lat);
                url.searchParams.set('lng', lng);
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: reverseController.signal
                });
                const data = await response.json();
                if (!response.ok) throw new Error(data.pesan_error || 'Alamat belum dapat ditemukan.');
                if (data.label && addressInput) addressInput.value = data.label;
                status.textContent = data.label
                    ? 'Alamat titik pin: ' + data.label
                    : 'Alamat tidak ditemukan. Koordinat pin tetap tersimpan.';
            } catch (error) {
                if (error.name !== 'AbortError') {
                    status.textContent = 'Alamat belum dapat dimuat. Koordinat pin tetap tersimpan.';
                }
            }
        }, 350);
    }

    function setPoint(point, zoom = 16) {
        const lat = Number(point.lat);
        const lng = Number(point.lng);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
        const position = [lat, lng];

        if (!marker) {
            marker = L.marker(position, { draggable: true }).addTo(map);
            marker.on('dragend', function () {
                const p = marker.getLatLng();
                setPoint(p, map.getZoom());
            });
        } else {
            marker.setLatLng(position);
        }
        map.setView(position, zoom);
        if (errorBox) errorBox.hidden = true;
        updateAddress(lat, lng);
    }

    if (hasOldPoint) setPoint({ lat: oldPoint[0], lng: oldPoint[1] });
    map.on('click', event => setPoint(event.latlng));

    async function searchAddress() {
        const q = searchInput.value.trim();
        if (q.length < 3) {
            results.hidden = true;
            status.textContent = 'Ketik minimal 3 karakter untuk mencari alamat.';
            return;
        }
        if (searchController) searchController.abort();
        searchController = new AbortController();
        results.hidden = false;
        results.innerHTML = '<div class="list-group-item small">Mencari alamat...</div>';
        try {
            const url = new URL(mapElement.dataset.searchUrl, window.location.origin);
            url.searchParams.set('q', q);
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: searchController.signal
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.pesan_error || 'Pencarian alamat gagal.');
            results.innerHTML = '';
            if (!data.length) {
                results.innerHTML = '<div class="list-group-item small text-muted">Alamat tidak ditemukan. Coba kata kunci lain.</div>';
                return;
            }
            data.forEach(item => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'list-group-item list-group-item-action small text-start';
                button.textContent = item.label;
                button.addEventListener('click', () => {
                    setPoint(item);
                    if (addressInput) addressInput.value = item.label || '';
                    results.hidden = true;
                    results.innerHTML = '';
                    searchInput.value = item.label;
                });
                results.appendChild(button);
            });
            status.textContent = 'Pilih alamat yang paling sesuai.';
        } catch (error) {
            if (error.name !== 'AbortError') {
                results.innerHTML = '<div class="list-group-item small text-danger"></div>';
                results.firstElementChild.textContent = error.message || 'Pencarian gagal.';
            }
        }
    }

    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        const q = searchInput.value.trim();
        if (q.length < 3) {
            results.hidden = true;
            return;
        }
        searchTimer = setTimeout(searchAddress, 450);
    });
    searchInput.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            clearTimeout(searchTimer);
            searchAddress();
        }
        if (event.key === 'Escape') results.hidden = true;
    });

    setTimeout(() => map.invalidateSize(true), 250);
    window.addEventListener('resize', () => map.invalidateSize(true));
});
</script>
@endpush
