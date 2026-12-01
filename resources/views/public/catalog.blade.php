@extends('layouts.public')
@section('title', 'Pesan Sayur')
@section('bodyClass', 'page-catalog')

@section('hero')
@php
    $highlight = $products->first();
    $tableCount = \App\Models\ProductionTable::count();
    $hasPhoto = file_exists(public_path('images/hero-kebun.jpg'));
@endphp
<section class="hero-stage" aria-labelledby="heroTitle">
    <div class="container hero-grid">
        {{-- Kolom kiri: pesan utama dan aksi --}}
        <div class="hero-left">
            <div class="hero-eyebrow" data-load style="--i:1">Sayur Hidroponik</div>
            <h1 class="hero-title" id="heroTitle" data-load style="--i:2">
                <span class="hero-light">Segar Dipetik</span>
                <span>Langsung dari</span>
                <span><mark class="hero-mark">Kebun</mark> Kami</span>
            </h1>
            <p class="hero-lead" data-load style="--i:3">Selada keriting hijau dan pakcoy dari {{ $tableCount }} meja hidroponik Tunika Farm. Dikirim setiap Senin, Rabu, dan Jumat.</p>
            <div class="hero-actions" data-load style="--i:4">
                <a class="btn btn-primary rounded-pill hero-btn" href="#pesan">Pesan Sekarang</a>
            </div>
        </div>

        {{-- Kolom tengah: foto vertikal setinggi hero --}}
        <div class="hero-media">
            @if ($hasPhoto)
                <img class="hero-media-photo" data-load style="--i:5" src="{{ asset('images/hero-kebun.jpg') }}" alt="Selada hidroponik di meja produksi Tunika Farm" fetchpriority="high">
            @else
                {{-- ganti dengan foto asli kebun Tunika Farm: simpan di public/images/hero-kebun.jpg, blok ini otomatis memakainya --}}
                <img class="hero-media-cutout" data-load style="--i:5" src="{{ asset('img/sayur-hero.webp') }}" width="1000" height="746" alt="Pakcoy dan selada keriting segar dari kebun Tunika Farm" fetchpriority="high">
            @endif
        </div>

        {{-- Kolom kanan: goresan hiasan dan sorotan produk dari data asli --}}
        <div class="hero-right">
            @if ($highlight)
                <div class="hero-feature" data-load style="--i:6">
                    <h2 class="hero-feature-name">{{ $highlight->name }}</h2>
                    <div class="hero-feature-meta">{{ rupiah($highlight->price_per_kg) }}/kg · {{ $highlight->stock_kg > 0 ? 'stok '.fmt_kg($highlight->stock_kg) : 'stok habis' }}</div>
                    <p class="hero-feature-text">{{ $highlight->name }} ditanam hidroponik di Tunika Farm dan dikirim setiap Senin, Rabu, atau Jumat. Pilih sayurnya di bawah, isi alamat, lalu bayar transfer langsung di website ini.</p>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

@section('content')
@php
    // Jika ada error validasi, bagian form langsung tampil tanpa animasi supaya pesan error terlihat.
    $rv = fn (int $delay = 0) => $errors->any() ? '' : 'data-reveal data-reveal-delay="'.$delay.'"';
@endphp
<section id="pesan" class="hero-order" aria-labelledby="pesanTitle">
    <h2 class="hero-order-title" id="pesanTitle" {!! $rv(0) !!}>Pesan Sayur</h2>
    <p class="hero-order-note" {!! $rv(80) !!}>Pilih sayur dulu, lalu isi alamat pengiriman. Minimal pesanan mengikuti jarak alamatmu ke kebun: {{ \App\Models\Area::MIN_KG_NEAR }} kg sampai {{ \App\Models\Area::FAR_KM }} km, {{ \App\Models\Area::MIN_KG_FAR }} kg jika lebih jauh. Harga sama untuk semua pembeli, pembayaran lewat transfer setelah memesan.</p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">Pesanan belum terkirim. Periksa isian yang ditandai merah.</div>
    @endif

    <form method="POST" action="{{ route('catalog.order') }}" id="orderForm" novalidate>
        @csrf
        <div class="row g-4 align-items-start">
            {{-- Langkah 1: katalog. Klik kartu untuk memilih, klik lagi untuk membatalkan. --}}
            <section class="col-lg-7" aria-labelledby="stepSayur" id="katalog">
                <h3 class="order-step" id="stepSayur" {!! $rv(0) !!}><span>1</span> Pilih sayur</h3>
                @error('qty') <div class="alert alert-warning" role="alert">{{ $message }}</div> @enderror
                <div class="row g-3">
                    @forelse ($products as $product)
                        <div class="col-md-6" {!! $rv($loop->index * 80) !!}>
                            <label class="product-pick" for="pick-{{ $product->id }}">
                                <input class="product-pick-input" type="checkbox" id="pick-{{ $product->id }}" data-id="{{ $product->id }}"
                                       @checked((float) str_replace(',', '.', (string) old('qty.'.$product->id, 0)) > 0) @disabled($product->stock_kg <= 0)>
                                <span class="card h-100 overflow-hidden">
                                    <span class="product-visual {{ $loop->even ? 'alt' : '' }}">
                                        @include('partials.leaf', ['size' => 56, 'color' => '#1F5A37'])
                                        @if ($product->stock_kg > 0)
                                            <span class="badge text-bg-light text-success">Stok {{ fmt_kg($product->stock_kg) }}</span>
                                        @else
                                            <span class="badge text-bg-danger">Stok habis</span>
                                        @endif
                                    </span>
                                    <span class="card-body d-flex flex-column gap-2">
                                        <span class="d-flex justify-content-between align-items-baseline gap-2">
                                            <span class="h6 mb-0">{{ $product->name }}</span>
                                            <span class="fw-bold text-nowrap" style="color: var(--tf-green)">{{ rupiah($product->price_per_kg) }}/kg</span>
                                        </span>
                                        <span class="product-pick-state" data-state-for="{{ $product->id }}">{{ $product->stock_kg > 0 ? 'Klik untuk memilih' : 'Tidak tersedia' }}</span>
                                    </span>
                                </span>
                            </label>
                        </div>
                    @empty
                        <div class="col-12"><div class="card card-body text-center text-muted">Belum ada sayur yang dijual.</div></div>
                    @endforelse
                </div>
            </section>

            <aside class="col-lg-5">
                <div class="card order-summary" {!! $rv(120) !!}>
                    <div class="card-body d-flex flex-column gap-3">
                        <div id="emptyPick" class="order-hint" role="status">Klik sayur di sebelah kiri untuk mulai memesan.</div>

                        {{-- Langkah 2: data pemesan dan alamat. Terkunci sampai ada sayur dipilih. --}}
                        <fieldset class="order-fieldset" id="stepAlamat">
                            <legend class="order-step"><span>2</span> Data pemesan dan alamat</legend>
                            <div class="d-flex flex-column gap-3">
                                <div>
                                    <label class="form-label" for="name">Nama pemesan</label>
                                    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="Nama kamu atau nama usaha" autocomplete="organization">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <label class="form-label" for="whatsapp">Nomor WhatsApp</label>
                                    <input class="form-control @error('whatsapp') is-invalid @enderror" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" inputmode="tel" placeholder="08xxxxxxxxxx" autocomplete="tel">
                                    @error('whatsapp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                @include('partials.area-picker', ['areas' => $areas, 'selectedId' => old('area_id')])
                                <div id="addressPreview" class="address-preview" aria-live="off">Alamat akan terbentuk dari kecamatan, kota, dan patokan.</div>
                                <div>
                                    <label class="form-label" for="landmark">Patokan lokasi</label>
                                    <input class="form-control @error('landmark') is-invalid @enderror" id="landmark" name="landmark" value="{{ old('landmark') }}" maxlength="150" placeholder="Nama jalan, nomor, warna pagar, atau dekat warung">
                                    @error('landmark') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </fieldset>

                        {{-- Langkah 3: jumlah mulai dari minimal area, lalu tanggal kirim dan catatan. --}}
                        <fieldset class="order-fieldset" id="stepJumlah">
                            <legend class="order-step"><span>3</span> Jumlah dan pengiriman</legend>
                            <div class="d-flex flex-column gap-3">
                                <div id="minHint" class="small fw-semibold text-success-emphasis" aria-live="polite"></div>
                                @foreach ($products as $product)
                                    <div data-qty-row="{{ $product->id }}" hidden>
                                        <label class="form-label" for="qty-{{ $product->id }}">{{ $product->name }} (kg)</label>
                                        <div class="input-group qty-group">
                                            <button class="btn btn-outline-secondary" type="button" data-qty-step="-1" data-target="qty-{{ $product->id }}" aria-label="Kurangi {{ $product->name }} 1 kg">−</button>
                                            <input type="number" class="form-control qty-input @error('qty.'.$product->id) is-invalid @enderror" id="qty-{{ $product->id }}"
                                                   name="qty[{{ $product->id }}]" value="{{ old('qty.'.$product->id) }}" min="0" step="0.1" inputmode="decimal" placeholder="0"
                                                   max="{{ $product->stock_kg + 0 }}" data-price="{{ $product->price_per_kg }}" data-name="{{ $product->name }}" disabled>
                                            <button class="btn btn-outline-secondary" type="button" data-qty-step="1" data-target="qty-{{ $product->id }}" aria-label="Tambah {{ $product->name }} 1 kg">+</button>
                                        </div>
                                        <div class="form-text">Stok {{ fmt_kg($product->stock_kg) }} · {{ rupiah($product->price_per_kg) }}/kg</div>
                                        @error('qty.'.$product->id) <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                @endforeach
                                <div>
                                    <label class="form-label" for="delivery_date">Tanggal kirim</label>
                                    <select class="form-select @error('delivery_date') is-invalid @enderror" id="delivery_date" name="delivery_date">
                                        <option value="">Pilih hari kirim…</option>
                                        @foreach ($deliveryDates as $date)
                                            <option value="{{ $date }}" @selected(old('delivery_date') === $date)>{{ tgl($date, 'l, j F Y') }}</option>
                                        @endforeach
                                    </select>
                                    @error('delivery_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <label class="form-label" for="notes">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                                    <input class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" value="{{ old('notes') }}" maxlength="200" placeholder="Contoh: kirim sebelum jam 9">
                                    @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </fieldset>

                        <div>
                            <div class="eyebrow mb-1">Ringkasan</div>
                            <div id="summaryLines" class="small d-flex flex-column gap-1"><span class="text-muted">Belum ada sayur dipilih.</span></div>
                        </div>
                        <div id="minWarning" class="alert alert-warning small mb-0 d-none" role="status"></div>
                        <div class="d-flex justify-content-between align-items-baseline border-top pt-3">
                            <span class="fw-semibold">Total</span>
                            <span class="fs-4 fw-bold num" id="summaryTotal">Rp 0</span>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg" id="orderSubmit">Pesan dan lanjut bayar</button>
                        <p class="small text-muted mb-0" id="submitHint">Pilih sayur dan alamat dulu sebelum memesan. Setelah memesan kamu langsung diarahkan ke halaman pembayaran.</p>
                    </div>
                </div>
            </aside>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script>
    // Alur: pilih sayur -> isi alamat (jarak menentukan minimal) -> jumlah otomatis mulai dari minimal.
    // Perhitungan dan validasi final tetap dilakukan di server.
    const rupiah = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    const round1 = n => Math.round(n * 10) / 10;
    const kg = n => round1(n).toLocaleString('id-ID') + ' kg';
    const num = v => parseFloat(String(v).replace(',', '.')) || 0;

    const picks = [...document.querySelectorAll('.product-pick-input')];
    const qtyInput = id => document.getElementById('qty-' + id);
    const qtyRow = id => document.querySelector('[data-qty-row="' + id + '"]');
    const stepAlamat = document.getElementById('stepAlamat');
    const stepJumlah = document.getElementById('stepJumlah');
    const submitBtn = document.getElementById('orderSubmit');
    const warn = document.getElementById('minWarning');
    let areaMin = 0, areaId = '', shortOfStock = false;

    const selected = () => picks.filter(p => p.checked);
    const totalKg = () => selected().reduce((s, p) => s + num(qtyInput(p.dataset.id).value), 0);

    // Naikkan jumlah sampai total mencapai minimal area. Tidak pernah menurunkan, dan tidak melewati stok.
    function ensureMin() {
        shortOfStock = false;
        if (!areaMin || !selected().length) return;
        let deficit = round1(areaMin - totalKg());
        for (const p of selected()) {
            if (deficit <= 0) break;
            const input = qtyInput(p.dataset.id);
            const cur = num(input.value);
            const add = Math.min(deficit, round1(num(input.max) - cur));
            if (add > 0) { input.value = round1(cur + add); deficit = round1(deficit - add); }
        }
        shortOfStock = deficit > 0;
    }

    function render(topUp) {
        const sel = selected();
        picks.forEach(p => {
            const on = p.checked, id = p.dataset.id, input = qtyInput(id);
            p.closest('.product-pick').classList.toggle('is-selected', on);
            const state = document.querySelector('[data-state-for="' + id + '"]');
            if (state && !p.disabled) state.textContent = on ? 'Dipilih. Klik lagi untuk membatalkan' : 'Klik untuk memilih';
            qtyRow(id).hidden = !on;
            input.disabled = !on;
            if (!on) input.value = '';
        });

        document.getElementById('emptyPick').classList.toggle('d-none', sel.length > 0);
        stepAlamat.disabled = sel.length === 0;
        stepJumlah.disabled = sel.length === 0 || !areaId;
        submitBtn.disabled = sel.length === 0 || !areaId;
        document.getElementById('submitHint').classList.toggle('d-none', !submitBtn.disabled);

        if (topUp) ensureMin();
        updateSummary();
    }

    // Tombol - tidak bisa menurunkan total di bawah minimal area; tombol + tidak melewati stok.
    function updateButtons() {
        const spare = areaMin ? round1(totalKg() - areaMin) : Infinity;
        document.querySelectorAll('[data-qty-step]').forEach(btn => {
            const input = document.getElementById(btn.dataset.target);
            const value = num(input.value);
            btn.disabled = parseFloat(btn.dataset.qtyStep) < 0 ? (value <= 0 || spare <= 0) : (value >= num(input.max));
        });
        document.getElementById('minHint').textContent = areaMin && selected().length
            ? 'Jumlah mulai dari ' + areaMin + ' kg, sesuai jarak alamatmu' + (window.__area && window.__area.km ? ' (' + window.__area.km + ')' : '') + '.'
            : '';
    }

    function updateSummary() {
        let total = 0, lines = [];
        selected().forEach(p => {
            const input = qtyInput(p.dataset.id), qty = num(input.value);
            if (qty > 0) {
                const sub = qty * input.dataset.price;
                total += sub;
                lines.push('<div class="d-flex justify-content-between"><span>' + input.dataset.name + ' × ' + kg(qty) + '</span><span class="num">' + rupiah(sub) + '</span></div>');
            }
        });
        document.getElementById('summaryLines').innerHTML = lines.join('') || '<span class="text-muted">Belum ada sayur dipilih.</span>';
        document.getElementById('summaryTotal').textContent = rupiah(total);

        updateButtons();
        const kgNow = totalKg();
        const short = areaMin > 0 && selected().length > 0 && kgNow < areaMin;
        warn.classList.toggle('d-none', !short && !shortOfStock);
        if (short) warn.textContent = 'Total baru ' + kg(kgNow) + '. Minimal pesanan untuk alamatmu ' + areaMin + ' kg, kurang ' + kg(areaMin - kgNow) + '.';
        else if (shortOfStock) warn.textContent = 'Stok sayur yang dipilih belum cukup untuk minimal ' + areaMin + ' kg. Pilih sayur lain atau pesan di hari lain.';
    }

    function updateAddress() {
        const detail = window.__area || {};
        const parts = [document.getElementById('landmark').value.trim(), detail.district, detail.city].filter(Boolean);
        document.getElementById('addressPreview').textContent = parts.length > 2 || (parts.length && detail.district)
            ? 'Alamat: ' + parts.join(', ')
            : 'Alamat akan terbentuk dari kecamatan, kota, dan patokan.';
    }

    document.addEventListener('areachange', e => {
        areaMin = e.detail.min; areaId = e.detail.id; window.__area = e.detail;
        updateAddress();
        render(true);
    });
    document.getElementById('landmark').addEventListener('input', updateAddress);

    picks.forEach(p => p.addEventListener('change', () => render(true)));
    document.querySelectorAll('[data-qty-step]').forEach(btn => btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.target);
        const step = parseFloat(btn.dataset.qtyStep), value = num(input.value);
        let next;
        if (step > 0) {
            next = Math.min(round1(value + step), num(input.max));
        } else {
            // turun paling banyak sebesar sisa di atas minimal, supaya total tidak lebih kecil dari minimal
            const room = areaMin ? Math.min(-step, round1(totalKg() - areaMin)) : -step;
            if (room <= 0) return;
            next = Math.max(0, round1(value - room));
        }
        input.value = next;
        ensureMin();
        updateSummary();
    }));
    document.querySelectorAll('.qty-input').forEach(input => {
        input.addEventListener('input', updateSummary);
        input.addEventListener('change', () => { ensureMin(); updateSummary(); });
    });

    document.getElementById('orderForm').addEventListener('submit', () => {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan pesanan…';
    });

    // Keadaan awal (termasuk isian lama setelah validasi gagal): area picker sudah menyala sebelum skrip ini.
    (function init() {
        const sel = document.getElementById('area_id');
        const data = document.getElementById('areaData');
        if (sel && data && sel.value) {
            const a = JSON.parse(data.textContent).find(x => String(x.id) === sel.value);
            if (a) { areaMin = a.min; areaId = String(a.id); window.__area = a; }
        }
        updateAddress();
        render(false);
    })();
</script>
@endpush
