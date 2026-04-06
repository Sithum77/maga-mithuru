/* Maga Mithuru UI helpers — toasts, password toggles, loading states.
   Pure presentation layer: never touches backend endpoints. */
(function (w, d) {
    'use strict';

    var MM = {};

    MM.escapeHtml = function (value) {
        var div = d.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    };

    var ICONS = {
        success: 'bi-check-circle-fill',
        error: 'bi-exclamation-octagon-fill',
        warning: 'bi-exclamation-triangle-fill',
        info: 'bi-info-circle-fill'
    };

    function getContainer() {
        var c = d.querySelector('.mm-toast-container');
        if (!c) {
            c = d.createElement('div');
            c.className = 'mm-toast-container';
            c.setAttribute('aria-live', 'polite');
            d.body.appendChild(c);
        }
        return c;
    }

    /** showToast(message, type = 'info' | 'success' | 'error' | 'warning', duration = 4500) */
    MM.showToast = function (message, type, duration) {
        type = ICONS[type] ? type : 'info';
        duration = duration || 4500;
        var toast = d.createElement('div');
        toast.className = 'mm-toast ' + type;
        toast.setAttribute('role', 'status');

        var icon = d.createElement('i');
        icon.className = 'bi ' + ICONS[type] + ' mm-toast-icon';
        var body = d.createElement('div');
        body.className = 'mm-toast-body';
        body.textContent = message; // textContent => safe against injected markup
        var close = d.createElement('button');
        close.type = 'button';
        close.className = 'mm-toast-close';
        close.setAttribute('aria-label', 'Dismiss');
        close.innerHTML = '<i class="bi bi-x-lg"></i>';

        toast.appendChild(icon);
        toast.appendChild(body);
        toast.appendChild(close);
        getContainer().appendChild(toast);

        function dismiss() {
            if (toast.classList.contains('is-leaving')) return;
            toast.classList.add('is-leaving');
            setTimeout(function () { toast.remove(); }, 350);
        }
        close.addEventListener('click', dismiss);
        setTimeout(dismiss, duration);
        return toast;
    };
    w.showToast = MM.showToast;

    /** Toggle a button's loading state (spinner overlay, keeps width). */
    MM.setLoading = function (btn, on) {
        if (!btn) return;
        if (!btn.querySelector('.mm-btn-label')) {
            btn.innerHTML = '<span class="mm-btn-label">' + btn.innerHTML + '</span>';
        }
        btn.classList.toggle('is-loading', !!on);
        btn.disabled = !!on;
    };

    /** Password strength: returns {pct, label, color}. UI feedback only. */
    MM.passwordStrength = function (val) {
        var score = 0;
        if (!val) return { pct: 0, label: 'Enter a password', color: '#94A3B8' };
        if (val.length >= 4) score++;
        if (val.length >= 8) score++;
        if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
        if (/\d/.test(val)) score++;
        if (/[^A-Za-z0-9]/.test(val)) score++;
        if (score <= 2) return { pct: 33, label: 'Weak', color: '#E11D48' };
        if (score <= 3) return { pct: 66, label: 'Fair', color: '#F59E0B' };
        return { pct: 100, label: 'Strong', color: '#0D9488' };
    };

    d.addEventListener('DOMContentLoaded', function () {
        // Password eye toggles: <button data-mm-toggle="#inputId">
        d.querySelectorAll('[data-mm-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = d.querySelector(btn.getAttribute('data-mm-toggle'));
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                var i = btn.querySelector('i');
                if (i) i.className = show ? 'bi bi-eye-slash-fill' : 'bi bi-eye-fill';
            });
        });

        // Native form posts: show spinner on submit without blocking the request.
        d.querySelectorAll('form[data-mm-loading]').forEach(function (form) {
            form.addEventListener('submit', function () {
                var btn = form.querySelector('button[type="submit"]');
                if (btn && form.checkValidity()) setTimeout(function () { MM.setLoading(btn, true); }, 0);
            });
        });
    });

    // Clear any leftover button spinners when restoring from bfcache
    w.addEventListener('pageshow', function () {
        d.querySelectorAll('button.is-loading').forEach(function (btn) {
            MM.setLoading(btn, false);
        });
    });

    w.MM = MM;
})(window, document);
