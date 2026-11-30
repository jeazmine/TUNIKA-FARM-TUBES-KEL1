<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Pesan Sayur') · Tunika Farm</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('img/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="d-flex flex-column">
    <header class="public-header">
        <div class="container py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <a class="brand" href="{{ route('catalog') }}"><img class="brand-logo" src="{{ asset('img/logo.png') }}" width="420" height="463" alt="Tunika Farm"></a>
            <nav class="nav" aria-label="Menu pembeli">
                <a class="nav-link {{ request()->routeIs('catalog*') ? 'active' : '' }}" href="{{ route('catalog') }}">Pesan Sayur</a>
                <a class="nav-link {{ request()->routeIs('track*') ? 'active' : '' }}" href="{{ route('track') }}">Cek Pesanan</a>
            </nav>
        </div>
    </header>

    <main class="container py-4 flex-grow-1">
        @yield('content')
    </main>

    <footer class="public-footer">
        <div class="container py-3 d-flex flex-wrap justify-content-between gap-2 small">
            <span class="text-muted">© {{ date('Y') }} Tunika Farm · Sayur hidroponik segar · Kirim Senin, Rabu, Jumat</span>
            {{-- Login internal sengaja diletakkan di footer, tidak di menu utama pembeli --}}
            <a href="{{ route('login') }}">Login staf</a>
        </div>
    </footer>

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
