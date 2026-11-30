@extends('layouts.public')
@section('title', 'Bayar pesanan '.$order->code)

@section('content')
@php
    $paid = $order->isPaid();
    $submitted = $order->payment_submitted_at !== null;
    $canPay = $order->canBePaidOnline();
@endphp
<div class="row justify-content-center">
    <div class="col-xl-10 d-flex flex-column gap-4">
        @include('partials.flash')

        <div>
            <div class="eyebrow mb-1" style="color: var(--tf-green)">Pesanan {{ $order->code }} tersimpan</div>
            <h1 class="h2 mb-1">
                @if ($paid) Pembayaran diterima
                @elseif ($submitted) Bukti bayar sedang dicek
                @elseif ($order->isClosed()) Pesanan {{ strtolower($order->statusLabel()) }}
                @else Selesaikan pembayaran @endif
            </h1>
            <p class="text-muted mb-0">
                @if ($paid) Terima kasih, {{ $order->customer->name }}. Pesananmu masuk jadwal kirim {{ tgl($order->delivery_date, 'l, j F Y') }}.
                @elseif ($submitted) Staf Tunika Farm mengecek mutasi rekening, lalu pesananmu dikonfirmasi. Status bisa dipantau di Cek Pesanan.
                @elseif ($order->isClosed()) Pesanan ini tidak diproses lagi, jadi tidak perlu dibayar.
                @else Pesananmu baru diproses staf setelah bukti transfer kami terima. @endif
            </p>
        </div>

        @if ($order->payment_reject_note && $canPay)
            <div class="alert alert-danger mb-0" role="alert">
                <strong>Bukti sebelumnya ditolak.</strong> {{ $order->payment_reject_note }} Kirim ulang bukti yang benar di bawah.
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-lg-7 d-flex flex-column gap-3">
                <div class="pay-total">
                    <div class="label">Total yang dibayar</div>
                    <div class="amount">{{ rupiah($order->total) }}</div>
                    <div class="code">Kode pesanan {{ $order->code }} · kirim {{ tgl($order->delivery_date, 'l, j F Y') }}</div>
                </div>

                @if ($canPay)
                    <div class="card"><div class="card-body d-flex flex-column gap-3">
                        <h2 class="h5 mb-0">1. Transfer ke rekening ini</h2>
                        @if (! $configured)
                            <div class="alert alert-warning mb-0" role="alert">Rekening pembayaran belum diatur oleh Tunika Farm, jadi bukti belum bisa dikirim. Simpan kode {{ $order->code }} dan coba lagi nanti lewat Cek Pesanan.</div>
                        @else
                            @if (filled($payment['account_number']))
                                <div class="copy-row">
                                    <div>
                                        <div class="small">{{ $payment['bank_name'] ?: 'Rekening' }}@if (filled($payment['account_holder'])) · a.n. {{ $payment['account_holder'] }}@endif</div>
                                        <div class="value" id="accNumber">{{ $payment['account_number'] }}</div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-copy="#accNumber" aria-label="Salin nomor rekening">Salin</button>
                                </div>
                            @endif
                            <div class="copy-row">
                                <div><div class="small">Nominal pas</div><div class="value" id="accAmount">{{ $order->total }}</div></div>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-copy="#accAmount" aria-label="Salin nominal">Salin</button>
                            </div>
                            @if (filled($payment['qris_image']))
                                <div class="text-center">
                                    <div class="small text-muted mb-2">Atau scan QRIS</div>
                                    <img src="{{ asset('storage/'.$payment['qris_image']) }}" alt="Kode QRIS Tunika Farm" class="img-fluid rounded-3" style="max-width: 240px" width="240" height="240">
                                </div>
                            @endif
                        @endif
                    </div></div>

                    @if ($configured)
                        <form method="POST" action="{{ route('pay.proof', $order->code) }}" enctype="multipart/form-data" class="card" id="proofForm" novalidate>
                            @csrf
                            <div class="card-body d-flex flex-column gap-3">
                                <h2 class="h5 mb-0">2. Unggah bukti transfer</h2>
                                <div>
                                    <label class="dropzone @error('proof') invalid @enderror" for="proof" id="dropzone">
                                        <input type="file" id="proof" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" aria-describedby="proofHelp @error('proof') proofError @enderror">
                                        <img id="proofPreview" class="rounded-3 mb-2 d-none" alt="Pratinjau bukti transfer" style="max-height: 160px; max-width: 100%">
                                        <div class="picked" id="proofName">Pilih foto atau PDF bukti transfer</div>
                                        <div class="small text-muted" id="proofHelp">JPG, PNG, WEBP, atau PDF. Maksimal 4 MB.</div>
                                    </label>
                                    @error('proof') <div class="text-danger small mt-2" id="proofError" role="alert">{{ $message }}</div> @enderror
                                </div>
                                <button type="submit" class="btn btn-primary btn-lg" id="proofSubmit">Kirim bukti bayar</button>
                            </div>
                        </form>
                    @endif
                @elseif ($submitted && ! $paid)
                    <div class="card"><div class="card-body d-flex flex-column gap-2">
                        <span class="badge badge-sun align-self-start">Menunggu dicek staf</span>
                        <p class="mb-0">Bukti terkirim {{ tgl($order->payment_submitted_at, 'j F Y, H.i') }}. Kamu tidak perlu mengirim ulang kecuali staf menolak buktinya.</p>
                    </div></div>
                @elseif ($paid)
                    <div class="card"><div class="card-body d-flex flex-column gap-2">
                        <span class="badge text-bg-success align-self-start">Lunas</span>
                        <p class="mb-0">Dibayar {{ tgl($order->paid_at, 'j F Y') }}. Tidak ada tagihan lagi untuk pesanan ini.</p>
                    </div></div>
                @endif
            </div>

            <aside class="col-lg-5 d-flex flex-column gap-3">
                <div class="card"><div class="card-body">
                    <h2 class="h6 mb-3">Isi pesanan</h2>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr><td>{{ $item->product->name }}<div class="small text-muted">{{ fmt_kg($item->qty_kg) }} × {{ rupiah($item->price_per_kg) }}</div></td><td class="text-end">{{ rupiah($item->subtotal) }}</td></tr>
                                @endforeach
                                <tr><td class="fw-bold">Total</td><td class="text-end fw-bold">{{ rupiah($order->total) }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div></div>
                <div class="card"><div class="card-body">
                    <h2 class="h6 mb-3">Setelah itu</h2>
                    <ol class="pay-steps small">
                        <li>Staf mengecek bukti dan menandai pesananmu lunas.</li>
                        <li>Pesanan dikonfirmasi dan stok disisihkan untukmu.</li>
                        <li>Sayur dikirim pada {{ tgl($order->delivery_date, 'l, j F') }}.</li>
                    </ol>
                </div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-secondary" href="{{ route('track', ['kode' => $order->code]) }}">Cek status pesanan</a>
                    <a class="btn btn-outline-secondary" href="{{ route('catalog') }}">Pesan lagi</a>
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Salin nomor rekening / nominal ke clipboard dan beri tahu lewat teks tombol.
    document.querySelectorAll('[data-copy]').forEach(btn => btn.addEventListener('click', async () => {
        const text = document.querySelector(btn.dataset.copy).textContent.trim();
        const original = btn.textContent;
        try {
            await navigator.clipboard.writeText(text);
            btn.textContent = 'Tersalin';
        } catch (e) {
            btn.textContent = 'Salin manual';
        }
        setTimeout(() => btn.textContent = original, 1600);
    }));

    const proof = document.getElementById('proof');
    if (proof) {
        const name = document.getElementById('proofName');
        const preview = document.getElementById('proofPreview');
        proof.addEventListener('change', () => {
            const file = proof.files[0];
            preview.classList.add('d-none');
            if (!file) { name.textContent = 'Pilih foto atau PDF bukti transfer'; return; }
            name.textContent = file.name;
            if (file.type.startsWith('image/')) {
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('d-none');
            }
        });
        // Cegah kirim ganda dan beri tanda sedang mengunggah.
        document.getElementById('proofForm').addEventListener('submit', e => {
            if (!proof.files.length) {
                e.preventDefault();
                name.textContent = 'Pilih file bukti transfer dulu';
                document.getElementById('dropzone').classList.add('invalid');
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
