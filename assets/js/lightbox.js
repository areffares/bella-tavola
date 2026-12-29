/* =====================================================
   Bella Tavola - Gallery lightbox
   File: assets/js/lightbox.js
   ===================================================== */
(function () {
    'use strict';

    var dialog = document.getElementById('lightbox');

    // Old browsers without <dialog>: photos stay normal links
    if (!dialog || typeof dialog.showModal !== 'function') { return; }

    var links = Array.prototype.slice.call(document.querySelectorAll('[data-lightbox]'));
    if (!links.length) { return; }

    var stage    = dialog.querySelector('.lightbox__stage');
    var image    = dialog.querySelector('.lightbox__img');
    var caption  = dialog.querySelector('.lightbox__caption');
    var counter  = dialog.querySelector('.lightbox__counter');
    var closeBtn = dialog.querySelector('.lightbox__close');
    var prevBtn  = dialog.querySelector('.lightbox__prev');
    var nextBtn  = dialog.querySelector('.lightbox__next');

    var counterTemplate = dialog.getAttribute('data-counter') || '{current} / {total}';
    var total   = links.length;
    var index   = 0;
    var trigger = null;

    if (total < 2) {
        prevBtn.hidden = true;
        nextBtn.hidden = true;
        counter.hidden = true;
    }

    /* ---------- Show one photo ---------- */
    function preload(i) {
        var img = new Image();
        img.src = links[(i + total) % total].getAttribute('href');
    }

    function show(i) {
        index = (i + total) % total;

        var link = links[index];
        var alt  = link.getAttribute('data-alt') || '';

        image.src = link.getAttribute('href');
        image.alt = alt;
        caption.textContent = alt;
        counter.textContent = counterTemplate
            .replace('{current}', index + 1)
            .replace('{total}', total);

        if (total > 1) {
            preload(index + 1);
            preload(index - 1);
        }
    }

    function open(i, openedBy) {
        trigger = openedBy;
        show(i);
        dialog.showModal();
        document.body.classList.add('lightbox-open');
    }

    function close() {
        dialog.close();
    }

    /* ---------- Open from any photo ---------- */
    links.forEach(function (link, i) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            open(i, link);
        });
    });

    /* ---------- Buttons ---------- */
    closeBtn.addEventListener('click', close);
    prevBtn.addEventListener('click', function () { show(index - 1); });
    nextBtn.addEventListener('click', function () { show(index + 1); });

    /* ---------- Click on the dark area closes it ---------- */
    dialog.addEventListener('click', function (event) {
        if (event.target === dialog || event.target === stage) { close(); }
    });

    /* ---------- Keyboard (Esc is handled by the browser) ---------- */
    dialog.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowLeft')  { event.preventDefault(); show(index - 1); }
        if (event.key === 'ArrowRight') { event.preventDefault(); show(index + 1); }
    });

    /* ---------- Swipe on touch screens ---------- */
    var touchStartX = null;

    dialog.addEventListener('touchstart', function (event) {
        touchStartX = event.changedTouches[0].clientX;
    }, { passive: true });

    dialog.addEventListener('touchend', function (event) {
        if (touchStartX === null) { return; }

        var diff = event.changedTouches[0].clientX - touchStartX;
        touchStartX = null;

        if (Math.abs(diff) > 50) { show(diff < 0 ? index + 1 : index - 1); }
    }, { passive: true });

    /* ---------- Clean up when closed (button, Esc or backdrop) ---------- */
    dialog.addEventListener('close', function () {
        document.body.classList.remove('lightbox-open');
        image.removeAttribute('src');

        if (trigger) { trigger.focus(); }
    });
})();