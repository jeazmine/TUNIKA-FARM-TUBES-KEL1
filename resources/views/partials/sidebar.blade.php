@php
    $user = auth()->user();
    $newOrders = \App\Models\Order::awaitingVerification()->count();
    $newComplaints = \App\Models\Complaint::where('status', 'diajukan')->count();
    $menu = [
    ['dashboard', 'Dashboard', 'dashboard', 'dashboard', 'Utama'],
    ['orders.index', 'Pesanan', 'orders.*', 'cart', null],
    ['complaints.index', 'Komplain & Retur', 'complaints.*', 'truck', null],
    ['schedule.index', 'Jadwal Kirim', 'schedule.*', 'truck', null],
    ['tables.index', 'Meja Produksi', 'tables.*', 'sprout', 'Operasional'],
    ['harvests.index', 'Input Panen', 'harvests.*', 'wheat', null],
    ['expenses.index', 'Pengeluaran', 'expenses.*', 'wallet', null],
    ['customers.index', 'Pelanggan', 'customers.*', 'users', 'Data'],
];

$ownerMenu = [
    ['reports.index', 'Laporan Keuangan', 'reports.index', 'chart'],
    ['reports.sales-monthly', 'Penjualan Bulanan', 'reports.sales-monthly', 'chart'],
    ['products.index', 'Produk & Harga', 'products.*', 'leaf'],
    ['users.index', 'Kelola Pengguna', 'users.*', 'user-cog'],
];
@endphp
<aside class="sidebar">
    <a class="brand sidebar-brand" href="{{ route('dashboard') }}">
    <span class="brand-mark">
    <img src="{{ asset('img/logo.png') }}" alt="Logo Tunika Farm">
</span>

    <span class="brand-copy"><strong>Tunika Farm</strong><small>SMART HYDROPONIC FARM</small></span>
    </a>

    <div class="sidebar-caption">MENU UTAMA</div>
    <nav class="nav flex-column gap-1" aria-label="Menu utama">
        @foreach ($menu as [$route, $label, $pattern, $icon, $section])
            @if ($section && !$loop->first)
                <div class="nav-section">{{ $section }}</div>
            @endif
            <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>
                <span class="nav-item-label"><span class="nav-icon" aria-hidden="true"><x-icon :name="$icon" /></span>{{ $label }}</span>
                @if ($route === 'orders.index' && $newOrders)
                    <span class="badge badge-lime rounded-pill">{{ $newOrders }}</span>
                @endif
                @if ($route === 'complaints.index' && $newComplaints)
                    <span class="badge badge-lime rounded-pill">{{ $newComplaints }}</span>
                @endif
            </a>
        @endforeach
        @if ($user->isPemilik())
            <div class="nav-section">MANAJEMEN</div>
            @foreach ($ownerMenu as [$route, $label, $pattern, $icon])
                <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}">
                    <span class="nav-item-label"><span class="nav-icon" aria-hidden="true"><x-icon :name="$icon" /></span>{{ $label }}</span>
                </a>
            @endforeach
        @endif
    </nav>

    <div class="sidebar-user">
        <div class="sidebar-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
        <div class="sidebar-user-meta"><strong>{{ $user->name }}</strong><small>{{ $user->roleLabel() }}</small></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sidebar-logout" title="Keluar" aria-label="Keluar"><x-icon name="log-out" :size="18" /></button>
        </form>
    </div>
    <a class="sidebar-public-link" href="{{ route('catalog') }}" target="_blank" rel="noopener"><x-icon name="external" :size="14" /> Lihat halaman pembeli</a>
</aside>
