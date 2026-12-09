<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title', 'Pesan Sayur') · Tunika Farm</title>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('img/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    <script>
        (function () {
            var d = document.documentElement;

            try {
                if (window.matchMedia &&
                    matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    return;
                }
            } catch (e) {}

            d.classList.add('js-anim');

            setTimeout(function () {
                if (!window.__animReady) {
                    d.classList.remove('js-anim');
                }
            }, 3000);
        })();
    </script>

    <script src="{{ asset('js/animasi.js') }}" defer></script>

    @stack('styles')
</head>

<body class="d-flex flex-column @yield('bodyClass')">

    <header class="public-header"
        @if (request()->routeIs('catalog')) data-load style="--i:0" @endif>

        <div class="container hero-nav">

            {{-- Logo --}}
            <a class="brand" href="{{ route('catalog') }}">
                <img class="brand-logo"
                     src="{{ asset('img/logo.png') }}"
                     width="420"
                     height="463"
                     alt="Tunika Farm">
            </a>

            <span class="hero-nav-sep d-none d-lg-block"
                  aria-hidden="true"></span>

            {{-- Tombol menu mobile --}}
            <button class="hero-nav-toggle d-lg-none"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#publicMenu"
                    aria-controls="publicMenu"
                    aria-expanded="false"
                    aria-label="Buka menu">

                <svg width="22" height="22"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.6"
                     stroke-linecap="round"
                     aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>

            {{-- Navigasi --}}
            <div class="collapse hero-nav-collapse" id="publicMenu">

                <nav class="hero-nav-links" aria-label="Menu pembeli">

                    <a class="{{ request()->routeIs('catalog') ? 'active' : '' }}"
                       href="{{ route('catalog') }}#pesan"
                       @if(request()->routeIs('catalog')) aria-current="page" @endif>
                        Pesan Sayur
                    </a>

                    <a class="{{ request()->routeIs('track*') ? 'active' : '' }}"
                       href="{{ route('track') }}"
                       @if(request()->routeIs('track*')) aria-current="page" @endif>
                        Cek Pesanan
                    </a>

                    {{-- Pelanggan yang sudah login --}}
                    @auth('customer')

                        <a class="{{ request()->routeIs('customer.account') ? 'active' : '' }}"
                           href="{{ route('customer.account') }}">
                            Akun Saya
                        </a>

                    @else

                        {{-- Pelanggan yang belum login --}}
                        <a class="{{ request()->routeIs('customer.login') ? 'active' : '' }}"
                           href="{{ route('customer.login') }}">
                            Masuk
                        </a>

                        <a class="{{ request()->routeIs('customer.register') ? 'active' : '' }}"
                           href="{{ route('customer.register') }}">
                            Daftar
                        </a>

                    @endauth

                </nav>
            </div>
        </div>
    </header>

    {{-- Hero --}}
    @yield('hero')

    {{-- Konten halaman --}}
    <main class="container py-4 flex-grow-1">
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="public-footer">

        <div class="container py-3 d-flex flex-wrap justify-content-between gap-2 small">

            <span class="text-muted">
                © {{ date('Y') }} Tunika Farm · Sayur hidroponik segar ·
                Kirim Senin, Rabu, Jumat
            </span>

            {{-- Login internal pemilik dan staf --}}
            <a href="{{ route('login') }}">
                Login staf
            </a>

        </div>
    </footer>

    {{-- JavaScript --}}
    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>

    @stack('scripts')

</body>
</html>
