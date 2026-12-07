@extends('layouts.public')
@section('title', 'Struk pesanan '.$order->code)

@section('content')
<div class="receipt-page">
    <div class="printer-wrap">
        <div class="printer" aria-hidden="true"><span class="printer-name">TUNIKA FARM</span><span class="printer-led"></span></div>
        <div class="printer-slot" aria-hidden="true"></div>
        <div class="receipt-clip">
            <div class="receipt" id="struk" data-code="{{ $order->code }}" data-token="{{ $order->track_token }}" data-kirim="{{ tgl($order->delivery_date, 'j M Y') }}">
                <div class="receipt-head">
                    <img src="{{ asset('img/logo.png') }}" alt="" width="44" height="48">
                    <div>
                        <div class="fw-bold">Tunika Farm</div>
                        <div class="receipt-small">STRUK PESANAN</div>
                    </div>
                </div>

                <div class="receipt-sec text-center">
                    <div class="receipt-small">KODE PESANAN</div>
                    <div class="receipt-code" id="receiptCode">{{ $order->code }}</div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="copyCode">Salin kode</button>
                </div>

                <div class="receipt-sec receipt-rows">
                    <div><span>Dipesan</span><span>{{ tgl($order->created_at, 'j M Y, H.i') }}</span></div>
                    <div><span>Status</span><span>@include('partials.status', ['order' => $order])</span></div>
                    <div><span>Pemesan</span><span>{{ $order->customer->name }}</span></div>
                    <div><span>WhatsApp</span><span class="num">{{ mask_whatsapp($order->customer->whatsapp) }}</span></div>
                    <div><span>Tanggal kirim</span><span>{{ tgl($order->delivery_date, 'l, j M Y') }}</span></div>
                </div>

                <div class="receipt-sec">
                    @foreach ($order->items as $item)
                        <div class="receipt-item">
                            <div>{{ $item->product->name }}<div class="receipt-small">{{ fmt_kg($item->qty_kg) }} × {{ rupiah($item->price_per_kg) }}</div></div>
                            <div class="num">{{ rupiah($item->subtotal) }}</div>
                        </div>
                    @endforeach
                    <div class="receipt-item"><div>Subtotal sayur</div><div class="num">{{ rupiah($order->subtotal) }}</div></div>
                    <div class="receipt-item"><div>Ongkir<div class="receipt-small">{{ \App\Services\ShippingService::kmText($order->shipping_distance_km) }} · {{ \App\Services\ShippingService::sourceText($order->distance_source) }}</div></div><div class="num">{{ rupiah($order->shipping_fee) }}</div></div>
                    <div class="receipt-total"><span>TOTAL</span><span class="num">{{ rupiah($order->total) }}</span></div>
                </div>

                <div class="receipt-sec receipt-small">Transfer bank · bukti diterima {{ tgl($order->payment_submitted_at, 'H.i') }}</div>

                <div class="receipt-sec receipt-small">Untuk cek status, buka halaman Cek Pesanan lalu masukkan kode {{ $order->code }} dan nomor WhatsApp kamu.</div>

                <div class="receipt-sec text-center fw-semibold">Terima kasih sudah belanja sayur segar</div>
            </div>
        </div>
    </div>

    <div class="receipt-after">
        <div class="alert alert-warning mb-0" role="note"><strong>Penting:</strong> unduh atau simpan struk ini. Kode pesanan dibutuhkan untuk cek status.</div>
        <button type="button" class="btn btn-primary btn-lg" id="saveReceipt">Cetak pesanan</button>
        <div class="receipt-links">
            <a class="btn btn-outline-secondary" href="{{ route('order.status', $order->track_token) }}">Cek status pesanan</a>
            <a class="btn btn-outline-secondary" href="{{ route('catalog') }}">Pesan lagi</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/html-to-image.min.js') }}"></script>
<script>
    (function () {
        const struk = document.getElementById('struk');
        const saveBtn = document.getElementById('saveReceipt');
        const copyBtn = document.getElementById('copyCode');
        const code = struk.dataset.code;

        // Ingat pesanan ini di browser (maksimal 5 terakhir) untuk halaman Cek Pesanan.
        try {
            const list = JSON.parse(localStorage.getItem('tf_pesanan') || '[]').filter(o => o && o.kode !== code);
            list.unshift({ kode: code, token: struk.dataset.token, kirim: struk.dataset.kirim });
            localStorage.setItem('tf_pesanan', JSON.stringify(list.slice(0, 5)));
        } catch (e) { /* penyimpanan browser tidak tersedia: abaikan */ }

        // Selesai animasi cetak (atau langsung jika gerak dikurangi).
        const animDone = new Promise(resolve => {
            if (getComputedStyle(struk).animationName === 'none') return resolve();
            struk.addEventListener('animationend', () => resolve(), { once: true });
            setTimeout(resolve, 4000);
        });

        copyBtn.addEventListener('click', async () => {
            const original = copyBtn.textContent;
            try {
                await navigator.clipboard.writeText(code);
            } catch (e) {
                const range = document.createRange();
                range.selectNodeContents(document.getElementById('receiptCode'));
                const sel = getSelection(); sel.removeAllRanges(); sel.addRange(range);
                try { document.execCommand('copy'); } catch (e2) { /* teks sudah terpilih, salin manual */ }
            }
            copyBtn.textContent = 'Tersalin';
            setTimeout(() => copyBtn.textContent = original, 1600);
        });

        saveBtn.addEventListener('click', async () => {
            const original = saveBtn.textContent;
            saveBtn.disabled = true;
            saveBtn.textContent = 'Menyiapkan struk…';
            try {
                await animDone;
                await document.fonts.ready;
                copyBtn.style.display = 'none';
                const dataUrl = await htmlToImage.toPng(struk, { pixelRatio: 2, backgroundColor: '#ffffff' });
                const a = document.createElement('a');
                a.href = dataUrl;
                a.download = 'struk-' + code + '.png';
                document.body.appendChild(a); a.click(); a.remove();
                saveBtn.textContent = 'Struk tersimpan, cek galeri/folder Download';
            } catch (e) {
                saveBtn.textContent = 'Gagal mengunduh. Screenshot struk ini sebagai gantinya.';
            } finally {
                copyBtn.style.display = '';
                setTimeout(() => { saveBtn.textContent = original; saveBtn.disabled = false; }, 4500);
            }
        });
    })();
</script>
@endpush
