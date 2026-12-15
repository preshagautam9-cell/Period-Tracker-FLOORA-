/* ============================================================
   Floora – calendar day modal
   ============================================================ */
(function () {
    'use strict';

    const modal = document.getElementById('dayModal');
    const form = document.getElementById('dayForm');
    if (!modal || !form) {
        return;
    }

    const doc = document;
    const $ = (sel, root) => (root || doc).querySelector(sel);
    const $$ = (sel, root) => Array.from((root || doc).querySelectorAll(sel));

    const title = document.getElementById('dayTitle');
    const relative = document.getElementById('dayRelative');
    const phaseBadge = document.getElementById('dayPhaseBadge');
    const summary = document.getElementById('daySummary');
    const loading = document.getElementById('dayLoading');
    const future = document.getElementById('dayFuture');
    const saveBtn = document.getElementById('daySaveBtn');
    const dateField = document.getElementById('dayDate');
    const notes = form.querySelector('[name="notes"]');

    let currentDate = null;
    let requestId = 0;

    function setChoices(name, values) {
        const list = Array.isArray(values) ? values : [];
        const wanted = new Set(list.map(String));
        $$('[name="' + name + '"]', form).forEach((input) => {
            const checked = input.type === 'radio'
                ? String(input.value) === String(values)
                : wanted.has(String(input.value));
            input.checked = checked;
            const card = input.closest('.choice');
            if (card) {
                card.classList.toggle('is-selected', checked);
            }
        });
    }

    function addChip(text, className) {
        const chip = doc.createElement('span');
        chip.className = 'chip ' + (className || '');
        chip.textContent = text;
        summary.appendChild(chip);
    }

    function setRange(name, value) {
        const input = form.querySelector('[name="' + name + '"]');
        if (!input) {
            return;
        }
        input.value = value;
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function fill(data) {
        title.textContent = data.date_long || data.date;
        relative.textContent = data.relative || '';

        if (phaseBadge) {
            phaseBadge.textContent = data.phase.label;
            phaseBadge.style.background = data.phase.soft;
            phaseBadge.style.color = data.phase.color;
        }

        summary.innerHTML = '';
        if (data.period.is_actual) {
            addChip('Period day · ' + data.period.flow, 'chip-pink');
        } else if (data.period.is_predicted) {
            addChip('Predicted period', 'chip-pink');
        }
        if (data.period.is_ovulation) {
            addChip('Estimated ovulation', 'chip-lav');
        } else if (data.period.is_fertile) {
            addChip('Fertile window', 'chip-lav');
        }
        if (data.cycle_day > 0) {
            addChip('Cycle day ' + data.cycle_day, 'chip-teal');
        }
        if (data.log) {
            addChip('Day logged', 'chip-teal');
        }

        dateField.value = data.date;
        notes.value = data.log ? data.log.notes || '' : '';

        setChoices('mood_id', data.log && data.log.mood_id ? data.log.mood_id : 0);
        setChoices('symptoms[]', data.log ? data.log.symptom_ids : []);
        setRange('energy', data.log && data.log.energy_level ? data.log.energy_level : 3);
        setRange('pain', data.log && data.log.pain_level !== null ? data.log.pain_level : 0);

        const canEdit = !!data.can_edit;
        $$('input, textarea, select', form).forEach((field) => {
            if (field.name === '_token') {
                return;
            }
            field.disabled = !canEdit;
        });

        saveBtn.hidden = !canEdit;
        future.hidden = canEdit;
        loading.hidden = true;
        form.hidden = !canEdit;

        if (canEdit) {
            window.setTimeout(() => {
                const first = form.querySelector('input:not([disabled]):not([type="hidden"])');
                if (first) {
                    first.focus({ preventScroll: true });
                }
            }, 60);
        }
    }

    async function openDay(date) {
        currentDate = date;
        requestId += 1;
        const id = requestId;

        form.reset();
        form.hidden = true;
        loading.hidden = false;
        future.hidden = true;
        saveBtn.hidden = true;
        summary.innerHTML = '';
        title.textContent = 'Loading…';
        relative.textContent = '';
        if (phaseBadge) {
            phaseBadge.textContent = '…';
            phaseBadge.style.background = '';
            phaseBadge.style.color = '';
        }

        window.Floora.openModal('dayModal');

        try {
            const response = await fetch(
                'actions/get_day.php?date=' + encodeURIComponent(date),
                {
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                }
            );
            const data = await response.json();
            if (id !== requestId) {
                return;
            }
            if (!response.ok || !data.ok) {
                throw new Error(data.message || 'Could not load this day.');
            }
            fill(data);
        } catch (error) {
            if (id === requestId) {
                window.FlooraToast(error.message, 'error');
                window.Floora.closeModal(modal);
            }
        }
    }

    doc.addEventListener('click', (event) => {
        const cell = event.target.closest('.cal-cell[data-date]');
        if (!cell || cell.classList.contains('is-outside')) {
            return;
        }
        openDay(cell.dataset.date);
    });

    function updateCell(date, data) {
        const cell = doc.querySelector('.cal-cell[data-date="' + date + '"]');
        if (!cell) {
            return;
        }

        let flags = cell.querySelector('.cal-flags');
        if (!flags) {
            flags = doc.createElement('span');
            flags.className = 'cal-flags';
            cell.appendChild(flags);
        }

        let dot = flags.querySelector('.cal-dot.logged');
        if (!dot) {
            dot = doc.createElement('span');
            dot.className = 'cal-dot logged';
            flags.prepend(dot);
        }

        let mood = flags.querySelector('.cal-mood');
        const icon = data.mood_icon || '';
        if (icon) {
            if (!mood) {
                mood = doc.createElement('span');
                mood.className = 'cal-mood';
                flags.appendChild(mood);
            }
            mood.textContent = icon;
        } else if (mood) {
            mood.remove();
        }
    }

    form.addEventListener('log:saved', (event) => {
        const data = event.detail || {};
        if (currentDate) {
            updateCell(currentDate, data);
        }
        window.setTimeout(() => window.Floora.closeModal(modal), 320);
    });
})();
