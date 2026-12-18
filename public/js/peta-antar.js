// Pemilih titik antar: Leaflet + OpenStreetMap, Photon untuk pencarian dan alamat pin.
(function () {
    const box = document.getElementById('mapPicker');
    if (!box) return;

    const $ = id => document.getElementById(id);
    const latInput = $('lat'), lngInput = $('lng');
    const results = $('mapResults'), status = $('mapStatus'), address = $('mapAddress');
    const clearBtn = $('mapClear'), query = $('mapQuery');
    let map = null, marker = null, loaded = 0, failed = 0;
    let searchTimer = null, reverseTimer = null;
    let searchController = null, reverseController = null;

    function unavailable() {
        box.hidden = true;
        $('mapOffline').hidden = false;
        setPoint(null);
    }

    async function updateAddress(lat, lng) {
        clearTimeout(reverseTimer);
        reverseTimer = setTimeout(async () => {
            if (reverseController) reverseController.abort();
            reverseController = new AbortController();
            address.textContent = 'Mencari alamat titik pin...';
            try {
                const url = new URL(box.dataset.reverseUrl, window.location.origin);
                url.searchParams.set('lat', lat);
                url.searchParams.set('lng', lng);
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: reverseController.signal
                });
                const data = await response.json();
                if (!response.ok) throw new Error(data.pesan_error || 'Alamat belum dapat ditemukan.');
                address.textContent = data.label
                    ? 'Alamat titik pin: ' + data.label
                    : 'Alamat tidak ditemukan. Koordinat tetap tersimpan.';
            } catch (error) {
                if (error.name !== 'AbortError') {
                    address.textContent = 'Alamat tidak dapat dimuat. Koordinat pin tetap tersimpan.';
                }
            }
        }, 400);
    }

    // Simpan koordinat pin lalu perbarui alamatnya; rumus ongkir tetap memakai koordinat ini.
    function setPoint(point, zoom) {
        latInput.value = point ? Number(point.lat).toFixed(7) : '';
        lngInput.value = point ? Number(point.lng).toFixed(7) : '';
        clearBtn.hidden = !point;
        status.textContent = point
            ? 'Titik antar sudah ditandai. Geser bila kurang pas.'
            : 'Klik peta untuk menaruh titik. Titik bisa digeser.';
        if (map) {
            if (!point && marker) { marker.remove(); marker = null; }
            if (point) {
                const at = [Number(point.lat), Number(point.lng)];
                if (!marker) {
                    marker = L.marker(at, { draggable: true, alt: 'Titik antar' }).addTo(map);
                    marker.on('dragend', () => setPoint(marker.getLatLng(), map.getZoom()));
                } else marker.setLatLng(at);
                if (zoom) map.setView(at, zoom);
                updateAddress(at[0], at[1]);
            } else {
                address.textContent = '';
                clearTimeout(reverseTimer);
                if (reverseController) reverseController.abort();
            }
        }
        document.dispatchEvent(new CustomEvent('lokasiberubah'));
    }

    function init() {
        if (map) { map.invalidateSize(); return; }
        if (!window.L || navigator.onLine === false) { unavailable(); return; }

        const farm = [parseFloat(box.dataset.farmLat), parseFloat(box.dataset.farmLng)];
        const hasFarm = farm.every(Number.isFinite);
        map = L.map('mapCanvas').setView(hasFarm ? farm : [-2.5, 118], hasFarm ? 12 : 4);
        const tiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19, attribution: '© OpenStreetMap contributors'
        });
        tiles.on('tileload', () => loaded++);
        tiles.on('tileerror', () => { if (++failed >= 3 && loaded === 0) unavailable(); });
        tiles.addTo(map);
        map.on('click', e => setPoint(e.latlng));
        if (latInput.value && lngInput.value) setPoint({ lat: latInput.value, lng: lngInput.value }, 16);
        new ResizeObserver(() => map.invalidateSize()).observe($('mapCanvas'));
    }

    async function search() {
        const q = query.value.trim();
        if (q.length < 3) {
            status.textContent = 'Ketik minimal 3 karakter untuk mencari alamat.';
            results.hidden = true;
            return;
        }
        if (searchController) searchController.abort();
        searchController = new AbortController();
        status.textContent = 'Mencari alamat...';
        results.hidden = false;
        results.innerHTML = '<div class="list-group-item small">Mencari...</div>';
        try {
            const url = new URL(box.dataset.searchUrl, window.location.origin);
            url.searchParams.set('q', q);
            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: searchController.signal
            });
            const data = await res.json();
            if (res.status === 429) throw new Error('Terlalu sering mencari. Tunggu sebentar.');
            if (!res.ok) throw new Error(data.pesan_error || 'Pencarian gagal.');
            results.innerHTML = '';
            if (!data.length) {
                results.innerHTML = '<div class="list-group-item small text-muted">Alamat tidak ditemukan. Coba kata lain.</div>';
                return;
            }
            data.forEach(item => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'list-group-item list-group-item-action small text-start';
                button.textContent = item.label;
                button.addEventListener('click', () => {
                    results.hidden = true;
                    setPoint(item, 16);
                    query.value = item.label;
                });
                results.appendChild(button);
            });
            status.textContent = 'Pilih salah satu hasil pencarian.';
        } catch (error) {
            if (error.name !== 'AbortError') {
                results.innerHTML = '';
                const message = document.createElement('div');
                message.className = 'list-group-item small text-danger';
                message.textContent = error.message || 'Pencarian gagal.';
                results.appendChild(message);
                results.hidden = false;
            }
        }
    }

    $('mapSearch').addEventListener('click', search);
    query.addEventListener('input', () => {
        clearTimeout(searchTimer);
        if (query.value.trim().length < 3) { results.hidden = true; return; }
        searchTimer = setTimeout(search, 450);
    });
    query.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); clearTimeout(searchTimer); search(); }
        if (e.key === 'Escape') results.hidden = true;
    });
    clearBtn.addEventListener('click', () => setPoint(null));
    $('mapLocate').addEventListener('click', () => {
        if (!navigator.geolocation) { status.textContent = 'Browser tidak mendukung lokasi otomatis.'; return; }
        status.textContent = 'Mengambil lokasi...';
        navigator.geolocation.getCurrentPosition(
            pos => setPoint({ lat: pos.coords.latitude, lng: pos.coords.longitude }, 16),
            () => { status.textContent = 'Lokasi tidak bisa diambil. Izinkan akses lokasi atau klik peta.'; },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });

    box.addEventListener('toggle', () => { if (box.open) init(); });
    if (navigator.onLine === false) unavailable();
    else if (box.open) init();
})();
