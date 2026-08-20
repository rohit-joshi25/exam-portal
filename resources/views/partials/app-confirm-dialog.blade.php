{{-- Shared in-app confirm / alert (replaces browser confirm() / alert()) --}}
<div
    x-data
    x-show="$store.appDialog.open"
    x-cloak
    class="fixed inset-0 z-[100] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    :aria-labelledby="'app-dialog-title'"
    style="display: none;"
>
    <div
        class="absolute inset-0 bg-slate-900/50 backdrop-blur-[2px]"
        @click="$store.appDialog.dismiss()"
        x-transition.opacity
    ></div>

    <div
        class="relative w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl"
        @keydown.escape.window="$store.appDialog.open && $store.appDialog.dismiss()"
        x-transition
    >
        <div class="border-b border-gray-100 px-5 py-4">
            <div class="flex items-start gap-3">
                <span
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                    :class="$store.appDialog.danger ? 'bg-red-50 text-red-600' : 'bg-blue-50 text-blue-600'"
                >
                    <i class="bi text-lg" :class="$store.appDialog.mode === 'alert' ? 'bi-info-circle' : ($store.appDialog.danger ? 'bi-exclamation-triangle' : 'bi-question-circle')"></i>
                </span>
                <div class="min-w-0 pt-0.5">
                    <h3 id="app-dialog-title" class="text-base font-semibold text-gray-900" x-text="$store.appDialog.title"></h3>
                    <p class="mt-1 text-sm leading-relaxed text-gray-600" x-text="$store.appDialog.message"></p>
                </div>
            </div>
        </div>
        <div class="flex flex-col-reverse gap-2 px-5 py-4 sm:flex-row sm:justify-end">
            <button
                type="button"
                x-show="$store.appDialog.mode === 'confirm'"
                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                @click="$store.appDialog.dismiss()"
                x-text="$store.appDialog.cancelLabel"
            ></button>
            <button
                type="button"
                class="rounded-lg px-4 py-2 text-sm font-semibold text-white"
                :class="$store.appDialog.danger ? 'bg-red-600 hover:bg-red-700' : 'bg-slate-900 hover:bg-slate-800'"
                @click="$store.appDialog.accept()"
                x-text="$store.appDialog.confirmLabel"
            ></button>
        </div>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.store('appDialog', {
            open: false,
            mode: 'confirm',
            title: 'Please confirm',
            message: '',
            confirmLabel: 'Continue',
            cancelLabel: 'Cancel',
            danger: false,
            _resolve: null,

            showConfirm(message, opts = {}) {
                return this._open('confirm', message, opts);
            },

            showAlert(message, opts = {}) {
                return this._open('alert', message, {
                    title: opts.title || 'Notice',
                    confirmLabel: opts.confirmLabel || 'OK',
                    ...opts,
                });
            },

            _open(mode, message, opts = {}) {
                return new Promise((resolve) => {
                    this.mode = mode;
                    this.message = String(message || '');
                    this.title = opts.title || (mode === 'alert' ? 'Notice' : 'Please confirm');
                    this.confirmLabel = opts.confirmLabel || (mode === 'alert' ? 'OK' : 'Continue');
                    this.cancelLabel = opts.cancelLabel || 'Cancel';
                    this.danger = Boolean(opts.danger);
                    this._resolve = resolve;
                    this.open = true;
                });
            },

            accept() {
                const resolve = this._resolve;
                this.open = false;
                this._resolve = null;
                resolve?.(this.mode === 'alert' ? true : true);
            },

            dismiss() {
                const resolve = this._resolve;
                this.open = false;
                this._resolve = null;
                resolve?.(this.mode === 'alert' ? true : false);
            },
        });
    });

    window.appConfirm = function (message, opts) {
        if (window.Alpine && Alpine.store('appDialog')) {
            return Alpine.store('appDialog').showConfirm(message, opts || {});
        }
        return Promise.resolve(window.__nativeConfirm(String(message || '')));
    };

    window.appAlert = function (message, opts) {
        if (window.Alpine && Alpine.store('appDialog')) {
            return Alpine.store('appDialog').showAlert(message, opts || {});
        }
        window.__nativeAlert(String(message || ''));
        return Promise.resolve(true);
    };

    // Prefer custom UI for leftover alert() calls across the app.
    window.__nativeAlert = window.__nativeAlert || window.alert.bind(window);
    window.__nativeConfirm = window.__nativeConfirm || window.confirm.bind(window);
    window.alert = function (message) {
        window.appAlert(String(message ?? ''));
    };

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if (form.dataset.appConfirmSkip === '1') {
            delete form.dataset.appConfirmSkip;
            return;
        }

        let message = form.getAttribute('data-confirm');
        if (!message) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        const when = form.getAttribute('data-confirm-when');
        const alt = form.getAttribute('data-confirm-alt');
        if (when && alt) {
            const el = document.querySelector(when);
            if (el && 'checked' in el && el.checked) {
                message = alt;
            }
        }

        window.appConfirm(message, {
            title: form.getAttribute('data-confirm-title') || 'Please confirm',
            confirmLabel: form.getAttribute('data-confirm-ok') || 'Continue',
            cancelLabel: form.getAttribute('data-confirm-cancel') || 'Cancel',
            danger: form.hasAttribute('data-confirm-danger'),
        }).then(function (ok) {
            if (!ok) {
                return;
            }
            form.dataset.appConfirmSkip = '1';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    }, true);

    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-confirm-click]');
        if (!trigger) {
            return;
        }

        const message = trigger.getAttribute('data-confirm-click');
        if (!message) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        window.appConfirm(message, {
            title: trigger.getAttribute('data-confirm-title') || 'Please confirm',
            confirmLabel: trigger.getAttribute('data-confirm-ok') || 'Continue',
            cancelLabel: trigger.getAttribute('data-confirm-cancel') || 'Cancel',
            danger: trigger.hasAttribute('data-confirm-danger'),
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            const formId = trigger.getAttribute('data-confirm-submit');
            if (formId) {
                const form = document.getElementById(formId);
                if (form) {
                    form.dataset.appConfirmSkip = '1';
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                }
                return;
            }

            const href = trigger.getAttribute('href');
            if (href) {
                window.location.href = href;
            }
        });
    }, true);
</script>
