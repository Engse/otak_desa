/* Interaksi portal warga: reveal on scroll, counter animasi, header, aksesibilitas. */
(function () {
    'use strict';

    // Header: bayangan saat scroll
    var header = document.querySelector('.site-header');
    function onScroll() { if (header) { header.classList.toggle('scrolled', window.scrollY > 8); } }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Reveal on scroll
    var reveals = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) { entry.target.classList.add('in'); io.unobserve(entry.target); }
            });
        }, { threshold: 0.12 });
        reveals.forEach(function (el) { io.observe(el); });
    } else {
        reveals.forEach(function (el) { el.classList.add('in'); });
    }

    // Counter animasi: <span data-count="1234">0</span>
    var counters = document.querySelectorAll('[data-count]');
    function animateCount(el) {
        var target = parseFloat(el.getAttribute('data-count')) || 0;
        var suffix = el.getAttribute('data-suffix') || '';
        var duration = 1200, start = null;
        function step(ts) {
            if (start === null) { start = ts; }
            var p = Math.min((ts - start) / duration, 1);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(target * eased).toLocaleString('id-ID') + suffix;
            if (p < 1) { requestAnimationFrame(step); }
        }
        requestAnimationFrame(step);
    }
    if ('IntersectionObserver' in window) {
        var co = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) { if (entry.isIntersecting) { animateCount(entry.target); co.unobserve(entry.target); } });
        }, { threshold: 0.4 });
        counters.forEach(function (el) { co.observe(el); });
    } else {
        counters.forEach(function (el) { el.textContent = Number(el.getAttribute('data-count')).toLocaleString('id-ID'); });
    }

    // Aksesibilitas: ukuran huruf & kontras tinggi (disimpan di localStorage)
    var root = document.documentElement;
    try {
        if (localStorage.getItem('a11y-font')) { root.setAttribute('data-font', localStorage.getItem('a11y-font')); }
        if (localStorage.getItem('a11y-contrast')) { root.setAttribute('data-contrast', localStorage.getItem('a11y-contrast')); }
    } catch (e) { /* localStorage tidak tersedia */ }

    window.desaA11y = function (action) {
        var font = root.getAttribute('data-font') || 'md';
        var order = ['md', 'lg', 'xl'];
        try {
            if (action === 'bigger') { font = order[Math.min(order.indexOf(font) + 1, 2)]; root.setAttribute('data-font', font); localStorage.setItem('a11y-font', font); }
            if (action === 'smaller') { font = order[Math.max(order.indexOf(font) - 1, 0)]; root.setAttribute('data-font', font); localStorage.setItem('a11y-font', font); }
            if (action === 'contrast') {
                var on = root.getAttribute('data-contrast') === 'high';
                if (on) { root.removeAttribute('data-contrast'); localStorage.removeItem('a11y-contrast'); }
                else { root.setAttribute('data-contrast', 'high'); localStorage.setItem('a11y-contrast', 'high'); }
            }
            if (action === 'reset') { root.removeAttribute('data-font'); root.removeAttribute('data-contrast'); localStorage.removeItem('a11y-font'); localStorage.removeItem('a11y-contrast'); }
        } catch (e) { /* abaikan */ }
    };
})();
