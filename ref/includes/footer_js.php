<script src="<?= ADMIN_URL; ?>assets/vendor/libs/jquery/jquery.js"></script>
<script src="<?= ADMIN_URL; ?>assets/vendor/libs/popper/popper.js"></script>
<script src="<?= ADMIN_URL; ?>assets/vendor/js/bootstrap.js"></script>
<script src="<?= ADMIN_URL; ?>assets/vendor/libs/node-waves/node-waves.js"></script>
<script src="<?= ADMIN_URL; ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
<script src="<?= ADMIN_URL; ?>assets/vendor/libs/hammer/hammer.js"></script>
<script src="<?= ADMIN_URL; ?>assets/vendor/libs/i18n/i18n.js"></script>
<script src="<?= ADMIN_URL; ?>assets/vendor/libs/typeahead-js/typeahead.js"></script>
<script src="<?= ADMIN_URL; ?>assets/vendor/js/menu.js"></script>
<script src="<?= ADMIN_URL; ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>

<!-- endbuild -->

<!-- Vendors JS -->
<script src="<?= ADMIN_URL; ?>assets/vendor/libs/@form-validation/popular.js"></script>
<script src="<?= ADMIN_URL; ?>assets/vendor/libs/@form-validation/bootstrap5.js"></script>
<script src="<?= ADMIN_URL; ?>assets/vendor/libs/@form-validation/auto-focus.js"></script>

<!-- Main JS -->
<script src="<?= ADMIN_URL; ?>assets/js/main.js"></script>


<!-- Page JS -->
<script src="<?= ADMIN_URL; ?>assets/js/pages-auth.js"></script>
  <script src="<?php ADMIN_URL; ?>ckeditor/ckeditor.js"></script>

<?php if (isset($ai_page_perm) && is_array($ai_page_perm)) { ?>
<script>
    window.aiPagePerm = <?= json_encode($ai_page_perm) ?>;
    (function() {
        if (!window.aiPagePerm || window.aiPagePerm.user_type !== 'user') {
            return;
        }

        const perm = window.aiPagePerm;
        const hideLinksByMode = (mode, allowed) => {
            if (allowed) {
                return;
            }
            document.querySelectorAll(`a[href*="mode=${mode}"]`).forEach(link => {
                link.dataset.aiHidden = '1';
                link.style.display = 'none';
            });
        };

        hideLinksByMode('add', !!perm.can_add);
        hideLinksByMode('edit', !!perm.can_edit);
        hideLinksByMode('delete', !!perm.can_delete);

        if (!perm.can_edit) {
            document.querySelectorAll('a[href*="manage-role-permission.php"]').forEach(link => {
                link.dataset.aiHidden = '1';
                link.style.display = 'none';
            });
        }

        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            const visibleItems = Array.from(menu.querySelectorAll('a.dropdown-item')).filter(item => item.style.display !== 'none');
            if (visibleItems.length === 0) {
                const dropdown = menu.closest('.dropdown');
                if (dropdown) {
                    dropdown.style.display = 'none';
                }
            }
        });
    })();
</script>
<?php } ?>
