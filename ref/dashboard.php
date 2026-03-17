<?php


include('includes/header.php');
?>



<body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- Menu -->
            <?php
            include('sidebar.php'); ?>
            <!-- / Menu -->

            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar -->

                <?php
                include('navbar.php'); ?>

                <!-- / Navbar -->

                <!-- Content wrapper -->
                <div class="content-wrapper">

                    <div class="container-xxl flex-grow-1 container-p-y">

                        <div class="col-12 mb-4">
                            <div class="card border-0 shadow-sm" style="background-color: #f98b0e; color: #fff;">
                                <div class="card-body text-center py-5">
                                    <h3 class="card-title mb-2 fw-bold text-white">
                                        👋 Welcome,
                                        <strong><?= strtoupper(htmlspecialchars($_SESSION['username'])) ?></strong>!
                                    </h3>
                                    <p class="mb-3 fs-6 text-white-75">
                                        Glad to see you back in the <strong>Admin Panel</strong>.<br>
                                    <p class="mb-0 fs-6 text-white-75">
                                        Manage your website from this <strong>Admin Panel</strong> efficiently and have a productive day!
                                    </p>
                                    </p>
                                </div>
                            </div>
                        </div>

                      

                    </div>
                    <!-- Footer -->
                    <?php include('includes/footer.php'); ?>
                    <!-- Footer -->

                    <div class="content-backdrop fade"></div>
                </div>

                <!-- Content wrapper -->
            </div>
            <!-- / Layout page -->
        </div>

        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>

        <!-- Drag Target Area To SlideIn Menu On Small Screens -->
        <div class="drag-target"></div>

    </div>
    <!-- /Layout wrapper -->

    <?php include('includes/footer_js.php'); ?>

    <!-- Core JS -->
    <!-- build:js assets/vendor/js/core.js -->



</body>

</html>