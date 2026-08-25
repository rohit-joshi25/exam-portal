/* =========================
   Global Toast System
========================= */

window.showToast = function(message = "Success") {

    const toast = document.createElement('div');

    toast.className = `
        fixed top-6 right-6 z-50
        bg-white border border-green-200
        shadow-xl rounded-xl px-6 py-4
        transform translate-x-full opacity-0
        transition-all duration-500
    `;

    toast.innerHTML = `
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 flex items-center justify-center
                        rounded-full bg-green-100 text-green-600">
                ✓
            </div>
            <span class="text-sm font-semibold text-gray-800">
                ${message}
            </span>
        </div>
    `;

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.classList.remove('translate-x-full','opacity-0');
    }, 50);

    setTimeout(() => {
        toast.classList.add('translate-x-full','opacity-0');
        setTimeout(() => toast.remove(), 500);
    }, 3000);
};


/* =========================
   Global Debounce
========================= */

window.debounce = function(func, delay = 500) {

    let timer;

    return function(...args) {
        clearTimeout(timer);
        timer = setTimeout(() => {
            func.apply(this, args);
        }, delay);
    };
};

/* =========================
   Clipboard (API + fallback)
========================= */

window.copyText = async function (text, opts = {}) {
    const value = String(text ?? '');
    if (!value) {
        return false;
    }

    let ok = false;
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(value);
            ok = true;
        }
    } catch (_) {
        ok = false;
    }

    if (!ok) {
        const ta = document.createElement('textarea');
        ta.value = value;
        ta.setAttribute('readonly', '');
        ta.style.cssText = 'position:fixed;left:-9999px;top:0';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        try {
            ok = document.execCommand('copy');
        } catch (_) {
            ok = false;
        }
        ta.remove();
    }

    if (ok) {
        if (typeof window.showToast === 'function') {
            window.showToast(opts.successMessage || 'Copied to clipboard');
        }
        if (opts.button instanceof HTMLElement) {
            const btn = opts.button;
            if (!btn.dataset.copyLabel) {
                btn.dataset.copyLabel = btn.innerHTML;
            }
            btn.textContent = opts.copiedLabel || 'Copied';
            clearTimeout(btn._copyResetTimer);
            btn._copyResetTimer = setTimeout(() => {
                btn.innerHTML = btn.dataset.copyLabel;
            }, 1600);
        }
    } else if (typeof window.showToast === 'function') {
        window.showToast(opts.failMessage || 'Could not copy — select the link and copy manually');
    }

    return ok;
};


