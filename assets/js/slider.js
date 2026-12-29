/* =====================================================
   Bella Tavola - Testimonial slider
   File: assets/js/slider.js
   ===================================================== */
(function () {
    'use strict';

    var slider = document.querySelector('[data-slider]');
    if (!slider) { return; }

    var track   = slider.querySelector('.slider__track');
    var slides  = Array.prototype.slice.call(slider.querySelectorAll('.slide'));
    var prevBtn = slider.querySelector('[data-slider-prev]');
    var nextBtn = slider.querySelector('[data-slider-next]');
    var dotsBox = slider.querySelector('.slider__dots');
    var controls = slider.querySelector('.slider__controls');

    var gotoLabel  = slider.getAttribute('data-label-goto')  || 'Go to slide {n}';
    var slideLabel = slider.getAttribute('data-label-slide') || 'Slide {current} of {total}';
    var interval   = parseInt(slider.getAttribute('data-interval'), 10) || 6000;

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var total = slides.length;
    var index = 0;
    var timer = null;
    var userTookControl = false;
    var dots = [];

    // Nothing to slide with fewer than 2 items
    if (total < 2) {
        if (controls) { controls.style.display = 'none'; }
        return;
    }

    /* ---------- Build the dots ---------- */
    slides.forEach(function (slide, i) {
        slide.setAttribute('role', 'group');
        slide.setAttribute('aria-roledescription', 'slide');
        slide.setAttribute('aria-label',
            slideLabel.replace('{current}', i + 1).replace('{total}', total));

        var dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'slider__dot';
        dot.setAttribute('aria-label', gotoLabel.replace('{n}', i + 1));
        dot.addEventListener('click', function () {
            userTookControl = true;
            stopAutoplay();
            show(i);
        });
        dotsBox.appendChild(dot);
        dots.push(dot);
    });

    /* ---------- Show one slide ---------- */
    function show(i) {
        index = (i + total) % total;

        track.style.transform = 'translateX(' + (-index * 100) + '%)';

        slides.forEach(function (slide, n) {
            slide.setAttribute('aria-hidden', n === index ? 'false' : 'true');
        });

        dots.forEach(function (dot, n) {
            if (n === index) {
                dot.setAttribute('aria-current', 'true');
            } else {
                dot.removeAttribute('aria-current');
            }
        });
    }

    /* ---------- Autoplay ---------- */
    function startAutoplay() {
        if (reduceMotion || userTookControl || timer) { return; }
        timer = window.setInterval(function () { show(index + 1); }, interval);
    }

    function stopAutoplay() {
        if (timer) {
            window.clearInterval(timer);
            timer = null;
        }
    }

    /* ---------- Buttons ---------- */
    prevBtn.addEventListener('click', function () {
        userTookControl = true;
        stopAutoplay();
        show(index - 1);
    });

    nextBtn.addEventListener('click', function () {
        userTookControl = true;
        stopAutoplay();
        show(index + 1);
    });

    /* ---------- Arrow keys while focus is inside the slider ---------- */
    slider.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowLeft') {
            userTookControl = true;
            stopAutoplay();
            show(index - 1);
        } else if (event.key === 'ArrowRight') {
            userTookControl = true;
            stopAutoplay();
            show(index + 1);
        }
    });

    /* ---------- Swipe on touch screens ---------- */
    var touchStartX = null;

    slider.addEventListener('touchstart', function (event) {
        touchStartX = event.changedTouches[0].clientX;
    }, { passive: true });

    slider.addEventListener('touchend', function (event) {
        if (touchStartX === null) { return; }

        var diff = event.changedTouches[0].clientX - touchStartX;
        touchStartX = null;

        if (Math.abs(diff) > 50) {
            userTookControl = true;
            stopAutoplay();
            show(diff < 0 ? index + 1 : index - 1);
        }
    }, { passive: true });

    /* ---------- Pause while hovering, focused, or tab hidden ---------- */
    slider.addEventListener('mouseenter', stopAutoplay);
    slider.addEventListener('mouseleave', startAutoplay);
    slider.addEventListener('focusin', stopAutoplay);
    slider.addEventListener('focusout', startAutoplay);

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) { stopAutoplay(); } else { startAutoplay(); }
    });

    /* ---------- Go ---------- */
    show(0);
    startAutoplay();
})();