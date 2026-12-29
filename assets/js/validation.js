/* =====================================================
   Bella Tavola - Form validation and booking times
   File: assets/js/validation.js
   ===================================================== */
(function () {
    'use strict';

    var form = document.querySelector('form[data-validate]');
    if (!form) { return; }

    var EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var PHONE_PATTERN = /^[0-9+\-\s()]{7,25}$/;

    var fields    = Array.prototype.slice.call(form.querySelectorAll('.form-control'));
    var dateField = form.querySelector('[data-check="date"]');
    var timeField = form.querySelector('select[name="time"]');
    var submitBtn = form.querySelector('[type="submit"]');

    var schedule = {};
    try {
        schedule = JSON.parse(form.getAttribute('data-schedule') || '{}');
    } catch (error) {
        schedule = {};
    }

    var today      = form.getAttribute('data-today') || '';
    var nowMinutes = parseInt(form.getAttribute('data-now-minutes'), 10) || 0;
    var minNotice  = parseInt(form.getAttribute('data-min-notice'), 10) || 0;
    var clock12    = form.getAttribute('data-clock') === '12';

    var submitting   = false;
    var originalText = submitBtn ? submitBtn.textContent : '';

    /* =====================================================
       Booking times
       ===================================================== */
    function toMinutes(slot) {
        var parts = slot.split(':');
        return parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
    }

    function formatTime(slot) {
        if (!clock12) { return slot; }

        var parts  = slot.split(':');
        var hour   = parseInt(parts[0], 10);
        var suffix = hour >= 12 ? 'PM' : 'AM';

        return (hour % 12 || 12) + ':' + parts[1] + ' ' + suffix;
    }

    // Returns the bookable slots for a YYYY-MM-DD date, or null if the date is not usable yet
    function slotsForDate(value) {
        var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
        if (!match) { return null; }

        var date = new Date(parseInt(match[1], 10), parseInt(match[2], 10) - 1, parseInt(match[3], 10));
        var isoDay = date.getDay() === 0 ? 7 : date.getDay();
        var slots = (schedule[isoDay] || []).slice();

        if (value === today) {
            slots = slots.filter(function (slot) {
                return toMinutes(slot) >= nowMinutes + minNotice;
            });
        }
        return slots;
    }

    function populateTimes() {
        if (!dateField || !timeField) { return; }

        var slots = slotsForDate(dateField.value);
        if (slots === null) { return; }   // no valid date yet: keep the full list

        var selected = timeField.value;
        timeField.innerHTML = '';

        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = timeField.getAttribute('data-placeholder') || '';
        timeField.appendChild(placeholder);

        slots.forEach(function (slot) {
            var option = document.createElement('option');
            option.value = slot;
            option.textContent = formatTime(slot);
            timeField.appendChild(option);
        });

        if (slots.indexOf(selected) !== -1) {
            timeField.value = selected;
        }
    }

    /* =====================================================
       Validation
       ===================================================== */
    function errorBox(field) {
        var group = field.closest('.form-group');
        return group ? group.querySelector('.form-error') : null;
    }

    function showError(field) {
        var box = errorBox(field);
        var message = field.getAttribute('data-error') || field.validationMessage;

        if (field.dataset.closed === '1') {
            message = field.getAttribute('data-error-closed') || message;
        }

        field.classList.add('is-invalid');
        field.setAttribute('aria-invalid', 'true');
        if (box) { box.textContent = message; }
    }

    function clearError(field) {
        field.classList.remove('is-invalid');
        field.removeAttribute('aria-invalid');
    }

    function check(field) {
        var type   = field.getAttribute('data-check');
        var value  = field.value.trim();
        var minLen = parseInt(field.getAttribute('minlength'), 10);

        field.setCustomValidity('');
        field.dataset.closed = '0';

        if (field.required && value === '') {
            field.setCustomValidity('required');
        } else if (value !== '' && minLen && value.length < minLen) {
            field.setCustomValidity('too short');
        } else if (value !== '' && type === 'email' && !EMAIL_PATTERN.test(value)) {
            field.setCustomValidity('invalid email');
        } else if (value !== '' && type === 'phone' && !PHONE_PATTERN.test(value)) {
            field.setCustomValidity('invalid phone');
        } else if (value !== '' && type === 'date') {
            var slots = slotsForDate(value);

            if (slots !== null && slots.length === 0) {
                field.setCustomValidity('closed');
                field.dataset.closed = '1';
            }
        }

        return field.checkValidity();
    }

    function refresh(field) {
        if (check(field)) {
            clearError(field);
        } else {
            showError(field);
        }
    }

    /* =====================================================
       Events
       ===================================================== */
    fields.forEach(function (field) {
        var changeEvent = (field.tagName === 'SELECT' || field.type === 'date') ? 'change' : 'input';

        field.addEventListener('blur', function () {
            if (field.value.trim() === '' && !field.classList.contains('is-invalid')) { return; }
            refresh(field);
        });

        field.addEventListener(changeEvent, function () {
            if (field.classList.contains('is-invalid')) { refresh(field); }
        });
    });

    if (dateField) {
        dateField.addEventListener('change', function () {
            populateTimes();
            if (timeField) { clearError(timeField); }
            if (dateField.value) { refresh(dateField); }
        });
    }

    form.addEventListener('submit', function (event) {
        if (submitting) {
            event.preventDefault();
            return;
        }

        var firstInvalid = null;

        fields.forEach(function (field) {
            if (check(field)) {
                clearError(field);
            } else {
                showError(field);
                if (!firstInvalid) { firstInvalid = field; }
            }
        });

        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();
            return;
        }

        submitting = true;

        if (submitBtn) {
            submitBtn.classList.add('is-loading');
            submitBtn.setAttribute('aria-disabled', 'true');
            submitBtn.textContent = submitBtn.getAttribute('data-loading-text') || submitBtn.textContent;
        }
    });

    // If the visitor comes back with the browser's Back button, unlock the button
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted || !submitBtn) { return; }

        submitting = false;
        submitBtn.classList.remove('is-loading');
        submitBtn.removeAttribute('aria-disabled');
        submitBtn.textContent = originalText;
    });

    /* ---------- Initial state ---------- */
    populateTimes();
})();