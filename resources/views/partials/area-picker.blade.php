{{--
    Pilih Kota/Kabupaten lalu Kecamatan. Kecamatan tersaring sesuai kota.
    Setelah kecamatan dipilih, tampil jarak dan minimal pesanan.
    Parameter: $areas (koleksi Area), $selectedId (area terpilih atau null).
--}}
@php
    $selected = $areas->firstWhere('id', (int) $selectedId);
    $cities = $areas->pluck('city')->unique()->sort()->values();
    $areaData = $areas->map(fn ($a) => ['id' => $a->id, 'city' => $a->city, 'district' => $a->district, 'km' => $a->distanceText(), 'min' => $a->minKg()])->values();
@endphp
@if ($areas->isEmpty())
    <div class="alert alert-warning mb-0">Belum ada area pengiriman yang terdaftar, jadi pesanan belum bisa diproses.</div>
@else
    <div class="row g-3" id="areaPicker">
        <div class="col-sm-6">
            <label class="form-label" for="city">Kota / Kabupaten</label>
            <select class="form-select @error('area_id') is-invalid @enderror" id="city">
                <option value="">Pilih kota atau kabupaten…</option>
                @foreach ($cities as $city)
                    <option value="{{ $city }}" @selected($selected?->city === $city)>{{ $city }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6">
            <label class="form-label" for="area_id">Kecamatan</label>
            <select class="form-select @error('area_id') is-invalid @enderror" id="area_id" name="area_id" aria-describedby="areaInfo">
                <option value="">Pilih kecamatan…</option>
            </select>
            @error('area_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12">
            <div id="areaInfo" class="small fw-semibold" aria-live="polite"></div>
        </div>
    </div>
    <script type="application/json" id="areaData">@json($areaData)</script>
    @push('scripts')
    <script>
        (function () {
            const areas = JSON.parse(document.getElementById('areaData').textContent);
            const city = document.getElementById('city');
            const district = document.getElementById('area_id');
            const info = document.getElementById('areaInfo');
            const selectedId = {{ (int) $selectedId }};

            function fillDistricts(keep) {
                district.innerHTML = '<option value="">' + (city.value ? 'Pilih kecamatan…' : 'Pilih kota dulu') + '</option>';
                areas.filter(a => a.city === city.value).forEach(a => {
                    const o = new Option(a.district, a.id, false, String(a.id) === String(keep));
                    district.add(o);
                });
                district.disabled = !city.value;
            }

            function showInfo() {
                const a = areas.find(x => String(x.id) === district.value);
                info.textContent = a ? 'Jarak sekitar ' + a.km + ' · minimal pesanan ' + a.min + ' kg' : '';
                document.dispatchEvent(new CustomEvent('areachange', { detail: { min: a ? a.min : 0, id: a ? String(a.id) : '', district: a ? a.district : '', city: a ? a.city : '', km: a ? a.km : '' } }));
            }

            city.addEventListener('change', () => { fillDistricts(null); showInfo(); });
            district.addEventListener('change', showInfo);
            fillDistricts(selectedId || null);
            showInfo();
        })();
    </script>
    @endpush
@endif
