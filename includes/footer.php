    </main><!-- /.page-content -->
</div><!-- /.main-wrapper -->

<!-- ═══════════════════════════════════════════════════════════ -->
<!--  TOAST NOTIFICATION CONTAINER                               -->
<!-- ═══════════════════════════════════════════════════════════ -->
<div id="toastContainer" aria-live="polite"></div>

<!-- ═══════════════════════════════════════════════════════════ -->
<!--  GLOBAL MODAL BACKDROP                                       -->
<!-- ═══════════════════════════════════════════════════════════ -->
<div id="modalBackdrop" class="modal-backdrop hidden"></div>

<!-- ═══════════════════════════════════════════════════════════ -->
<!--  CONFIRM DIALOG                                              -->
<!-- ═══════════════════════════════════════════════════════════ -->
<div id="confirmModal" class="modal hidden" role="dialog" aria-modal="true">
    <div class="modal-box modal-sm">
        <div class="modal-header">
            <h3 id="confirmTitle">Confirm Action</h3>
        </div>
        <div class="modal-body">
            <p id="confirmMessage">Are you sure you want to proceed?</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" id="confirmCancel">Cancel</button>
            <button class="btn btn-danger" id="confirmOk">Confirm</button>
        </div>
    </div>
</div>

<!-- Scripts -->
<script>
    // Pass PHP vars to JS
    const APP_URL = '<?= APP_URL ?>';
    const CSRF_TOKEN = '<?= csrf_token() ?>';
    const CURRENT_ROLE = '<?= $userRole ?>';
    const CURRENT_USER_ID = <?= current_user_id() ?>;
</script>
<script src="<?= APP_URL ?>/assets/js/app.js" defer></script>
</body>
</html>
