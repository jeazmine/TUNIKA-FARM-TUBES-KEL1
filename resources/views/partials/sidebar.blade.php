@php
    $user = auth()->user();
    $newOrders = \App\Models\Order::visible()->where('status', 'baru')->count();
    $menu = [
        ['dashboard', 'Dashboard', 'dashboard'],
        ['orders.index', 'Pesanan', 'orders.*'],
        ['schedule.index', 'Jadwal Kirim', 'schedule.*'],
        ['tables.index', 'Meja Produksi', 'tables.*'],
        ['harvests.index', 'Input Panen', 'harvests.*'],
        ['expenses.index', 'Pengeluaran', 'expenses.*'],
        ['customers.index', 'Pelanggan', 'customers.*'],
    ];
    $ownerMenu = [
        ['reports.index', 'Laporan Keuangan', 'reports.*'],
        ['products.index', 'Produk & Harga', 'products.*'],
        ['areas.index', 'Area Pengiriman', 'areas.*'],
        ['users.index', 'Kelola Pengguna', 'users.*'],
    ];
@endphp
<aside class="sidebar">
    <a class="brand" href="{{ route('dashboard') }}"><img class="brand-logo" src="{{ asset('img/logo.png') }}" width="420" height="463" alt="Tunika Farm"></a>
    <nav class="nav flex-column gap-1" aria-label="Menu utama">
        @foreach ($menu as [$route, $label, $pattern])
            <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>
                <span>{{ $label }}</span>
                @if ($route === 'orders.index' && $newOrders)
                    <span class="badge badge-lime rounded-pill">{{ $newOrders }}</span>
                @endif
            </a>
        @endforeach
        @if ($user->isPemilik())
            <div class="nav-section">Khusus pemilik</div>
            @foreach ($ownerMenu as [$route, $label, $pattern])
                <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}">{{ $label }}</a>
            @endforeach
        @endif
    </nav>
    <div class="user-box">
        <div class="fw-bold">{{ $user->name }}</div>
        <div class="small mb-2" style="color: var(--tf-lime)">{{ $user->roleLabel() }}</div>
        <a class="btn btn-link d-block text-start small" href="{{ route('catalog') }}" target="_blank" rel="noopener">Lihat halaman pembeli</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-link small">Keluar</button>
        </form>
    </div>
</aside>
