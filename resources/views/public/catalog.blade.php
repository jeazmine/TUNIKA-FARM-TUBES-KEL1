@extends('layouts.public')
@section('title', 'Pesan Sayur')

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
            <div class="hero-eyebrow">Sayur Hidroponik</div>
            <h1 class="hero-title" id="heroTitle">
                <span class="hero-light">Segar Dipetik</span>
                <span>Langsung dari</span>
                <span><mark class="hero-mark">Kebun</mark> Kami</span>
            </h1>
            <p class="hero-lead">Selada keriting hijau dan pakcoy dari {{ $tableCount }} meja hidroponik Tunika Farm. Dikirim setiap Senin, Rabu, dan Jumat.</p>
            <div class="hero-actions">
                <a class="btn btn-primary rounded-pill hero-btn" href="#pesan">Pesan Sekarang</a>
                <a class="hero-textlink" href="{{ route('track') }}">
                    <span class="hero-dot" aria-hidden="true"><svg width="10" height="10" viewBox="0 0 10 10" fill="currentColor"><path d="M2.5 1.2v7.6L8.7 5z"/></svg></span>
                    Cek Status Pesanan
                </a>
            </div>
            <a class="hero-scroll" href="#pesan">
                <svg width="16" height="24" viewBox="0 0 16 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><rect x="1.5" y="1.5" width="13" height="21" rx="6.5"/><path d="M8 6v4" stroke-linecap="round"/></svg>
                Gulir ke bawah
            </a>
        </div>

        {{-- Kolom tengah: foto vertikal setinggi hero --}}
        <div class="hero-media">
            @if ($hasPhoto)
                <img class="hero-media-photo" src="{{ asset('images/hero-kebun.jpg') }}" alt="Selada hidroponik di meja produksi Tunika Farm" fetchpriority="high">
            @else
                {{-- ganti dengan foto asli kebun Tunika Farm: simpan di public/images/hero-kebun.jpg, blok ini otomatis memakainya --}}
                <img class="hero-media-cutout" src="{{ asset('img/sayur-hero.webp') }}" width="1000" height="746" alt="Pakcoy dan selada keriting segar dari kebun Tunika Farm" fetchpriority="high">
            @endif
        </div>

        {{-- Kolom kanan: goresan hiasan dan sorotan produk dari data asli --}}
        <div class="hero-right">
            <svg class="hero-squiggle" viewBox="0 0 160 110" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M12 78c18-52 78-62 72-16-5 36-52 30-38 2 14-28 54-8 100-30"/></svg>
            @if ($highlight)
                <div class="hero-feature">
                    <h2 class="hero-feature-name">{{ $highlight->name }}</h2>
                    <div class="hero-feature-meta">{{ rupiah($highlight->price_per_kg) }}/kg · {{ $highlight->stock_kg > 0 ? 'stok '.fmt_kg($highlight->stock_kg) : 'stok habis' }}</div>
                    <p class="hero-feature-text">{{ $highlight->name }} ditanam hidroponik di Tunika Farm dan dikirim setiap Senin, Rabu, atau Jumat. Pilih jumlahnya di bawah, lalu bayar transfer langsung di website ini.</p>
                    <a class="hero-feature-link" href="#pesan">Pesan Sekarang
                        <svg width="26" height="12" viewBox="0 0 26 12" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 6h23M19 1l5 5-5 5"/></svg>
                    </a>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

@section('content')
<section id="pesan" class="hero-order" aria-labelledby="pesanTitle">
    <h2 class="hero-order-title" id="pesanTitle">Pesan Sayur</h2>
    <p class="hero-order-note">Untuk resto, supplier, dan broker. Minimal pesanan {{ \App\Models\Area::MIN_KG_NEAR }} kg (sampai {{ \App\Models\Area::FAR_KM }} km), {{ \App\Models\Area::MIN_KG_FAR }} kg jika lebih jauh. Setelah memesan kamu diarahkan ke halaman pembayaran transfer.</p>
@if ($errors->any())
    <div class="alert alert-danger">Pesanan belum terkirim. Periksa isian yang ditandai merah.</div>
@endif

<form method="POST" action="{{ route('catalog.order') }}" id="orderForm" novalidate>
    @csrf
    <div class="row g-4 align-items-start">
        <section class="col-lg-7" aria-label="Katalog sayur" id="katalog">
            @error('qty') <div class="alert alert-warning">{{ $message }}</div> @enderror
            <div class="row g-3">
                @forelse ($products as $product)
                    <div class="col-md-6">
                        <div class="card h-100 overflow-hidden">
                            <div class="product-visual {{ $loop->even ? 'alt' : '' }}">
                                @include('partials.leaf', ['size' => 56, 'color' => '#1F5A37'])
                                @if ($product->stock_kg > 0)
                                    <span class="badge text-bg-light text-success">Stok {{ fmt_kg($product->stock_kg) }}</span>
                                @else
                                    <span class="badge text-bg-danger">Stok habis</span>
                                @endif
                            </div>
                            <div class="card-body d-flex flex-column gap-2">
                                <div class="d-flex justify-content-between align-items-baseline gap-2">
                                    <h2 class="h6 mb-0">{{ $product->name }}</h2>
                                    <span class="fw-bold text-nowrap" style="color: var(--tf-green)">{{ rupiah($product->price_per_kg) }}/kg</span>
                                </div>
                                <label class="form-label mb-0 small text-muted" for="qty-{{ $product->id }}">Jumlah (kg)</label>
                                <div class="input-group qty-group">
                                    <button class="btn btn-outline-secondary" type="button" data-step="-1" data-target="qty-{{ $product->id }}" aria-label="Kurangi {{ $product->name }}" @disabled($product->stock_kg <= 0)>−</button>
                                    <input type="number" class="form-control @error('qty.'.$product->id) is-invalid @enderror" id="qty-{{ $product->id }}"
                                           name="qty[{{ $product->id }}]" value="{{ old('qty.'.$product->id, 0) }}" min="0" step="0.1" inputmode="decimal"
                                           max="{{ $product->stock_kg + 0 }}" data-price="{{ $product->price_per_kg }}" data-name="{{ $product->name }}" @disabled($product->stock_kg <= 0)>
                                    <button class="btn btn-outline-secondary" type="button" data-step="1" data-target="qty-{{ $product->id }}" aria-label="Tambah {{ $product->name }}" @disabled($product->stock_kg <= 0)>+</button>
                                </div>
                                @error('qty.'.$product->id) <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12"><div class="card card-body text-center text-muted">Belum ada sayur yang dijual.</div></div>
                @endforelse
            </div>
        </section>

        <aside class="col-lg-5">
            <div class="card order-summary">
                <div class="card-body d-flex flex-column gap-3">
                    <h2 class="h5 mb-0">Data pemesan</h2>
                    <div>
                        <label class="form-label" for="name">Nama usaha / pemesan</label>
                        <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Resto Sari Rasa" autocomplete="organization">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="type">Jenis pelanggan</label>
                            <select class="form-select @error('type') is-invalid @enderror" id="type" name="type">
                                <option value="">Pilih…</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type }}" @selected(old('type') === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                            @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="whatsapp">Nomor WhatsApp</label>
                            <input class="form-control @error('whatsapp') is-invalid @enderror" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" inputmode="tel" placeholder="08xxxxxxxxxx">
                            @error('whatsapp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    @include('partials.area-picker', ['areas' => $areas, 'selectedId' => old('area_id')])
                    <div>
                        <label class="form-label" for="address">Alamat lengkap</label>
                        <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2" placeholder="Jalan, nomor, patokan">{{ old('address') }}</textarea>
                        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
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
                    <p class="small text-muted mb-0">Setelah memesan, kamu langsung diarahkan ke halaman pembayaran. Pesanan diproses staf setelah bukti transfer masuk.</p>
                </div>
            </div>
        </aside>
    </div>
</form>
</section>
@endsection

@push('scripts')
<script>
    // Tombol +/- dan ringkasan harga. Perhitungan final tetap dilakukan di server.
    const rupiah = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    const inputs = document.querySelectorAll('#orderForm input[name^="qty"]');

    let areaMin = 0;
    document.addEventListener('areachange', e => { areaMin = e.detail.min; updateSummary(); });
    const kg = n => (Math.round(n * 10) / 10).toLocaleString('id-ID') + ' kg';

    function updateSummary() {
        let total = 0, totalKg = 0, lines = [];
        inputs.forEach(input => {
            const qty = parseFloat(String(input.value).replace(',', '.')) || 0;
            if (qty > 0) {
                const sub = qty * input.dataset.price;
                total += sub;
                totalKg += qty;
                lines.push(`<div class="d-flex justify-content-between"><span>${input.dataset.name} × ${qty} kg</span><span class="num">${rupiah(sub)}</span></div>`);
            }
        });
        document.getElementById('summaryLines').innerHTML = lines.join('') || '<span class="text-muted">Belum ada sayur dipilih.</span>';
        document.getElementById('summaryTotal').textContent = rupiah(total);

        // Peringatan saja; validasi final tetap di server.
        const warn = document.getElementById('minWarning');
        const short = areaMin > 0 && totalKg > 0 && totalKg < areaMin;
        warn.classList.toggle('d-none', !short);
        if (short) warn.textContent = 'Total baru ' + kg(totalKg) + '. Minimal pesanan untuk areamu ' + areaMin + ' kg, kurang ' + kg(areaMin - totalKg) + '.';
    }

    document.querySelectorAll('[data-step]').forEach(btn => btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.target);
        const max = parseFloat(input.max) || 0;
        const value = (parseFloat(String(input.value).replace(',', '.')) || 0) + parseFloat(btn.dataset.step);
        input.value = Math.max(0, Math.min(max, Math.round(value * 10) / 10));
        updateSummary();
    }));
    inputs.forEach(input => input.addEventListener('input', updateSummary));
    document.getElementById('orderForm').addEventListener('submit', () => {
        const btn = document.getElementById('orderSubmit');
        btn.disabled = true;
        btn.textContent = 'Menyimpan pesanan…';
    });
    updateSummary();
</script>
@endpush
