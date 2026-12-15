/* ============================================================
   Floora – authentication screens
   ============================================================ */
(function () {
    'use strict';

    const demoBtn = document.querySelector('[data-demo-fill]');
    if (demoBtn) {
        demoBtn.addEventListener('click', () => {
            const email = document.getElementById('loginEmail');
            const password = document.getElementById('loginPassword');
            if (email) {
                email.value = 'demo@floora.app';
            }
            if (password) {
                password.value = 'Floora123!';
            }
            if (email) {
                email.focus({ preventScroll: true });
            }
            if (window.FlooraToast) {
                window.FlooraToast('Demo credentials filled in. Press Sign in to explore.', 'info');
            }
        });
    }
})();
