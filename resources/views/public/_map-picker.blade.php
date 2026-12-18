{{-- Titik pengiriman wajib ditentukan melalui peta. --}}
<input type="hidden" name="lat" id="lat" value="{{ old('lat') }}">
<input type="hidden" name="lng" id="lng" value="{{ old('lng') }}">

<details class="map-picker" id="mapPicker"
         data-search-url="{{ route('location.search') }}"
         data-reverse-url="{{ route('location.reverse') }}"
         data-farm-lat="{{ config('tunika.farm.lat') }}"
         data-farm-lng="{{ config('tunika.farm.lng') }}"
         open>
    <summary>
        Tandai lokasi pengiriman
        <span class="text-danger fw-normal">(wajib)</span>
    </summary>

    <div class="d-flex flex-column gap-2 pt-2">
        <div class="input-group">
            <input type="search"
                   class="form-control"
                   id="mapQuery"
                   maxlength="150"
                   placeholder="Cari alamat, nama jalan, atau tempat"
                   aria-label="Cari alamat">

            <button class="btn btn-outline-primary"
                    type="button"
                    id="mapSearch">
                Cari
            </button>
        </div>

        <div id="mapResults" class="list-group map-results" hidden></div>

        <div id="mapCanvas"
             class="map-canvas"
             role="application"
             aria-label="Peta lokasi pengiriman. Klik peta untuk menentukan titik.">
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-sm btn-outline-secondary"
                    type="button"
                    id="mapLocate">
                Pakai lokasi saya
            </button>

            <button class="btn btn-sm btn-outline-secondary"
                    type="button"
                    id="mapClear"
                    hidden>
                Hapus titik
            </button>
        </div>

        <div class="small text-muted"
             id="mapAddress" aria-live="polite"></div>
        <div class="small text-muted"
             id="mapStatus"
             aria-live="polite">
            Klik peta untuk menentukan lokasi pengiriman.
        </div>
    </div>
</details>

<div class="small text-danger" id="mapOffline" hidden>
    Peta tidak tersedia. Periksa koneksi internet untuk menentukan titik pengiriman.
</div>
