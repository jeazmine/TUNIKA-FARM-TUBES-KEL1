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
        <div class="hero-left">
            <div class="hero-eyebrow" data-load style="--i:1">Sayur Hidroponik</div>

            <h1 class="hero-title" id="heroTitle" data-load style="--i:2">
                <span class="hero-light">Segar Dipetik</span>
                <span>Langsung dari</span>
                <span><mark class="hero-mark">Kebun</mark> Kami</span>
            </h1>

            <p class="hero-lead" data-load style="--i:3">
                Selada keriting hijau dan pakcoy dari {{ $tableCount }} meja hidroponik Tunika Farm.
                Dikirim setiap Senin, Rabu, dan Jumat.
            </p>

            <div class="hero-actions" data-load style="--i:4">
                <a class="btn btn-primary rounded-pill hero-btn" href="#pesan">
                    Pesan Sekarang
                </a>
            </div>
        </div>

        <div class="hero-media">
            @if ($hasPhoto)
                <img class="hero-media-photo"
                     data-load
                     style="--i:5"
                     src="{{ asset('images/hero-kebun.jpg') }}"
                     alt="Selada hidroponik di meja produksi Tunika Farm"
                     fetchpriority="high">
            @else
                <img class="hero-media-cutout"
                     data-load
                     style="--i:5"
                     src="{{ asset('img/sayur-hero.webp') }}"
                     width="1000"
                     height="746"
                     alt="Pakcoy dan selada keriting segar dari kebun Tunika Farm"
                     fetchpriority="high">
            @endif
        </div>

        <div class="hero-right">
            @if ($highlight)
                <div class="hero-feature" data-load style="--i:6">
                    <h2 class="hero-feature-name">{{ $highlight->name }}</h2>

                    <div class="hero-feature-meta">
                        {{ rupiah($highlight->price_per_kg) }}/kg ·
                        {{ $highlight->stock_kg > 0 ? 'stok '.fmt_kg($highlight->stock_kg) : 'stok habis' }}
                    </div>

                    <p class="hero-feature-text">
                        {{ $highlight->name }} ditanam hidroponik di Tunika Farm
                        dan dikirim setiap Senin, Rabu, atau Jumat.
                        Pilih sayurnya di bawah, isi alamat, lalu bayar transfer
                        langsung di website ini.
                    </p>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

@push('styles')
<style>
    .product-catalog-card {
        border: 1px solid rgba(31, 90, 55, .12);
        border-radius: 1rem;
        transition: transform .18s ease, box-shadow .18s ease;
    }
    .product-catalog-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 .75rem 1.5rem rgba(20, 50, 30, .12);
    }
    /* Kotak foto bertinggi tetap supaya foto tidak menimpa nama sayur. */
    .page-catalog .product-visual {
        position: relative;
        height: 220px;
        overflow: hidden;
    }
    .page-catalog .product-visual img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
</style>
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endpush

@section('content')
@php
    $rv = fn (int $delay = 0) => $errors->any()
        ? ''
        : 'data-reveal data-reveal-delay="'.$delay.'"';
@endphp

<section id="pesan" class="hero-order" aria-labelledby="pesanTitle">

    <h2 class="hero-order-title" id="pesanTitle" {!! $rv(0) !!}>
        Pesan Sayur
    </h2>

    <p class="hero-order-note" {!! $rv(80) !!}>
        Pilih sayur dulu, lalu tandai titik antar di peta.
        Pesan mulai 1 kg per sayur, ongkir mengikuti jarak alamatmu ke kebun.
        Harga sama untuk semua pembeli, pembayaran lewat transfer setelah memesan.
    </p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            Pesanan belum terkirim. Periksa isian yang ditandai merah.
        </div>
    @endif

    {{-- FORM PEMESANAN KHUSUS PELANGGAN LOGIN --}}
    @auth('customer')

        <form method="POST"
              action="{{ route('catalog.order') }}"
              id="orderForm"
              novalidate>

            @csrf

            <div class="row g-4 align-items-start">

                {{-- LANGKAH 1: PILIH SAYUR --}}
                <section class="col-lg-7"
                         aria-labelledby="stepSayur"
                         id="katalog">

                    <h3 class="order-step" id="stepSayur" {!! $rv(0) !!}>
                        <span>1</span> Pilih sayur
                    </h3>

                    @error('qty')
                        <div class="alert alert-warning" role="alert">
                            {{ $message }}
                        </div>
                    @enderror

                    <div class="row g-3">

                        @forelse ($products as $product)

                            <div class="col-md-6" {!! $rv($loop->index * 80) !!}>

                                <label class="product-pick" for="pick-{{ $product->id }}">

                                    <input class="product-pick-input"
                                           type="checkbox"
                                           id="pick-{{ $product->id }}"
                                           data-id="{{ $product->id }}"
                                           @checked((float) str_replace(',', '.', (string) old('qty.'.$product->id, 0)) > 0)
                                           @disabled($product->stock_kg < 1)>

                                    <span class="card h-100 overflow-hidden">

                                        <span class="product-visual {{ $loop->even ? 'alt' : '' }}">
                                            @if ($product->image)
                                                <img src="{{ asset('storage/'.$product->image) }}"
                                                     alt="Foto {{ $product->name }}"
                                                     loading="lazy">
                                            @else
                                                @include('partials.leaf', [
                                                    'size' => 56,
                                                    'color' => '#1F5A37'
                                                ])
                                            @endif

                                            @if ($product->stock_kg > 0)
                                                <span class="badge text-bg-light text-success">
                                                    Stok {{ fmt_kg($product->stock_kg) }}
                                                </span>
                                            @else
                                                <span class="badge text-bg-danger">
                                                    Stok habis
                                                </span>
                                            @endif

                                        </span>

                                        <span class="card-body d-flex flex-column gap-2">

                                            <span class="d-flex justify-content-between align-items-baseline gap-2">

                                                <span class="h6 mb-0">
                                                    {{ $product->name }}
                                                </span>

                                                <span class="fw-bold text-nowrap"
                                                      style="color: var(--tf-green)">
                                                    {{ rupiah($product->price_per_kg) }}/kg
                                                </span>

                                            </span>

                                            <span class="product-pick-state"
                                                  data-state-for="{{ $product->id }}">
                                                {{ $product->stock_kg > 0 ? 'Klik untuk memilih' : 'Tidak tersedia' }}
                                            </span>

                                        </span>
                                    </span>
                                </label>
                            </div>

                        @empty

                            <div class="col-12">
                                <div class="card card-body text-center text-muted">
                                    Belum ada sayur yang dijual.
                                </div>
                            </div>

                        @endforelse

                    </div>
                </section>

                {{-- BAGIAN RINGKASAN DAN ALAMAT --}}
                <aside class="col-lg-5">

                    <div class="card order-summary" {!! $rv(120) !!}>

                        <div class="card-body d-flex flex-column gap-3">

                            <div id="emptyPick"
                                 class="order-hint"
                                 role="status">
                                Klik sayur di sebelah kiri untuk mulai memesan.
                            </div>

                            {{-- LANGKAH 2: DATA PEMESAN --}}
                            <fieldset class="order-fieldset" id="stepAlamat">

                                <legend class="order-step">
                                    <span>2</span> Data pemesan dan alamat
                                </legend>

                                <div class="d-flex flex-column gap-3">

                                    <div class="alert alert-success mb-0">

                                        <div class="fw-semibold mb-1">
                                            Data Akun Pemesan
                                        </div>

                                        <div>
                                            Nama:
                                            <strong>
                                                {{ Auth::guard('customer')->user()->name }}
                                            </strong>
                                        </div>

                                        <div>
                                            WhatsApp:
                                            <strong>
                                                {{ Auth::guard('customer')->user()->whatsapp }}
                                            </strong>
                                        </div>

                                        <small class="text-muted">
                                            Data pemesan otomatis diambil dari akun yang sedang login.
                                        </small>

                                    </div>


                                    <div id="addressPreview" class="address-preview" aria-live="polite">
                                        Silakan tandai titik pengiriman pada peta dan isi patokan lokasi.
                                    </div>

                                    <div>

                                        <label class="form-label" for="landmark">
                                            Patokan lokasi
                                        </label>

                                        <input class="form-control @error('landmark') is-invalid @enderror"
                                               id="landmark"
                                               name="landmark"
                                               value="{{ old('landmark') }}"
                                               maxlength="150"
                                               placeholder="Nama jalan, nomor, warna pagar, atau dekat warung"
                                               required>

                                        @error('landmark')
                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>
                                        @enderror

                                    </div>

                                    @include('public._map-picker')

                                </div>
                            </fieldset>

                            {{-- LANGKAH 3: JUMLAH DAN PENGIRIMAN --}}
                            <fieldset class="order-fieldset" id="stepJumlah">

                                <legend class="order-step">
                                    <span>3</span> Jumlah dan pengiriman
                                </legend>

                                <div class="d-flex flex-column gap-3">

                                    @foreach ($products as $product)

                                        <div data-qty-row="{{ $product->id }}" hidden>

                                            <label class="form-label"
                                                   for="qty-{{ $product->id }}">
                                                {{ $product->name }} (kg)
                                            </label>

                                            <div class="input-group qty-group">

                                                <button class="btn btn-outline-secondary"
                                                        type="button"
                                                        data-qty-step="-1"
                                                        data-target="qty-{{ $product->id }}"
                                                        aria-label="Kurangi {{ $product->name }} 1 kg">
                                                    −
                                                </button>

                                                <input type="number"
                                                       class="form-control qty-input @error('qty.'.$product->id) is-invalid @enderror"
                                                       id="qty-{{ $product->id }}"
                                                       name="qty[{{ $product->id }}]"
                                                       value="{{ old('qty.'.$product->id) }}"
                                                       min="1"
                                                       step="0.1"
                                                       inputmode="decimal"
                                                       placeholder="1"
                                                       max="{{ $product->stock_kg + 0 }}"
                                                       data-price="{{ $product->price_per_kg }}"
                                                       data-name="{{ $product->name }}"
                                                       disabled>

                                                <button class="btn btn-outline-secondary"
                                                        type="button"
                                                        data-qty-step="1"
                                                        data-target="qty-{{ $product->id }}"
                                                        aria-label="Tambah {{ $product->name }} 1 kg">
                                                    +
                                                </button>

                                            </div>

                                            <div class="form-text">
                                                Stok {{ fmt_kg($product->stock_kg) }} ·
                                                {{ rupiah($product->price_per_kg) }}/kg
                                            </div>

                                            @error('qty.'.$product->id)
                                                <div class="invalid-feedback d-block">
                                                    {{ $message }}
                                                </div>
                                            @enderror

                                        </div>

                                    @endforeach

                                    <div>

                                        <label class="form-label" for="delivery_date">
                                            Tanggal kirim
                                        </label>

                                        <select class="form-select @error('delivery_date') is-invalid @enderror"
                                                id="delivery_date"
                                                name="delivery_date">

                                            <option value="">
                                                Pilih hari kirim…
                                            </option>

                                            @foreach ($deliveryDates as $date)
                                                <option value="{{ $date }}"
                                                        @selected(old('delivery_date') === $date)>
                                                    {{ tgl($date, 'l, j F Y') }}
                                                </option>
                                            @endforeach

                                        </select>

                                        @error('delivery_date')
                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>
                                        @enderror

                                    </div>

                                    <div>

                                        <label class="form-label" for="notes">
                                            Catatan
                                            <span class="text-muted fw-normal">(opsional)</span>
                                        </label>

                                        <input class="form-control @error('notes') is-invalid @enderror"
                                               id="notes"
                                               name="notes"
                                               value="{{ old('notes') }}"
                                               maxlength="200"
                                               placeholder="Contoh: kirim sebelum jam 9">

                                        @error('notes')
                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>
                                        @enderror

                                    </div>

                                </div>
                            </fieldset>

                            {{-- RINGKASAN PESANAN --}}
                            <div>
                                <div class="eyebrow mb-1">
                                    Ringkasan
                                </div>

                                <div id="summaryLines"
                                     class="small d-flex flex-column gap-1">
                                    <span class="text-muted">
                                        Belum ada sayur dipilih.
                                    </span>
                                </div>
                            </div>

                            <dl class="order-costs small mb-0" aria-live="polite">

                                <div>
                                    <dt>Subtotal sayur</dt>
                                    <dd class="num" id="summarySubtotal">
                                        Rp 0
                                    </dd>
                                </div>

                                <div>
                                    <dt>Jarak</dt>
                                    <dd id="summaryDistance">
                                        Pilih kecamatan dulu
                                    </dd>
                                </div>

                                <div>
                                    <dt>Ongkir</dt>
                                    <dd class="num" id="summaryFee">
                                        —
                                    </dd>
                                </div>

                            </dl>

                            <div id="shippingError"
                                 class="alert alert-danger small mb-0 d-none"
                                 role="alert">
                            </div>

                            <div class="d-flex justify-content-between align-items-baseline border-top pt-3">

                                <span class="fw-semibold">
                                    Total
                                </span>

                                <span class="fs-4 fw-bold num" id="summaryTotal">
                                    Rp 0
                                </span>

                            </div>

                            <button type="submit"
                                    class="btn btn-primary btn-lg"
                                    id="orderSubmit">
                                Pesan dan lanjut bayar
                            </button>

                            <p class="small text-muted mb-0" id="submitHint">
                                Pilih sayur dan alamat dulu sebelum memesan.
                                Setelah memesan kamu langsung diarahkan ke halaman pembayaran.
                            </p>

                        </div>
                    </div>
                </aside>

            </div>
        </form>

    @else

        {{-- KATALOG PRODUK UNTUK SEMUA PENGUNJUNG --}}
        <div class="mt-4">
            <h3 class="fw-bold mb-3">Produk Sayuran Kami</h3>

            <div class="row g-3">
                @forelse ($products as $product)
                    <div class="col-md-6">
                        <a href="{{ route('products.public.show', $product) }}"
                           class="card h-100 overflow-hidden text-decoration-none text-reset product-catalog-card">
                            <div class="product-visual">
                                @if ($product->image)
                                    <img src="{{ asset('storage/'.$product->image) }}"
                                         alt="Foto {{ $product->name }}"
                                         loading="lazy">
                                @else
                                    @include('partials.leaf', [
                                        'size' => 56,
                                        'color' => '#1F5A37'
                                    ])
                                @endif

                                @if ($product->stock_kg > 0)
                                    <span class="badge text-bg-light text-success">
                                        Stok {{ fmt_kg($product->stock_kg) }}
                                    </span>
                                @else
                                    <span class="badge text-bg-danger">Stok habis</span>
                                @endif
                            </div>

                            <div class="card-body">
                                <h5 class="fw-bold mb-2">{{ $product->name }}</h5>
                                <div class="fw-bold" style="color: var(--tf-green)">
                                    {{ rupiah($product->price_per_kg) }}/kg
                                </div>
                                <span class="small text-success d-inline-block mt-2">
                                    Lihat detail produk →
                                </span>
                            </div>
                        </a>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="text-center text-muted">
                            Belum ada sayur yang dijual.
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

    @endauth

</section>
@endsection

{{-- JAVASCRIPT KHUSUS PELANGGAN YANG SUDAH LOGIN --}}
@auth('customer')

@push('scripts')

<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('js/peta-antar.js') }}"></script>

<script>

// Alur: pilih sayur -> isi alamat -> tentukan titik peta -> jumlah dan pengiriman.
// Perhitungan ongkir dan validasi final tetap dilakukan di server.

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

let quote = null;
let quoteTimer = null;
let goods = 0;
let submitting = false;

const shippingUrl = @json(route('shipping.preview'));

const token = document.querySelector('#orderForm [name=_token]').value;

const point = () => ({
    lat: document.getElementById('lat').value,
    lng: document.getElementById('lng').value
});

const quoteKey = () => [
    point().lat,
    point().lng
].join('|');

const selected = () => picks.filter(p => p.checked);


// =====================================================
// RENDER PRODUK DAN TAHAP FORM
// =====================================================

function render() {
    const sel = selected();

    picks.forEach(p => {
        const on = p.checked;
        const id = p.dataset.id;
        const input = qtyInput(id);

        p.closest('.product-pick')
            .classList.toggle('is-selected', on);

        const state = document.querySelector(
            '[data-state-for="' + id + '"]'
        );

        if (state && !p.disabled) {
            state.textContent = on
                ? 'Dipilih. Klik lagi untuk membatalkan'
                : 'Klik untuk memilih';
        }

        qtyRow(id).hidden = !on;
        input.disabled = !on;

        if (!on) {
            input.value = '';
        } else if (input.value === '') {
            input.value = 1;
        }
    });

    document.getElementById('emptyPick')
        .classList.toggle('d-none', sel.length > 0);

    stepAlamat.disabled = sel.length === 0;

    // Tahap jumlah aktif setelah produk dipilih.
    // Titik peta tetap wajib sebelum pesanan dikirim.
    stepJumlah.disabled = sel.length === 0;

    updateSummary();
}


// =====================================================
// TOMBOL TAMBAH DAN KURANG JUMLAH
// =====================================================

function updateButtons() {
    document.querySelectorAll('[data-qty-step]').forEach(btn => {
        const input = document.getElementById(btn.dataset.target);
        const value = num(input.value);

        btn.disabled = parseFloat(btn.dataset.qtyStep) < 0
            ? value <= 1
            : value >= num(input.max);
    });
}


// =====================================================
// RINGKASAN PRODUK DAN TOTAL
// =====================================================

function updateSummary() {
    let total = 0;
    let lines = [];

    selected().forEach(p => {
        const input = qtyInput(p.dataset.id);
        const qty = num(input.value);

        if (qty > 0) {
            const sub = qty * input.dataset.price;

            total += sub;

            lines.push(
                '<div class="d-flex justify-content-between">' +
                '<span>' + input.dataset.name + ' × ' + kg(qty) + '</span>' +
                '<span class="num">' + rupiah(sub) + '</span>' +
                '</div>'
            );
        }
    });

    document.getElementById('summaryLines').innerHTML =
        lines.join('') ||
        '<span class="text-muted">Belum ada sayur dipilih.</span>';

    goods = total;

    updateButtons();
    showCosts();
    scheduleQuote();
}


// =====================================================
// TAMPILKAN JARAK, ONGKIR, DAN TOTAL
// =====================================================

function showCosts() {
    const q = quote && quote.key === quoteKey()
        ? quote
        : null;

    const hasPoint = !!(point().lat && point().lng);
    const error = q && q.pesan_error ? q.pesan_error : '';

    document.getElementById('summarySubtotal').textContent =
        rupiah(goods);

    document.getElementById('summaryDistance').textContent =
        !hasPoint
            ? 'Tandai lokasi pada peta terlebih dahulu'
            : !q
                ? 'Menghitung jarak...'
                : q.failed
                    ? 'Perhitungan jarak gagal'
                    : q.jarak_km.toLocaleString('id-ID') +
                      ' km · ' + q.keterangan_jarak;

    const known = q && !q.failed && !error;

    document.getElementById('summaryFee').textContent =
        known ? rupiah(q.ongkir) : '—';

    document.getElementById('summaryTotal').textContent =
        rupiah(known ? goods + q.ongkir : goods);

    const box = document.getElementById('shippingError');

    box.textContent = error;
    box.classList.toggle('d-none', !error);

    // Pesanan tidak bisa dikirim jika belum ada koordinat,
    // ongkir belum berhasil dihitung, atau lokasi di luar jangkauan.
    submitBtn.disabled =
        submitting ||
        selected().length === 0 ||
        !hasPoint ||
        !q ||
        q.failed ||
        !!error;

    document.getElementById('submitHint')
        .classList.toggle(
            'd-none',
            selected().length > 0 &&
            hasPoint &&
            !!q &&
            !q.failed &&
            !error
        );
}


// =====================================================
// JADWALKAN PERHITUNGAN ONGKIR
// =====================================================

function scheduleQuote(delay = 500) {
    clearTimeout(quoteTimer);

    if (!point().lat || !point().lng || !selected().length) {
        quote = null;
        showCosts();
        return;
    }

    quoteTimer = setTimeout(fetchQuote, delay);
}


// =====================================================
// AMBIL PREVIEW ONGKIR DARI SERVER
// =====================================================

async function fetchQuote() {
    const key = quoteKey();

    if (!point().lat || !point().lng) {
        quote = null;
        showCosts();
        return;
    }

    const body = new FormData();

    body.append('_token', token);
    body.append('lat', point().lat);
    body.append('lng', point().lng);

    selected().forEach(p => {
        body.append(
            'qty[' + p.dataset.id + ']',
            qtyInput(p.dataset.id).value || 0
        );
    });

    try {
        const res = await fetch(shippingUrl, {
            method: 'POST',
            body,
            headers: {
                Accept: 'application/json'
            }
        });

        if (res.status === 429) {
            return scheduleQuote(
                1000 * (
                    parseInt(res.headers.get('Retry-After'), 10) || 20
                )
            );
        }

        if (!res.ok) {
            throw new Error('Perhitungan ongkir gagal.');
        }

        const data = await res.json();

        // Jangan gunakan hasil lama jika titik sudah berubah.
        if (key === quoteKey()) {
            quote = Object.assign(data, { key });
        }

    } catch (e) {
        if (key === quoteKey()) {
            quote = {
                key,
                failed: true
            };
        }
    }

    showCosts();
}


// =====================================================
// RINGKASAN ALAMAT PELANGGAN
// =====================================================

function updateAddress() {
    const landmark = document.getElementById('landmark')
        .value.trim();

    const hasPoint = !!(point().lat && point().lng);

    document.getElementById('addressPreview').textContent =
        hasPoint
            ? 'Lokasi pengiriman sudah ditandai.' +
              (landmark
                  ? ' Patokan: ' + landmark
                  : ' Isi patokan lokasi untuk membantu kurir.')
            : 'Silakan tandai titik pengiriman pada peta dan isi patokan lokasi.';
}


// =====================================================
// EVENT PERUBAHAN PATOKAN LOKASI
// =====================================================

document.getElementById('landmark')
    .addEventListener('input', updateAddress);


// =====================================================
// EVENT PERUBAHAN TITIK PETA
// =====================================================

document.addEventListener('lokasiberubah', () => {
    quote = null;

    updateAddress();
    showCosts();
    scheduleQuote();
});


// =====================================================
// EVENT PILIH PRODUK
// =====================================================

picks.forEach(p => {
    p.addEventListener('change', render);
});


// =====================================================
// EVENT TOMBOL TAMBAH DAN KURANG
// =====================================================

document.querySelectorAll('[data-qty-step]')
    .forEach(btn => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(
                btn.dataset.target
            );

            const step = parseFloat(btn.dataset.qtyStep);
            const value = num(input.value);

            input.value = step > 0
                ? Math.min(
                    round1(value + step),
                    num(input.max)
                )
                : Math.max(1, round1(value + step));

            updateSummary();
        });
    });


// =====================================================
// EVENT INPUT JUMLAH PRODUK
// =====================================================

document.querySelectorAll('.qty-input')
    .forEach(input => {
        input.addEventListener('input', updateSummary);
    });


// =====================================================
// VALIDASI SEBELUM FORM DIKIRIM
// =====================================================

document.getElementById('orderForm')
    .addEventListener('submit', e => {
        const hasPoint = !!(point().lat && point().lng);

        if (!hasPoint || !quote || quote.failed || quote.pesan_error) {
            e.preventDefault();

            alert(
                !hasPoint
                    ? 'Tentukan titik lokasi pengiriman pada peta terlebih dahulu.'
                    : 'Ongkir belum berhasil dihitung. Silakan tunggu atau coba kembali.'
            );

            return;
        }

        submitting = true;

        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan pesanan…';
    });


// =====================================================
// INISIALISASI AWAL
// =====================================================

(function init() {
    updateAddress();
    render();
})();
</script>

@endpush
@endauth