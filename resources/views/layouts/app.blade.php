<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · Tunika Farm</title>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('img/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    {{-- CSS tambahan setiap halaman --}}
    @stack('styles')
</head>
<body>
    {{-- Bar atas khusus layar kecil (HP) --}}
    <div class="mobile-bar">
        <a class="brand" href="{{ route('dashboard') }}">
            <img class="brand-logo"
                src="{{ asset('img/logo.png') }}"
                width="420"
                height="463"
                alt="Tunika Farm">
        </a>

        <button class="btn btn-sm btn-outline-light"
            type="button"
            data-bs-toggle="offcanvas"
            data-bs-target="#mobileMenu"
            aria-controls="mobileMenu">
            Menu
        </button>
    </div>

    <div class="offcanvas offcanvas-start sidebar-mobile"
        tabindex="-1"
        id="mobileMenu"
        aria-label="Menu">
        <div class="offcanvas-header">
            <button type="button"
                class="btn-close btn-close-white ms-auto"
                data-bs-dismiss="offcanvas"
                aria-label="Tutup">
            </button>
        </div>
        <div class="offcanvas-body">
            @include('partials.sidebar')
        </div>
    </div>

    <div class="app-shell">
        @include('partials.sidebar')

        <main class="main-content">
            <header class="admin-topbar">
                <div class="admin-topbar-title">
                    <span class="admin-topbar-dot"></span>
                    <span>Panel {{ auth()->user()->roleLabel() }}</span>
                </div>
                <div class="admin-topbar-right">
                    <span class="admin-topbar-date">{{ tgl(today(), 'l, j F Y') }}</span>
                    <span class="topbar-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="topbar-user"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->roleLabel() }}</small></span>
                </div>
            </header>
            @include('partials.flash')
            @yield('content')
        </main>
    </div>

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>

    <script>
        // Konfirmasi sebelum aksi penting (tolak, batalkan, hapus)
        document.addEventListener('submit', function (e) {
            const msg = e.target.dataset.confirm;

            if (msg && !window.confirm(msg)) {
                e.preventDefault();
            }
        });
    </script>

    {{-- JavaScript tambahan setiap halaman --}}
    @stack('scripts')
</body>
</html>
