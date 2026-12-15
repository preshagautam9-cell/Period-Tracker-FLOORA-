/* ============================================================
   Floora – daily logging page
   ============================================================ */
(function () {
    'use strict';

    const form = document.getElementById('symptomForm');
    if (!form) {
        return;
    }

    const notes = form.querySelector('[name="notes"]');
    const counter = document.getElementById('notesCount');
    const hint = document.getElementById('saveHint');
    const max = 2000;

    if (notes && counter) {
        const update = () => {
            counter.textContent = notes.value.length + '/' + max;
        };
        notes.addEventListener('input', update);
        update();
        notes.maxLength = max;
    }

    form.addEventListener('input', () => {
        if (hint) {
            hint.dataset.state = 'dirty';
            hint.innerHTML = '<i data-lucide="pencil"></i> Unsaved changes';
            if (window.Floora) {
                window.Floora.icons();
            }
        }
    }, { once: false });

    form.addEventListener('log:saved', () => {
        if (hint) {
            hint.dataset.state = 'saved';
            hint.innerHTML = '<i data-lucide="check"></i> Saved just now';
            if (window.Floora) {
                window.Floora.icons();
            }
        }
    });
})();
