/*
 * Animasi halaman pembeli: scroll reveal untuk elemen ber-atribut data-reveal.
 *   data-reveal                  : fade-in + naik saat elemen masuk layar
 *   data-reveal-delay="100"      : jeda dalam milidetik
 * Tanpa library. Tiap elemen hanya beranimasi sekali, lalu observer berhenti mengamatinya.
 * Animasi saat halaman dibuka (hero) murni CSS lewat atribut data-load.
 */
(function () {
    var root = document.documentElement;
    // js-anim dipasang skrip kecil di <head>; tidak ada berarti gerak dikurangi atau JS tidak lengkap.
    if (!root.classList.contains('js-anim')) { window.__animReady = true; return; }

    var items = [].slice.call(document.querySelectorAll('[data-reveal]'));
    items.forEach(function (el) {
        el.style.setProperty('--reveal-delay', (parseInt(el.getAttribute('data-reveal-delay'), 10) || 0) + 'ms');
    });

    function show(el, instant) {
        if (instant) el.classList.add('reveal-now');
        el.classList.add('is-visible');
    }

    // Browser lama tanpa IntersectionObserver: tampilkan semuanya.
    if (!('IntersectionObserver' in window)) {
        items.forEach(function (el) { show(el, true); });
        window.__animReady = true;
        return;
    }

    // Dibuka lewat tautan #pesan: bagian form langsung tampil tanpa animasi.
    var jumpToForm = location.hash === '#pesan';
    var pending = items.filter(function (el) {
        if (jumpToForm && el.closest('#pesan')) { show(el, true); return false; }
        return true;
    });

    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            show(entry.target, false);
            io.unobserve(entry.target);
        });
    }, { threshold: 0.15 });
    pending.forEach(function (el) { io.observe(el); });

    window.__animReady = true;
})();
