@extends('layouts.public')

@section('title', 'Daftar Pelanggan')

@push('styles')
<style>
    #registerMap {
        height: 340px;
        width: 100%;
        border-radius: 12px;
        overflow: hidden;
        background: #f2f4ef;
    }
    .map-help { font-size: .875rem; color: #6c757d; }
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
                        <label class="form-label fw-semibold" for="locationSearch">Cari Lokasi Pengiriman</label>
                        <p class="map-help mb-2">
                            Ketik alamat atau nama tempat. Pilih rekomendasi Google Maps yang muncul.
                        </p>

                        <input type="text" id="locationSearch" class="form-control mb-2"
                               placeholder="Contoh: Cibadak, Sukabumi"
                               autocomplete="off">

                        <div id="registerMap"
                             data-farm-lat="{{ config('tunika.farm.lat', '-6.8800418018873') }}"
                             data-farm-lng="{{ config('tunika.farm.lng', '106.77580288543375') }}">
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
                            Pilih alamat dari rekomendasi, lalu sesuaikan pin pada peta jika diperlukan.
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
<script>
function initRegisterMap() {
    const mapElement = document.getElementById('registerMap');
    const searchInput = document.getElementById('locationSearch');
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const errorBox = document.getElementById('mapError');

    const farmLat = Number(mapElement.dataset.farmLat || -6.8800418);
    const farmLng = Number(mapElement.dataset.farmLng || 106.7758029);
    const oldLat = Number(latInput.value);
    const oldLng = Number(lngInput.value);
    const hasOldPoint = latInput.value !== '' && lngInput.value !== ''
        && Number.isFinite(oldLat) && Number.isFinite(oldLng);

    const initialPoint = hasOldPoint
        ? { lat: oldLat, lng: oldLng }
        : { lat: farmLat, lng: farmLng };

    const map = new google.maps.Map(mapElement, {
        center: initialPoint,
        zoom: hasOldPoint ? 17 : 14,
        mapTypeControl: false,
        streetViewControl: false,
        fullscreenControl: true
    });

    const marker = new google.maps.Marker({
        map,
        position: initialPoint,
        draggable: true,
        title: 'Lokasi pengiriman'
    });

    function savePoint(point) {
        latInput.value = Number(point.lat()).toFixed(7);
        lngInput.value = Number(point.lng()).toFixed(7);
    }

    function moveToPlace(place) {
        if (!place.geometry || !place.geometry.location) {
            errorBox.hidden = false;
            errorBox.textContent = 'Lokasi tidak memiliki koordinat. Coba pilih hasil pencarian lain.';
            return;
        }

        const position = place.geometry.location;
        map.setCenter(position);
        map.setZoom(17);
        marker.setPosition(position);
        savePoint(position);
        errorBox.hidden = true;
    }

    savePoint(marker.getPosition());

    const autocomplete = new google.maps.places.Autocomplete(searchInput, {
        componentRestrictions: { country: 'id' },
        fields: ['geometry', 'formatted_address', 'name'],
        types: ['geocode', 'establishment']
    });

    autocomplete.bindTo('bounds', map);
    autocomplete.addListener('place_changed', function () {
        const place = autocomplete.getPlace();
        moveToPlace(place);
    });

    marker.addListener('dragend', function () {
        savePoint(marker.getPosition());
    });

    map.addListener('click', function (event) {
        marker.setPosition(event.latLng);
        savePoint(event.latLng);
    });

    window.addEventListener('resize', function () {
        google.maps.event.trigger(map, 'resize');
        map.setCenter(marker.getPosition());
    });
}

window.initRegisterMap = initRegisterMap;
</script>

@if (config('tunika.google_maps.browser_key'))
    <script async defer
        src="https://maps.googleapis.com/maps/api/js?key={{ urlencode(config('tunika.google_maps.browser_key')) }}&libraries=places&callback=initRegisterMap&loading=async&v=weekly">
    </script>
@else
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const box = document.getElementById('mapError');
            if (box) {
                box.hidden = false;
                box.textContent = 'Google Maps belum dikonfigurasi. Tambahkan GOOGLE_MAPS_API_KEY ke file .env terlebih dahulu.';
            }
        });
    </script>
@endif
@endpush
