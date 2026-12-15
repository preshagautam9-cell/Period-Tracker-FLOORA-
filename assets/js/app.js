/* ============================================================
   Floora – core interactions
   ============================================================ */
(function () {
    'use strict';

    const doc = document;
    const $ = (sel, root) => (root || doc).querySelector(sel);
    const $$ = (sel, root) => Array.from((root || doc).querySelectorAll(sel));
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const csrf = () =>
        ($('meta[name="csrf-token"]') || {}).content ||
        ($('input[name="_token"]') || {}).value ||
        '';

    function renderIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    /* --------------------------------------------------------
       Toasts
       ------------------------------------------------------ */
    const toastStack = $('#toastStack');
    const toastIcons = {
        success: 'check',
        error: 'x',
        info: 'info',
        warn: 'alert-triangle',
    };

    function toast(message, type) {
        if (!toastStack || !message) {
            return;
        }
        const tone = toastIcons[type] ? type : 'info';
        const el = doc.createElement('div');
        el.className = 'toast toast-' + tone;
        el.innerHTML =
            '<span class="toast-icon"><i data-lucide="' + toastIcons[tone] + '"></i></span>' +
            '<div class="toast-message"></div>' +
            '<span class="toast-progress"></span>';
        el.querySelector('.toast-message').textContent = message;
        toastStack.appendChild(el);
        renderIcons();

        while (toastStack.children.length > 4) {
            toastStack.firstElementChild.remove();
        }

        let timer;
        const dismiss = () => {
            clearTimeout(timer);
            el.classList.add('is-leaving');
            window.setTimeout(() => el.remove(), 320);
        };

        timer = window.setTimeout(dismiss, 4000);
        el.addEventListener('click', dismiss);
    }

    window.FlooraToast = toast;

    /* --------------------------------------------------------
       AJAX helper
       ------------------------------------------------------ */
    async function post(url, formData) {
        const response = await fetch(url, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-Token': csrf(),
            },
        });

        const text = await response.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch (error) {
            throw new Error('The server returned an unexpected response. Please refresh and try again.');
        }

        if (!response.ok || data.ok === false) {
            throw new Error(data.message || 'Something went wrong. Please try again.');
        }

        return data;
    }

    window.Floora = { toast: toast, post: post, csrf: csrf, icons: renderIcons };

    /* --------------------------------------------------------
       Flash message on load
       ------------------------------------------------------ */
    const flash = $('#flash-data');
    if (flash) {
        window.setTimeout(() => toast(flash.dataset.message, flash.dataset.type || 'info'), 250);
    }

    /* --------------------------------------------------------
       Mobile sidebar
       ------------------------------------------------------ */
    const sidebar = $('#sidebar');
    const scrim = $('.sidebar-scrim');

    function setSidebar(open) {
        if (!sidebar) {
            return;
        }
        sidebar.classList.toggle('is-open', open);
        doc.body.classList.toggle('nav-open', open);
        if (scrim) {
            scrim.hidden = !open;
        }
    }

    $$('[data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => setSidebar(true));
    });

    $$('[data-sidebar-close]').forEach((el) => {
        el.addEventListener('click', () => setSidebar(false));
    });

    /* --------------------------------------------------------
       Dropdown menus
       ------------------------------------------------------ */
    function closeDropdowns(except) {
        $$('.dropdown-menu').forEach((menu) => {
            if (menu === except) {
                return;
            }
            menu.hidden = true;
            const trigger = $('[data-dropdown-toggle="' + menu.id + '"]');
            if (trigger) {
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    $$('[data-dropdown-toggle]').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.stopPropagation();
            const menu = doc.getElementById(btn.dataset.dropdownToggle);
            if (!menu) {
                return;
            }
            const willOpen = menu.hidden;
            closeDropdowns(menu);
            menu.hidden = !willOpen;
            btn.setAttribute('aria-expanded', String(willOpen));
        });
    });

    doc.addEventListener('click', (event) => {
        if (!event.target.closest('.dropdown')) {
            closeDropdowns(null);
        }
    });

    /* --------------------------------------------------------
       Modals
       ------------------------------------------------------ */
    function openModal(id) {
        const modal = doc.getElementById(id);
        if (!modal) {
            return;
        }
        const scrimEl = scrim;
        if (scrimEl && !scrimEl.hidden) {
            setSidebar(false);
        }
        modal.hidden = false;
        doc.body.classList.add('modal-open');

        window.setTimeout(() => {
            const target = modal.querySelector(
                'input:not([type="hidden"]):not([disabled]), select, textarea, button'
            );
            if (target) {
                target.focus({ preventScroll: true });
            }
        }, 90);
    }

    function closeModal(modal) {
        if (!modal) {
            return;
        }
        modal.hidden = true;
        if (!doc.querySelector('.modal:not([hidden])')) {
            doc.body.classList.remove('modal-open');
        }
    }

    doc.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-open-modal]');
        if (opener) {
            event.preventDefault();
            openModal(opener.dataset.openModal);
            return;
        }

        const closer = event.target.closest('[data-close-modal]');
        if (closer) {
            event.preventDefault();
            closeModal(closer.closest('.modal'));
        }
    });

    window.Floora.openModal = openModal;
    window.Floora.closeModal = closeModal;

    /* --------------------------------------------------------
       Confirmation dialog (delete buttons)
       ------------------------------------------------------ */
    const confirmModal = $('#confirmModal');
    const confirmForm = $('#confirmForm');
    const confirmText = $('#confirmText');
    const confirmAccept = $('#confirmAccept');
    let pendingForm = null;

    $$('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1') {
                return;
            }
            event.preventDefault();
            pendingForm = form;
            if (confirmText) {
                confirmText.textContent = form.dataset.confirm || "This action can't be undone.";
            }
            openModal('confirmModal');
        });
    });

    if (confirmAccept) {
        confirmAccept.addEventListener('click', () => {
            const form = pendingForm;
            pendingForm = null;
            closeModal(confirmModal);
            if (form) {
                form.dataset.confirmed = '1';
                form.requestSubmit();
            }
        });
    }

    /* --------------------------------------------------------
       Ripple effect
       ------------------------------------------------------ */
    doc.addEventListener('click', (event) => {
        const btn = event.target.closest('.btn');
        if (!btn || btn.disabled || event.target.closest('a')) {
            return;
        }
        const rect = btn.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const ripple = doc.createElement('span');
        ripple.className = 'ripple';
        ripple.style.width = size + 'px';
        ripple.style.height = size + 'px';
        ripple.style.left = event.clientX - rect.left - size / 2 + 'px';
        ripple.style.top = event.clientY - rect.top - size / 2 + 'px';
        btn.appendChild(ripple);
        window.setTimeout(() => ripple.remove(), 700);
    });

    /* --------------------------------------------------------
       Counters, rings, ranges
       ------------------------------------------------------ */
    function animateCount(el) {
        const target = parseFloat(el.dataset.count || '0');
        const decimals = parseInt(el.dataset.decimals || '0', 10);
        if (!Number.isFinite(target)) {
            return;
        }
        if (reduceMotion) {
            el.textContent = target.toFixed(decimals);
            return;
        }

        const duration = 900;
        const start = performance.now();

        function frame(now) {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = (target * eased).toFixed(decimals);
            if (progress < 1) {
                requestAnimationFrame(frame);
            } else {
                el.textContent = target.toFixed(decimals);
            }
        }

        requestAnimationFrame(frame);
    }

    $$('[data-count]').forEach((el, index) => {
        window.setTimeout(() => animateCount(el), 160 + index * 70);
    });

    $$('.ring-progress').forEach((ring) => {
        const offset = ring.dataset.offset;
        if (offset === undefined) {
            return;
        }
        window.setTimeout(() => {
            ring.style.strokeDashoffset = offset;
        }, 180);
    });

    $$('input[type="range"].range').forEach((input) => {
        const field = input.closest('.range-field');
        const output = field ? field.querySelector('.range-value') : null;
        const labels = input.dataset.labels ? input.dataset.labels.split('|') : null;

        const update = () => {
            const min = parseFloat(input.min || '0');
            const max = parseFloat(input.max || '5');
            const value = parseFloat(input.value);
            const pct = max === min ? 0 : ((value - min) / (max - min)) * 100;
            input.style.setProperty('--pct', pct + '%');
            if (output) {
                output.textContent = labels ? labels[value - min] : String(value);
            }
        };

        input.addEventListener('input', update);
        update();
    });

    /* --------------------------------------------------------
       Choice cards (radio / checkbox)
       ------------------------------------------------------ */
    function syncChoice(input) {
        const choice = input.closest('.choice');
        if (!choice) {
            return;
        }
        choice.classList.toggle('is-selected', input.checked);
        if (input.type === 'radio' && input.checked) {
            $$('.choice input[name="' + input.name + '"]', doc).forEach((other) => {
                if (other !== input) {
                    const otherCard = other.closest('.choice');
                    if (otherCard) {
                        otherCard.classList.remove('is-selected');
                    }
                }
            });
        }
    }

    $$('.choice input').forEach((input) => {
        syncChoice(input);
        input.addEventListener('change', () => syncChoice(input));
    });

    /* --------------------------------------------------------
       Password visibility + strength meter
       ------------------------------------------------------ */
    $$('[data-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = doc.getElementById(btn.dataset.passwordToggle);
            if (!input) {
                return;
            }
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = '<i data-lucide="' + (show ? 'eye-off' : 'eye') + '"></i>';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            renderIcons();
            input.focus({ preventScroll: true });
        });
    });

    $$('[data-password-meter]').forEach((input) => {
        const meter = doc.getElementById(input.dataset.passwordMeter);
        if (!meter) {
            return;
        }
        const update = () => {
            const value = input.value || '';
            let score = 0;
            if (value.length >= 8) score++;
            if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
            if (/\d/.test(value)) score++;
            if (/[^A-Za-z0-9]/.test(value)) score++;
            meter.dataset.level = value ? String(score) : '0';
        };
        input.addEventListener('input', update);
        update();
    });

    /* --------------------------------------------------------
       Auto-submit date fields
       ------------------------------------------------------ */
    $$('[data-autosubmit]').forEach((input) => {
        input.addEventListener('change', () => {
            if (input.form) {
                input.form.requestSubmit();
            }
        });
    });

    /* --------------------------------------------------------
       AJAX forms (daily logs + reminder toggles)
       ------------------------------------------------------ */
    doc.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const isLog = form.matches('[data-ajax-log]');
        const isToggle = form.matches('[data-ajax-toggle]');
        if (!isLog && !isToggle) {
            return;
        }

        event.preventDefault();

        const button = form.querySelector('button[type="submit"]');
        const label = button ? button.querySelector('.btn-label') : null;
        const original = label ? label.textContent : '';

        if (button) {
            button.classList.add('is-loading');
        }
        if (label) {
            label.textContent = 'Saving…';
        }

        try {
            const data = await post(form.action, new FormData(form));

            if (isLog) {
                toast(data.message || 'Daily log saved.', 'success');
                form.dispatchEvent(new CustomEvent('log:saved', { bubbles: true, detail: data }));
            } else {
                const enabled = data.enabled === undefined
                    ? !!(form.querySelector('input[name="is_enabled"]') || {}).checked
                    : data.enabled;
                toast(data.message || (enabled ? 'Reminder turned on.' : 'Reminder turned off.'), 'info');
                const card = form.closest('[data-reminder-card]');
                if (card) {
                    card.classList.toggle('is-off', !enabled);
                }
            }
        } catch (error) {
            toast(error.message, 'error');
        } finally {
            if (button) {
                button.classList.remove('is-loading');
            }
            if (label) {
                label.textContent = original;
            }
        }
    });

    /* --------------------------------------------------------
       Page loader + submit feedback for normal forms
       ------------------------------------------------------ */
    const loader = $('#pageLoader');

    function startLoader() {
        if (!loader) {
            return;
        }
        loader.classList.add('is-loading');
        loader.classList.remove('is-done');
    }

    window.addEventListener('load', () => {
        if (!loader) {
            return;
        }
        if (loader.classList.contains('is-loading')) {
            loader.classList.add('is-done');
            window.setTimeout(() => {
                loader.classList.remove('is-loading', 'is-done');
            }, 420);
        }
    });

    doc.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if (form.matches('[data-ajax-log], [data-ajax-toggle], [data-confirm]')) {
            return;
        }
        startLoader();
        const button = form.querySelector('button[type="submit"]');
        if (button && button.classList.contains('btn') && !button.querySelector('.spinner')) {
            const spinner = doc.createElement('span');
            spinner.className = 'spinner';
            button.prepend(spinner);
            button.classList.add('is-loading');
        }
    });

    doc.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link) {
            return;
        }
        const href = link.getAttribute('href');
        if (
            !href ||
            href.charAt(0) === '#' ||
            href.indexOf('mailto:') === 0 ||
            href.indexOf('javascript:') === 0 ||
            link.target === '_blank' ||
            link.hasAttribute('download') ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }
        startLoader();
    });

    /* --------------------------------------------------------
       Escape key: close menus, modals, sidebar
       ------------------------------------------------------ */
    doc.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }
        const openModals = $$('.modal:not([hidden])');
        if (openModals.length) {
            closeModal(openModals[openModals.length - 1]);
            return;
        }
        closeDropdowns(null);
        setSidebar(false);
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 1024) {
            setSidebar(false);
        }
    });

    /* --------------------------------------------------------
       Browser notifications helpers
       ------------------------------------------------------ */
    window.FlooraNotify = {
        supported: 'Notification' in window,
        permission() {
            return this.supported ? Notification.permission : 'unsupported';
        },
        async request() {
            if (!this.supported) {
                return 'unsupported';
            }
            try {
                return await Notification.requestPermission();
            } catch (error) {
                return Notification.permission;
            }
        },
        show(title, body, tag) {
            if (!this.supported || Notification.permission !== 'granted') {
                return false;
            }
            try {
                new Notification(title, {
                    body: body,
                    tag: tag || 'floora',
                    icon: 'assets/favicon.svg',
                });
                return true;
            } catch (error) {
                return false;
            }
        },
    };

    renderIcons();
})();
