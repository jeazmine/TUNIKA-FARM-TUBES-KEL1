@extends('layouts.public')
@section('title', 'Cek Pesanan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 d-flex flex-column gap-4">
        <div>
            <h1 class="h2 mb-1">Cek status pesanan</h1>
            <p class="text-muted mb-0">Masukkan kode pesanan dan nomor WhatsApp yang kamu pakai saat memesan.</p>
        </div>

        <form method="POST" action="{{ route('track.check') }}" class="card card-body" novalidate>
            @csrf
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label" for="code">Kode pesanan</label>
                    <input class="form-control @error('code') is-invalid @enderror" id="code" name="code" value="{{ old('code', $code) }}" placeholder="Contoh: TF-0026">
                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="whatsapp">Nomor WhatsApp</label>
                    <input class="form-control @error('whatsapp') is-invalid @enderror" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" inputmode="tel" placeholder="08xxxxxxxxxx">
                    @error('whatsapp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="mt-3"><button type="submit" class="btn btn-primary">Cek pesanan</button></div>
        </form>

        @if ($order)
            @include('public._order-card', ['order' => $order, 'public' => false])
        @endif

        <section class="card" aria-labelledby="lupaHead"><div class="card-body d-flex flex-column gap-3">
            <div>
                <h2 class="h5 mb-1" id="lupaHead">Lupa kode pesanan?</h2>
                <p class="text-muted small mb-0">Masukkan nomor WhatsApp yang kamu pakai saat memesan. Kami tampilkan daftar pesanannya, lalu pilih yang mau dicek.</p>
            </div>
            <form method="POST" action="{{ route('track.forgot') }}" class="d-flex flex-wrap gap-2 align-items-start" novalidate>
                @csrf
                <div class="flex-grow-1" style="min-width: 220px">
                    <label class="visually-hidden" for="forgot_wa">Nomor WhatsApp</label>
                    <input class="form-control @error('forgot_wa') is-invalid @enderror" id="forgot_wa" name="forgot_wa" value="{{ old('forgot_wa') }}" inputmode="tel" placeholder="08xxxxxxxxxx">
                    @error('forgot_wa') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="btn btn-outline-primary">Cari pesanan</button>
            </form>
            @isset($found)
                @if ($found->isEmpty())
                    <p class="mb-0" role="status">Belum ada pesanan dengan nomor ini.</p>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Kode</th><th>Tanggal kirim</th><th class="text-end">Total</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($found as $f)
                                    <tr>
                                        <td class="fw-bold text-nowrap">{{ $f->code }}</td>
                                        <td class="text-nowrap">{{ tgl($f->delivery_date) }}</td>
                                        <td class="text-end text-nowrap">{{ rupiah($f->total) }}</td>
                                        <td>@include('partials.status', ['order' => $f])</td>
                                        <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('track', ['kode' => $f->code]) }}#kode">Lihat detail</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="small text-muted mb-0">Untuk melihat detail, masukkan kode dan nomor WhatsApp di formulir atas. Alamat dan bukti transfer tidak ditampilkan di daftar ini.</p>
                @endif
            @endisset
        </div></section>

        <section class="card d-none" id="deviceOrders" aria-labelledby="deviceHead"><div class="card-body">
            <h2 class="h5 mb-2" id="deviceHead">Pesanan kamu di perangkat ini</h2>
            <div class="d-flex flex-wrap gap-2" id="deviceList"></div>
        </div></section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Pesanan yang dibuat di perangkat ini (disimpan di browser, maksimal 5) jadi tombol ke halaman statusnya.
    try {
        const list = JSON.parse(localStorage.getItem('tf_pesanan') || '[]');
        if (Array.isArray(list) && list.length) {
            const box = document.getElementById('deviceList');
            list.slice(0, 5).forEach(o => {
                if (!o || !/^TF-\d+$/.test(o.kode) || !/^[A-Za-z0-9]{32}$/.test(o.token)) return;
                const a = document.createElement('a');
                a.className = 'btn btn-outline-primary';
                a.href = '{{ url('/pesanan') }}/' + o.token;
                a.textContent = o.kode + (o.kirim ? ' · kirim ' + o.kirim : '');
                box.appendChild(a);
            });
            if (box.children.length) document.getElementById('deviceOrders').classList.remove('d-none');
        }
    } catch (e) { /* penyimpanan browser tidak tersedia: abaikan */ }
</script>
@endpush
