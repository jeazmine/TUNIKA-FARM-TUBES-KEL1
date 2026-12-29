@if (filled(config('midtrans.client_key')))
<div class="card">
    <div class="card-body d-flex flex-column gap-2">
        <h2 class="h5 mb-0">Bayar online (otomatis terverifikasi)</h2>
        <p class="small text-muted mb-0">Virtual account, e-wallet, QRIS, dan lainnya. Tidak perlu unggah bukti.</p>
        <button type="button" class="btn btn-primary btn-lg" id="midtransPay">Bayar online</button>
        <div class="text-danger small" id="midtransError" role="alert"></div>
    </div>
</div>

@push('scripts')
<script src="{{ app(\App\Services\MidtransService::class)->host('app') }}/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
    document.getElementById('midtransPay').addEventListener('click', async function () {
        const btn = this;
        const error = document.getElementById('midtransError');
        btn.disabled = true;
        error.textContent = '';

        try {
            const res = await fetch(@json(route('midtrans.token')), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message);
            if (data.paid) return location.assign(data.finish);

            const done = () => location.assign(data.finish);
            snap.pay(data.token, {
                onSuccess: done,
                onPending: done,
                onError: done,
                onClose: () => { btn.disabled = false; },
            });
        } catch (e) {
            error.textContent = e.message || 'Gagal membuka pembayaran.';
            btn.disabled = false;
        }
    });
</script>
@endpush
@endif
