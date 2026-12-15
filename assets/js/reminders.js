/* ============================================================
   Floora – reminders: notifications + editor modal
   ============================================================ */
(function () {
    'use strict';

    const doc = document;
    const $ = (sel, root) => (root || doc).querySelector(sel);
    const $$ = (sel, root) => Array.from((root || doc).querySelectorAll(sel));

    /* --------------------------------------------------------
       Browser notification permission UI
       ------------------------------------------------------ */
    const statusEl = $('[data-notify-status]');
    const enableBtn = $('[data-notify-enable]');
    const testBtn = $('[data-notify-test]');

    function paintStatus() {
        if (!window.FlooraNotify) {
            return;
        }
        const permission = window.FlooraNotify.permission();

        if (statusEl) {
            if (!window.FlooraNotify.supported) {
                statusEl.textContent = 'Not supported';
                statusEl.className = 'pill pill-neutral';
            } else if (permission === 'granted') {
                statusEl.textContent = 'Enabled';
                statusEl.className = 'pill pill-success';
            } else if (permission === 'denied') {
                statusEl.textContent = 'Blocked';
                statusEl.className = 'pill pill-danger';
            } else {
                statusEl.textContent = 'Not enabled';
                statusEl.className = 'pill pill-warn';
            }
        }

        if (enableBtn) {
            if (permission === 'granted') {
                enableBtn.innerHTML = '<i data-lucide="check"></i><span class="btn-label">Notifications on</span>';
            } else if (permission === 'denied') {
                enableBtn.innerHTML = '<i data-lucide="bell-off"></i><span class="btn-label">Blocked in browser</span>';
            } else {
                enableBtn.innerHTML = '<i data-lucide="bell"></i><span class="btn-label">Enable notifications</span>';
            }
            if (window.Floora) {
                window.Floora.icons();
            }
        }

        if (testBtn) {
            testBtn.disabled = permission !== 'granted';
        }
    }

    if (enableBtn) {
        enableBtn.addEventListener('click', async () => {
            if (!window.FlooraNotify || !window.FlooraNotify.supported) {
                window.FlooraToast('This browser does not support notifications. Reminders will still appear inside Floora.', 'warn');
                return;
            }

            const current = window.FlooraNotify.permission();
            if (current === 'denied') {
                window.FlooraToast('Notifications are blocked. Allow them in your browser site settings, then reload this page.', 'error');
                return;
            }

            const permission = await window.FlooraNotify.request();
            paintStatus();

            if (permission === 'granted') {
                window.FlooraToast('Browser notifications are on.', 'success');
                window.FlooraNotify.show(
                    'Floora reminders are on 🌸',
                    'We will nudge you about upcoming periods and check-ins while Floora is open.',
                    'floora-welcome'
                );
            } else {
                window.FlooraToast('Notifications were not enabled. You can turn them on any time.', 'info');
            }
        });
    }

    if (testBtn) {
        testBtn.addEventListener('click', () => {
            if (!window.FlooraNotify || window.FlooraNotify.permission() !== 'granted') {
                window.FlooraToast('Enable browser notifications first.', 'warn');
                return;
            }
            const shown = window.FlooraNotify.show(
                'Hello from Floora 🌸',
                'This is how your cycle reminders will look.',
                'floora-test'
            );
            window.FlooraToast(shown ? 'Test notification sent.' : 'Your browser blocked the test notification.', shown ? 'success' : 'warn');
        });
    }

    paintStatus();

    /* --------------------------------------------------------
       Due reminders (shown while the app is open)
       ------------------------------------------------------ */
    const dataEl = document.getElementById('reminderData');
    if (dataEl) {
        let due = [];
        try {
            due = JSON.parse(dataEl.dataset.due || '[]');
        } catch (error) {
            due = [];
        }

        const enabled = dataEl.dataset.enabled === '1';
        if (enabled && window.FlooraNotify && window.FlooraNotify.permission() === 'granted') {
            const todayKey = new Date().toISOString().slice(0, 10);
            due.forEach((item, index) => {
                const key = 'floora_notified_' + item.id + '_' + todayKey;
                try {
                    if (localStorage.getItem(key)) {
                        return;
                    }
                    localStorage.setItem(key, '1');
                } catch (error) {
                    /* private mode – still show */
                }
                window.setTimeout(() => {
                    window.FlooraNotify.show(item.title || 'Floora reminder', item.message || '', 'floora-' + item.id + '-' + todayKey);
                }, 900 + index * 700);
            });
        }
    }

    /* --------------------------------------------------------
       Reminder editor modal
       ------------------------------------------------------ */
    const form = document.getElementById('reminderForm');
    const editorTitle = document.getElementById('reminderModalTitle');
    const typeSelect = document.getElementById('reminderType');
    const dateField = $('[data-reminder-date]');
    const dateInput = document.getElementById('reminderDate');

    function syncType() {
        if (!typeSelect || !dateField) {
            return;
        }
        const isCustom = typeSelect.value === 'custom';
        dateField.hidden = !isCustom;
        if (dateInput) {
            dateInput.required = isCustom;
            if (isCustom && !dateInput.value) {
                const tomorrow = new Date();
                tomorrow.setDate(tomorrow.getDate() + 1);
                dateInput.value = tomorrow.toISOString().slice(0, 10);
            }
        }
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', syncType);
    }

    function openEditor(reminder) {
        if (!form || !window.Floora) {
            return;
        }
        form.reset();
        const idField = document.getElementById('reminderId');
        const titleField = document.getElementById('reminderTitle');
        const daysField = document.getElementById('reminderDays');
        const timeField = document.getElementById('reminderTime');
        const messageField = document.getElementById('reminderMessage');
        const enabledField = document.getElementById('reminderEnabled');

        if (idField) idField.value = reminder.id || '';
        if (titleField) titleField.value = reminder.title || 'Period starting soon';
        if (typeSelect) typeSelect.value = reminder.type || 'period';
        if (dateInput) dateInput.value = reminder.remind_on || '';
        if (daysField) daysField.value = reminder.days_before !== undefined ? reminder.days_before : 2;
        if (timeField) timeField.value = (reminder.time_of_day || '09:00:00').slice(0, 5);
        if (messageField) messageField.value = reminder.message || '';
        if (enabledField) enabledField.checked = String(reminder.is_enabled === undefined ? 1 : reminder.is_enabled) === '1';

        if (editorTitle) {
            editorTitle.textContent = reminder.id ? 'Edit reminder' : 'New reminder';
        }

        syncType();
        window.Floora.openModal('reminderModal');
    }

    $$('[data-new-reminder]').forEach((btn) => {
        btn.addEventListener('click', () => openEditor({}));
    });

    $$('[data-edit-reminder]').forEach((btn) => {
        btn.addEventListener('click', () => {
            let reminder = {};
            try {
                reminder = JSON.parse(btn.dataset.editReminder || '{}');
            } catch (error) {
                reminder = {};
            }
            openEditor(reminder);
        });
    });

    /* Auto-submit reminder toggle switches. */
    $$('form[data-ajax-toggle] input[type="checkbox"]').forEach((checkbox) => {
        checkbox.addEventListener('change', () => {
            if (checkbox.form) {
                checkbox.form.requestSubmit();
            }
        });
    });
})();
