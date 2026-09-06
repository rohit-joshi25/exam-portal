{{-- Shared clipboard helper: Clipboard API + textarea fallback + toast --}}
<script>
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
</script>
