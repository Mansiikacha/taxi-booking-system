<?php
    include '../root/config.php';

    $currentPage = basename($_SERVER['PHP_SELF'] ?? '');
    $loginPage = 'index.php';

    if ($currentPage !== $loginPage) {
        $isLoggedIn = !empty($_SESSION['aid']) && (!empty($_SESSION['username']) || !empty($_SESSION['email']));
        if (!$isLoggedIn) {
            header('Location: ' . ADMIN_URL . $loginPage);
            exit;
        }
    }
    $ai_page_perm = null;
    $ai_hide_add_links = false;
    $permMenuPath = __DIR__ . '/sidebar-menu.php';
    $permHelperPath = __DIR__ . '/permissions.php';

    if (file_exists($permMenuPath) && file_exists($permHelperPath)) {
        include_once $permMenuPath;
        include_once $permHelperPath;

        if (isset($ai_db)) {
            $ai_page_perm = ai_perm_get_current_page_permissions($ai_db, $sidebarMenu ?? [], $currentPage);

            if (
                is_array($ai_page_perm)
                && ($ai_page_perm['user_type'] ?? '') === 'user'
                && $currentPage !== 'index.php'
                && $currentPage !== 'dashboard.php'
            ) {
                $mode = strtolower($_REQUEST['mode'] ?? '');
                if ($mode === '' && $currentPage === 'manage-role-permission.php') {
                    $mode = 'edit';
                }
                $hasAnyPermission = !empty($ai_page_perm['can_view'])
                    || !empty($ai_page_perm['can_add'])
                    || !empty($ai_page_perm['can_edit'])
                    || !empty($ai_page_perm['can_delete']);

                $allowed = true;
                if ($mode === 'add') {
                    $allowed = !empty($ai_page_perm['can_add']);
                } elseif ($mode === 'edit') {
                    $allowed = !empty($ai_page_perm['can_edit']);
                } elseif ($mode === 'delete') {
                    $allowed = !empty($ai_page_perm['can_delete']);
                } elseif (($ai_page_perm['module_key'] ?? '') !== '' && !$hasAnyPermission) {
                    $allowed = false;
                }

                if (!$allowed) {
                    $ai_core->aiGoPage('dashboard.php');
                }
            }
            $ai_hide_add_links = ($ai_page_perm['user_type'] ?? '') === 'user' && empty($ai_page_perm['can_add']);
        }
    }
    ?>
 <!doctype html>
 <html
     lang="en"
     class="light-style layout-wide customizer-hide"
     dir="ltr"
     data-theme="theme-default"
     data-assets-path="<?= ADMIN_URL ?>assets/"
     data-template="vertical-menu-template">

 <head>
     <meta charset="utf-8" />
     <meta
         name="viewport"
         content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

     <title>Ocean Admin Theme</title>

     <meta name="description" content="" />

     <!-- Favicon -->
     <link rel="icon" type="image/x-icon" href="<?= ADMIN_URL; ?>assets/img/favicon/favicon.png" />

     <!-- Fonts -->
     <link rel="preconnect" href="https://fonts.googleapis.com" />
     <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
     <link
         href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap"
         rel="stylesheet" />

     <!-- Icons -->
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/fonts/fontawesome.css" />
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/fonts/tabler-icons.css" />
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/fonts/flag-icons.css" />

     <!-- Core CSS -->
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/css/demo.css" />

     <!-- Vendors CSS -->
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/libs/node-waves/node-waves.css" />
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/libs/typeahead-js/typeahead.css" />
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/libs/quill/typography.css" />
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/libs/quill/katex.css" />
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/libs/quill/editor.css" />
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />

     <!-- Vendor -->
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/libs/@form-validation/form-validation.css" />

     <!-- Page CSS -->
     <!-- Page -->
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/vendor/css/pages/page-auth.css" />

     <!-- Custome -->
     <link rel="stylesheet" href="<?= ADMIN_URL; ?>assets/custom/custome_css.css" />

     <!-- Helpers -->
     <script src="<?= ADMIN_URL; ?>assets/vendor/js/helpers.js"></script>
     <!--! Template customizer & Theme config files MUST be included after core stylesheets and helpers.js in the <head> section -->
     <!--? Template customizer: To hide customizer set displayCustomizer value false in config.js.  -->
     <script src="<?= ADMIN_URL; ?>assets/vendor/js/template-customizer.js"></script>
     <!--? Config:  Mandatory theme config file contain global vars & default theme options, Set your preferred theme option in this file.  -->
     <script src="<?= ADMIN_URL; ?>assets/js/config.js"></script>
     <style>
.remove-image, .remove-image2 {
    position:absolute;
    top:5px;
    right:8px;
    background:red;
    color:#fff;
    width:22px;
    height:22px;
    text-align:center;
    line-height:20px;
    border-radius:50%;
    cursor:pointer;
    font-weight:bold;
}
     </style>
     <?php if (!empty($ai_hide_add_links)) { ?>
     <style>
         a[href*="mode=add"],
         button[data-mode="add"] {
             display: none !important;
         }
     </style>
     <?php } ?>
 </head>

 <body>
     <!-- Content -->
