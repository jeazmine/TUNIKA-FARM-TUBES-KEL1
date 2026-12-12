@extends('layouts.public')
@section('title', 'Bayar pesanan')

@section('content')
<div class="row justify-content-center">
    <div class="col-xl-10 d-flex flex-column gap-4">
        @include('partials.flash')

        <div>
            <div class="eyebrow mb-1" style="color: var(--tf-green)">Langkah terakhir</div>
            <h1 class="h2 mb-1">Bayar dulu, pesanan langsung masuk</h1>
            <p class="text-muted mb-0">
                Pesananmu belum tersimpan. Transfer sesuai nominal,
                unggah bukti transfernya, lalu kamu menerima kode pesanan.
            </p>
        </div>

        @php($qtyError = $errors->first('qty') ?: collect($errors->get('qty.*'))->flatten()->first())

        @if ($qtyError)
            <div class="alert alert-danger mb-0" role="alert">
                {{ $qtyError }}
                <a class="alert-link" href="{{ route('catalog') }}#pesan">Ubah pesanan</a>
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-lg-7 d-flex flex-column gap-3">

                {{-- TOTAL PEMBAYARAN --}}
                <div class="pay-total">
                    <div class="label">Total yang dibayar</div>
                    <div class="amount">{{ rupiah($total) }}</div>
                    <div class="code">
                        Kirim {{ tgl($pending['delivery_date'], 'l, j F Y') }}
                    </div>
                </div>

                {{-- INFORMASI LOKASI --}}
                <div class="card">
                    <div class="card-body d-flex flex-column gap-3">
                        <h2 class="h5 mb-0">Lokasi pengiriman</h2>

                        <div>
                            <div class="small text-muted">Patokan lokasi</div>
                            <div class="fw-semibold">
                                {{ $pending['landmark'] }}
                            </div>
                        </div>

                        <div>
                            <div class="small text-muted">Koordinat tujuan</div>
                            <div class="num">
                                {{ number_format($pending['lat'], 6, '.', '') }},
                                {{ number_format($pending['lng'], 6, '.', '') }}
                            </div>
                        </div>

                        <div>
                            <div class="small text-muted">Jarak pengiriman</div>
                            <div class="fw-semibold">
                                {{ \App\Services\ShippingService::kmText($shipping['km']) }}
                            </div>
                            <div class="small text-muted">
                                {{ \App\Services\ShippingService::sourceText($shipping['source']) }}
                            </div>
                        </div>

                        <a
                            href="https://www.openstreetmap.org/?mlat={{ $pending['lat'] }}&mlon={{ $pending['lng'] }}#map=17/{{ $pending['lat'] }}/{{ $pending['lng'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-sm btn-outline-primary align-self-start"
                        >
                            Lihat titik di peta
                        </a>
                    </div>
                </div>

                {{-- PEMBAYARAN --}}
                <div class="card">
                    <div class="card-body d-flex flex-column gap-3">
                        <h2 class="h5 mb-0">1. Transfer ke rekening ini</h2>

                        @if (! $configured)
                            <div class="alert alert-warning mb-0" role="alert">
                                Rekening pembayaran belum diatur oleh Tunika Farm,
                                jadi pesanan belum bisa dibayar. Coba lagi nanti.
                            </div>
                        @else

                            @if (filled($payment['account_number']))
                                <div class="copy-row">
                                    <div>
                                        <div class="small">
                                            {{ $payment['bank_name'] ?: 'Rekening' }}
                                            @if (filled($payment['account_holder']))
                                                · a.n. {{ $payment['account_holder'] }}
                                            @endif
                                        </div>
                                        <div class="value" id="accNumber">
                                            {{ $payment['account_number'] }}
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        data-copy="#accNumber"
                                        aria-label="Salin nomor rekening"
                                    >
                                        Salin
                                    </button>
                                </div>
                            @endif

                            <div class="copy-row">
                                <div>
                                    <div class="small">Nominal pas</div>
                                    <div class="value" id="accAmount">{{ $total }}</div>
                                </div>

                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-copy="#accAmount"
                                    aria-label="Salin nominal"
                                >
                                    Salin
                                </button>
                            </div>

                            @if (filled($payment['qris_image']))
                                <div class="text-center">
                                    <div class="small text-muted mb-2">Atau scan QRIS</div>
                                    <img
                                        src="{{ asset('storage/'.$payment['qris_image']) }}"
                                        alt="Kode QRIS Tunika Farm"
                                        class="img-fluid rounded-3"
                                        style="max-width: 240px"
                                        width="240"
                                        height="240"
                                    >
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

                {{-- UNGGAH BUKTI --}}
                @if ($configured)
                    <form
                        method="POST"
                        action="{{ route('pay.store') }}"
                        enctype="multipart/form-data"
                        class="card"
                        id="proofForm"
                        novalidate
                    >
                        @csrf

                        <div class="card-body d-flex flex-column gap-3">
                            <h2 class="h5 mb-0">2. Unggah bukti transfer</h2>

                            <div>
                                <label
                                    class="dropzone @error('proof') invalid @enderror"
                                    for="proof"
                                    id="dropzone"
                                >
                                    <input
                                        type="file"
                                        id="proof"
                                        name="proof"
                                        accept="image/jpeg,image/png,application/pdf"
                                        aria-describedby="proofHelp @error('proof') proofError @enderror"
                                    >

                                    <img
                                        id="proofPreview"
                                        class="rounded-3 mb-2 d-none"
                                        alt="Pratinjau bukti transfer"
                                        style="max-height: 160px; max-width: 100%"
                                    >

                                    <div class="picked" id="proofName">
                                        Pilih foto atau PDF bukti transfer
                                    </div>

                                    <div class="small text-muted" id="proofHelp">
                                        JPG, PNG, atau PDF. Maksimal 2 MB.
                                    </div>
                                </label>

                                @error('proof')
                                    <div class="text-danger small mt-2" id="proofError" role="alert">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <button
                                type="submit"
                                class="btn btn-primary btn-lg"
                                id="proofSubmit"
                            >
                                Kirim bukti bayar
                            </button>
                        </div>
                    </form>
                @endif
            </div>

            {{-- RINGKASAN PESANAN --}}
            <aside class="col-lg-5 d-flex flex-column gap-3">

                <div class="card">
                    <div class="card-body">
                        <h2 class="h6 mb-3">Isi pesanan</h2>

                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <tbody>
                                    @foreach ($lines as $line)
                                        <tr>
                                            <td>
                                                {{ $line['product']->name }}
                                                <div class="small text-muted">
                                                    {{ fmt_kg($line['qty']) }}
                                                    ×
                                                    {{ rupiah($line['product']->price_per_kg) }}
                                                </div>
                                            </td>
                                            <td class="text-end">
                                                {{ rupiah($line['subtotal']) }}
                                            </td>
                                        </tr>
                                    @endforeach

                                    <tr>
                                        <td>Subtotal sayur</td>
                                        <td class="text-end">{{ rupiah($subtotal) }}</td>
                                    </tr>

                                    <tr>
                                        <td>
                                            Ongkir
                                            <div class="small text-muted">
                                                {{ \App\Services\ShippingService::kmText($shipping['km']) }}
                                                ·
                                                {{ \App\Services\ShippingService::sourceText($shipping['source']) }}
                                            </div>
                                        </td>
                                        <td class="text-end">{{ rupiah($shipping['fee']) }}</td>
                                    </tr>

                                    <tr>
                                        <td class="fw-bold">Total</td>
                                        <td class="text-end fw-bold">{{ rupiah($total) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- DATA PEMESAN --}}
                <div class="card">
                    <div class="card-body">
                        <h2 class="h6 mb-3">Pemesan</h2>

                        <div>
                            {{ $pending['name'] }}
                            ·
                            <span class="num">{{ $pending['whatsapp'] }}</span>
                        </div>

                        <div class="small text-muted">
                            {{ $pending['landmark'] }}
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-secondary" href="{{ route('catalog') }}#pesan">
                        Ubah pesanan
                    </a>
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Salin nomor rekening dan nominal pembayaran.
    document.querySelectorAll('[data-copy]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const text = document.querySelector(btn.dataset.copy).textContent.trim();
            const original = btn.textContent;

            try {
                await navigator.clipboard.writeText(text);
                btn.textContent = 'Tersalin';
            } catch (e) {
                btn.textContent = 'Salin manual';
            }

            setTimeout(() => {
                btn.textContent = original;
            }, 1600);
        });
    });

    const proof = document.getElementById('proof');

    if (proof) {
        const name = document.getElementById('proofName');
        const preview = document.getElementById('proofPreview');

        proof.addEventListener('change', () => {
            const file = proof.files[0];

            preview.classList.add('d-none');

            if (!file) {
                name.textContent = 'Pilih foto atau PDF bukti transfer';
                return;
            }

            name.textContent = file.name;

            if (file.type.startsWith('image/')) {
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('d-none');
            }
        });

        // Cegah pengiriman bukti pembayaran dua kali.
        document.getElementById('proofForm').addEventListener('submit', e => {
            if (!proof.files.length) {
                e.preventDefault();

                name.textContent = 'Pilih file bukti transfer dulu';

                document.getElementById('dropzone')
                    .classList.add('invalid');

                proof.focus();
                return;
            }

            const btn = document.getElementById('proofSubmit');

            btn.disabled = true;
            btn.textContent = 'Mengunggah…';
        });
    }
</script>
@endpush
