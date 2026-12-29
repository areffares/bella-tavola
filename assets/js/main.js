/* =====================================================
   Bella Tavola - Main script
   File: assets/js/main.js
   ===================================================== */
(function () {
    'use strict';

    var header   = document.getElementById('site-header');
    var nav      = document.getElementById('primary-nav');
    var toggle   = document.querySelector('.nav-toggle');
    var backdrop = document.querySelector('.nav-backdrop');
    var backTop  = document.getElementById('back-to-top');

    var prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Mobile navigation ---------- */
    function setNav(open) {
        if (!nav || !toggle || !backdrop) { return; }
        nav.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        document.body.classList.toggle('nav-open', open);
    }

    if (nav && toggle && backdrop) {
        toggle.addEventListener('click', function () {
            setNav(!nav.classList.contains('is-open'));
        });

        backdrop.addEventListener('click', function () {
            setNav(false);
        });

        // Close the menu after tapping any link inside it
        nav.addEventListener('click', function (event) {
            if (event.target.closest('a')) { setNav(false); }
        });

        // Close with the Escape key and return focus to the button
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && nav.classList.contains('is-open')) {
                setNav(false);
                toggle.focus();
            }
        });

        // If the window grows to desktop size, make sure the menu is reset
        var desktopQuery = window.matchMedia('(min-width: 1100px)');
        desktopQuery.addEventListener('change', function (event) {
            if (event.matches) { setNav(false); }
        });
    }

    /* ---------- Header + back-to-top on scroll ---------- */
    var ticking = false;

    function onScroll() {
        var y = window.scrollY || window.pageYOffset;

        if (header) { header.classList.toggle('is-scrolled', y > 40); }
        if (backTop) { backTop.classList.toggle('is-visible', y > 600); }

        ticking = false;
    }

    window.addEventListener('scroll', function () {
        if (!ticking) {
            window.requestAnimationFrame(onScroll);
            ticking = true;
        }
    }, { passive: true });

    onScroll();

    if (backTop) {
        backTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
        });
    }

    /* ---------- Scroll-reveal animation ---------- */
    var revealItems = document.querySelectorAll('.reveal');

    if (revealItems.length) {
        if ('IntersectionObserver' in window) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

            revealItems.forEach(function (item) { observer.observe(item); });
        } else {
            // Very old browsers: just show everything
            revealItems.forEach(function (item) { item.classList.add('is-visible'); });
        }
    }
})();