/* =====================================================
   Bella Tavola - Menu category filter
   File: assets/js/menu-filter.js
   ===================================================== */
(function () {
    'use strict';

    var bar = document.querySelector('[data-menu-filter]');
    if (!bar) { return; }

    var tabs    = Array.prototype.slice.call(bar.querySelectorAll('[data-filter]'));
    var groups  = Array.prototype.slice.call(document.querySelectorAll('.menu-group'));
    var content = document.getElementById('menu-content');

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Show one category (or "all") ---------- */
    function apply(slug) {
        groups.forEach(function (group) {
            var shouldShow = slug === 'all' || group.getAttribute('data-category') === slug;

            if (shouldShow && group.hidden) {
                group.hidden = false;
                group.classList.add('is-entering');
                window.setTimeout(function () {
                    group.classList.remove('is-entering');
                }, 700);
            } else if (!shouldShow) {
                group.hidden = true;
                group.classList.remove('is-entering');
            }
        });

        tabs.forEach(function (tab) {
            var isActive = tab.getAttribute('data-filter') === slug;
            tab.classList.toggle('is-active', isActive);

            if (isActive) {
                tab.setAttribute('aria-current', 'true');
            } else {
                tab.removeAttribute('aria-current');
            }
        });
    }

    /* ---------- Keep the active tab visible inside the scrolling bar ---------- */
    function revealTab(tab) {
        var list = tab.closest('.menu-filter__list');
        if (!list) { return; }

        var target = tab.offsetLeft - (list.clientWidth - tab.offsetWidth) / 2;
        list.scrollTo({ left: Math.max(0, target), behavior: reduceMotion ? 'auto' : 'smooth' });
    }

    /* ---------- If the user is far down, bring them back to the top of the menu ---------- */
    function scrollToContentTop() {
        if (!content) { return; }

        var header = document.getElementById('site-header');
        var offset = (header ? header.offsetHeight : 0) + bar.offsetHeight + 16;
        var top    = content.getBoundingClientRect().top + window.pageYOffset - offset;

        if (window.pageYOffset > top) {
            window.scrollTo({ top: top, behavior: reduceMotion ? 'auto' : 'smooth' });
        }
    }

    /* ---------- Tab clicks ---------- */
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function (event) {
            event.preventDefault();

            var slug = tab.getAttribute('data-filter');
            apply(slug);
            revealTab(tab);
            scrollToContentTop();

            // Update the address bar so the filter survives a refresh or a language switch
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', tab.getAttribute('href'));
            }
        });
    });

    /* ---------- Initial state (from the server-rendered active tab) ---------- */
    var activeTab = bar.querySelector('.is-active');
    if (activeTab) {
        apply(activeTab.getAttribute('data-filter'));
        revealTab(activeTab);
    }
})();