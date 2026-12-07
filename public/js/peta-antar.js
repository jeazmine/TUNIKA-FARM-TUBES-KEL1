// Pemilih titik antar. Peta memakai Leaflet lokal + tile OpenStreetMap; pencarian alamat lewat server Laravel.
(function () {
    const box = document.getElementById('mapPicker');
    if (!box) return;

    const $ = id => document.getElementById(id);
    const latInput = $('lat'), lngInput = $('lng');
    const results = $('mapResults'), status = $('mapStatus'), clearBtn = $('mapClear'), query = $('mapQuery');
    let map = null, marker = null, loaded = 0, failed = 0;

    function unavailable() {
        box.hidden = true;
        $('mapOffline').hidden = false;
        setPoint(null);
    }

    // Simpan titik di input tersembunyi lalu beri tahu ringkasan pesanan.
    function setPoint(point, zoom) {
        latInput.value = point ? Number(point.lat).toFixed(7) : '';
        lngInput.value = point ? Number(point.lng).toFixed(7) : '';
        clearBtn.hidden = !point;
        status.textContent = point ? 'Titik antar sudah ditandai. Geser bila kurang pas.' : 'Klik peta untuk menaruh titik. Titik bisa digeser.';

        if (map) {
            if (!point && marker) { marker.remove(); marker = null; }
            if (point) {
                const at = [Number(point.lat), Number(point.lng)];
                if (!marker) {
                    marker = L.marker(at, { draggable: true, alt: 'Titik antar' }).addTo(map);
                    marker.on('dragend', () => setPoint(marker.getLatLng()));
                } else {
                    marker.setLatLng(at);
                }
                if (zoom) map.setView(at, zoom);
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

        const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors',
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
        if (q.length < 3) { status.textContent = 'Ketik minimal 3 huruf lalu tekan Cari.'; return; }

        const button = $('mapSearch');
        button.disabled = true;
        status.textContent = 'Mencari…';
        results.hidden = true;
        results.innerHTML = '';
        try {
            const res = await fetch(box.dataset.searchUrl + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
            if (res.status === 429) throw new Error('Terlalu sering mencari. Tunggu sebentar lalu coba lagi.');
            const data = await res.json();
            if (!res.ok) throw new Error(data.pesan_error || 'Pencarian gagal. Coba lagi.');
            data.forEach(item => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'list-group-item list-group-item-action small';
                b.textContent = item.label;
                b.addEventListener('click', () => { results.hidden = true; setPoint(item, 16); });
                results.appendChild(b);
            });
            results.hidden = data.length === 0;
            status.textContent = data.length ? 'Pilih salah satu hasil.' : 'Alamat tidak ditemukan. Coba kata lain, atau klik langsung di peta.';
        } catch (e) {
            status.textContent = e instanceof TypeError || e instanceof SyntaxError ? 'Pencarian gagal. Periksa koneksi internet.' : e.message;
        } finally {
            button.disabled = false;
        }
    }

    $('mapSearch').addEventListener('click', search);
    // Enter di kotak cari tidak boleh mengirim form pesanan.
    query.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); search(); } });
    clearBtn.addEventListener('click', () => setPoint(null));
    $('mapLocate').addEventListener('click', () => {
        if (!navigator.geolocation) { status.textContent = 'Browser ini tidak mendukung lokasi otomatis.'; return; }
        status.textContent = 'Mengambil lokasimu…';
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
