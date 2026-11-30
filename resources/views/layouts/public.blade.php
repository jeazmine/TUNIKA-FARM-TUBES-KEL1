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
        <div class="container hero-nav">
            <a class="brand" href="{{ route('catalog') }}"><img class="brand-logo" src="{{ asset('img/logo.png') }}" width="420" height="463" alt="Tunika Farm"></a>
            <span class="hero-nav-sep d-none d-lg-block" aria-hidden="true"></span>

            <button class="hero-nav-toggle d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#publicMenu" aria-controls="publicMenu" aria-expanded="false" aria-label="Buka menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>

            <div class="collapse hero-nav-collapse" id="publicMenu">
                <nav class="hero-nav-links" aria-label="Menu pembeli">
                    <a class="{{ request()->routeIs('catalog') ? 'active' : '' }}" href="{{ route('catalog') }}" @if(request()->routeIs('catalog')) aria-current="page" @endif>Beranda</a>
                    <a href="{{ route('catalog') }}#pesan">Pesan Sayur</a>
                    <a class="{{ request()->routeIs('track*') ? 'active' : '' }}" href="{{ route('track') }}" @if(request()->routeIs('track*')) aria-current="page" @endif>Cek Pesanan</a>
                </nav>
                <div class="hero-nav-actions">
                    <a href="{{ route('track') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/></svg>
                        Cek Pesanan
                    </a>
                    <span class="hero-nav-sep" aria-hidden="true"></span>
                    <a href="{{ route('catalog') }}#pesan">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2.5l2 11h10l2-8H7"/><circle cx="9" cy="19" r="1.3"/><circle cx="17" cy="19" r="1.3"/></svg>
                        Pesanan
                    </a>
                </div>
            </div>
        </div>
    </header>

    @yield('hero')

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
