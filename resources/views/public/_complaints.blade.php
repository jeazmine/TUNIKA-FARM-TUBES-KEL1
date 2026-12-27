<section class="card">
    <div class="card-body d-flex flex-column gap-3">
        <h2 class="h5 mb-0">Komplain dan retur</h2>

        @foreach ($order->complaints()->with('item.product')->get() as $complaint)
            <div class="border rounded-3 p-3 d-flex flex-column gap-1">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <strong>{{ \App\Models\Complaint::TYPES[$complaint->type] }}</strong>
                    <span class="badge {{ $complaint->badge() }}">{{ $complaint->statusLabel() }}</span>
                </div>
                <div class="small text-muted">Diajukan {{ tgl($complaint->created_at, 'j M Y') }}, {{ $complaint->itemText() }}</div>
                <div>{{ $complaint->description }}</div>
                @if ($complaint->resolution === 'refund')
                    <div>Uang kembali {{ rupiah($complaint->refund_amount) }} ke {{ $complaint->refund_account ?: 'rekeningmu (staf akan menghubungi)' }}.</div>
                @elseif ($complaint->resolution === 'kirim_ulang')
                    <div>Pengganti dikirim {{ tgl($complaint->replacement_date, 'l, j M Y') }}.</div>
                @endif
                @if ($complaint->staff_note) <div>Catatan staf: {{ $complaint->staff_note }}</div> @endif
                @if ($complaint->photo) <a href="{{ route('complaint.photo', $complaint) }}" target="_blank" rel="noopener">Lihat foto</a> @endif
            </div>
        @endforeach

        @if ($reason = $order->complaintBlockReason())
            <p class="small text-muted mb-0">{{ $reason }}</p>
        @else
            <p class="mb-0">Ada yang salah dengan pesananmu? Laporkan paling lambat {{ config('tunika.komplain_hari') }} hari setelah tanggal kirim.</p>
            <div><a class="btn btn-primary" href="{{ route('complaint.create', $order->track_token) }}">Ajukan komplain</a></div>
        @endif
    </div>
</section>
