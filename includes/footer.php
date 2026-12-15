<?php
declare(strict_types=1);
?>
            </main>
        </div><!-- /.app-main -->

        <div class="sidebar-scrim" data-sidebar-close hidden></div>
    </div><!-- /.app-shell -->

    <div class="page-loader" id="pageLoader" aria-hidden="true"><span></span></div>
    <div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="true"></div>

    <!-- Shared confirmation dialog -->
    <div class="modal" id="confirmModal" hidden>
        <div class="modal-backdrop" data-close-modal></div>
        <div class="modal-card modal-sm" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
            <span class="modal-emoji">🍃</span>
            <h3 id="confirmTitle">Are you sure?</h3>
            <p class="modal-sub" id="confirmText">This action can't be undone.</p>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" data-close-modal>Keep it</button>
                <button type="button" class="btn btn-danger" id="confirmAccept">Yes, delete</button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/lucide@0.468.0/dist/umd/lucide.min.js"></script>
    <script src="assets/js/app.js"></script>
    <?php foreach (($pageScripts ?? []) as $script): ?>
    <script src="<?= e($script) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
