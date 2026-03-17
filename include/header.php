<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include config and security
require_once 'config/db.php';
require_once 'includes/security.php';

// Toast message handling
$toastMessage = $_SESSION['toast_message'] ?? '';
$toastType = $_SESSION['toast_type'] ?? 'success';
unset($_SESSION['toast_message'], $_SESSION['toast_type']);

// Get unread notification count for logged in users
$notificationCount = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    if ($stmt) {
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $notificationCount = $result->fetch_assoc()['count'] ?? 0;
    }
}

// Get current page name for active menu
$current_page = basename($_SERVER['PHP_SELF']);

// Generate CSRF token for forms
$csrf_token = Security::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo defined('SITE_NAME') ? SITE_NAME : 'TaxiBook'; ?> - Premium Taxi Service</title>
<link rel="icon" href="img/Taxi/favicon.ico" type="image/x-icon">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">

    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #1e293b;
            --accent-color: #f59e0b;
            --text-dark: #0f172a;
            --text-light: #64748b;
            --bg-light: #f8fafc;
            --gradient-primary: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            --gradient-accent: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.07);
            --shadow-lg: 0 10px 15px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px rgba(0, 0, 0, 0.15);
        }

        * {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--bg-light);
            color: var(--text-dark);
            overflow-x: hidden;
        }

        /* Premium Navbar */
        .navbar-premium {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .navbar-premium.scrolled {
            padding: 0.3rem 0;
            box-shadow: var(--shadow-md);
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .navbar-brand img {
            height: 60px;
            width: auto;
            transition: all 0.3s ease;
        }

        .navbar-brand span {
            font-size: 1.5rem;
            font-weight: 700;
            background: var(--gradient-primary);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            color: transparent;
        }

        .nav-link {
            color: #4b5563 !important;
            font-weight: 500;
            padding: 0.5rem 1rem !important;
            margin: 0 0.2rem;
            border-radius: 30px;
            transition: all 0.2s ease;
            font-size: 0.95rem;
        }

        .nav-link:hover {
            color: var(--primary-color) !important;
            background: rgba(37, 99, 235, 0.05);
            transform: translateY(-2px);
        }

        .nav-link.active {
            color: var(--primary-color) !important;
            background: rgba(37, 99, 235, 0.1);
            font-weight: 600;
        }

        .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 30px;
            height: 3px;
            background: var(--gradient-primary);
            border-radius: 3px;
        }

        /* User Avatar Small */
        .user-avatar-sm {
            width: 30px;
            height: 30px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Notification Badge */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--gradient-accent);
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 20px;
            font-weight: 600;
        }

        /* Toast Notifications */
        .toast-premium {
            position: fixed;
            top: 100px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow-xl);
            border-left: 4px solid;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .toast-premium.success {
            border-left-color: #10b981;
        }

        .toast-premium.error {
            border-left-color: #ef4444;
        }

        .toast-premium.info {
            border-left-color: #3b82f6;
        }

        /* Modal Styles */
        .modal-content {
            border-radius: 20px;
            border: none;
            box-shadow: var(--shadow-xl);
        }

        .modal-header {
            background: var(--gradient-primary);
            color: white;
            border-radius: 20px 20px 0 0;
            padding: 20px 30px;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .modal-body {
            padding: 30px;
        }

        .form-control {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .input-group-text {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px 0 0 12px;
            border-right: none;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar-brand span {
                font-size: 1.2rem;
            }

            .navbar-brand img {
                height: 45px;
            }

            .toast-premium {
                min-width: 250px;
                right: 10px;
            }
        }
    </style>
</head>

<body>
    <!-- Toast Notification -->
    <?php if ($toastMessage): ?>
        <div class="toast-premium <?php echo $toastType; ?>" id="toastNotification">
            <div class="d-flex align-items-center p-3">
                <i class="fas <?php echo $toastType == 'success' ? 'fa-check-circle text-success' : ($toastType == 'error' ? 'fa-exclamation-circle text-danger' : 'fa-info-circle text-info'); ?> me-3 fa-2x"></i>
                <div class="flex-grow-1">
                    <strong><?php echo ucfirst($toastType); ?>!</strong>
                    <p class="mb-0 small"><?php echo htmlspecialchars($toastMessage); ?></p>
                </div>
                <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Premium Navbar -->
    <nav class="navbar navbar-expand-lg navbar-premium fixed-top">
        <div class="container">
            <!-- Logo -->
             <div class="d-flex align-items-center mb-3">
                        <img src="img/Taxi/taxilogo.png"  width="150"alt="Logo">
                    </div>

            <!-- Mobile Toggle -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Main Navigation -->
            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page == 'index.php' ? 'active' : '' ?>" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page == 'about.php' ? 'active' : '' ?>" href="about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page == 'fleet.php' ? 'active' : '' ?>" href="fleet.php">Fleet</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page == 'book-ride.php' ? 'active' : '' ?>" href="book-ride.php">Book Ride</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page == 'contact.php' ? 'active' : '' ?>" href="contact.php">Contact</a>
                    </li>
                </ul>

                <!-- Right Side - User Menu -->
                <div class="d-flex align-items-center gap-2">
                    <!-- Support Number -->
                    <div class="d-none d-lg-flex align-items-center me-2">
                        <div class="bg-light rounded-pill px-3 py-2">
                            <i class="fas fa-phone-alt text-primary me-1"></i>
                            <span class="fw-semibold"><?= defined('CONTACT_NUMBER') ? CONTACT_NUMBER : '+91 98765 43210' ?></span>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- Notifications -->
                        <div class="position-relative me-2">
                            <a href="notifications.php" class="btn btn-light btn-sm rounded-circle p-2">
                                <i class="fas fa-bell"></i>
                                <?php if ($notificationCount > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        <?= $notificationCount ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </div>

                        <!-- User Dropdown -->
                        <div class="dropdown">
                            <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                                <div class="user-avatar-sm">
                                    <?= strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)) ?>
                                </div>
                                <span class="d-none d-md-inline"><?= explode(' ', $_SESSION['user_name'])[0] ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="my-bookings.php"><i class="fas fa-calendar-check me-2"></i>My Bookings</a></li>
                                <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <!-- Login/Register Buttons -->
                        <button class="btn btn-outline-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#loginModal">
                            <i class="fas fa-sign-in-alt me-1"></i>Login
                        </button>
                        <button class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#registerModal">
                            Register
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Add spacing for fixed navbar -->
    <div style="height: 90px;"></div>

    <!-- Login Modal -->
    <div class="modal fade" id="loginModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-sign-in-alt me-2"></i>Welcome Back</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="auth.php" id="loginForm">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope text-primary"></i></span>
                                <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock text-primary"></i></span>
                                <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label class="form-check-label" for="remember">Remember me</label>
                            </div>
                            <a href="#" class="text-primary text-decoration-none" id="forgotPassword">Forgot password?</a>
                        </div>

                        <button type="submit" name="login" class="btn btn-primary w-100 py-2 mb-3">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </button>

                        <div class="text-center">
                            <p class="mb-0">Don't have an account? 
                                <a href="#" class="text-primary fw-bold text-decoration-none" data-bs-toggle="modal" data-bs-target="#registerModal" data-bs-dismiss="modal">Register here</a>
                            </p>
                        </div>
                    </form>
                    <div id="loginError" class="alert alert-danger mt-3 d-none"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Register Modal with Security -->
    <div class="modal fade" id="registerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Create Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="auth.php" id="registerForm">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Full Name</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user text-primary"></i></span>
                                <input type="text" name="name" class="form-control" placeholder="Enter your full name" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope text-primary"></i></span>
                                <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-phone text-primary"></i></span>
                                <input type="tel" name="phone" class="form-control" placeholder="10-digit mobile number" pattern="[6-9][0-9]{9}" title="Please enter a valid 10-digit Indian phone number" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock text-primary"></i></span>
                                <input type="password" name="password" class="form-control" placeholder="Create a password" required minlength="6" id="regPassword">
                            </div>
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Confirm Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock text-primary"></i></span>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Confirm your password" required id="regConfirmPassword">
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="#" class="text-primary">Terms of Service</a> and <a href="#" class="text-primary">Privacy Policy</a>
                                </label>
                            </div>
                        </div>

                        <button type="submit" name="register" class="btn btn-primary w-100 py-2 mb-3">
                            <i class="fas fa-user-plus me-2"></i>Register
                        </button>

                        <div class="text-center">
                            <p class="mb-0">Already have an account? 
                                <a href="#" class="text-primary fw-bold text-decoration-none" data-bs-toggle="modal" data-bs-target="#loginModal" data-bs-dismiss="modal">Login here</a>
                            </p>
                        </div>
                    </form>
                    <div id="registerError" class="alert alert-danger mt-3 d-none"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Forgot Password Modal -->
    <div class="modal fade" id="forgotModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-key me-2"></i>Reset Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-4">Enter your email address and we'll send you a link to reset your password.</p>
                    <form id="forgotForm" method="POST" action="auth.php">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope text-primary"></i></span>
                                <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
                            </div>
                        </div>
                        <button type="submit" name="forgot_password" class="btn btn-primary w-100 py-2">
                            <i class="fas fa-paper-plane me-2"></i>Send Reset Link
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="css/js/jquery-3.6.0.min.js"></script>
    <script src="css/js/bootstrap.bundle.min.js"></script>
    <script src="css/js/aos.js"></script>
    <!-- JavaScript - Minimal Working Version -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Simple dropdown test
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page loaded');
});
</script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true
        });

        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar-premium');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Auto-hide toast
        setTimeout(function() {
            const toast = document.getElementById('toastNotification');
            if (toast) {
                toast.style.transition = 'opacity 0.5s ease';
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 500);
            }
        }, 5000);

        // Forgot password link
        $('#forgotPassword').click(function(e) {
            e.preventDefault();
            $('#loginModal').modal('hide');
            $('#forgotModal').modal('show');
        });

        // AJAX Login
        $('#loginForm').submit(function(e) {
            e.preventDefault();
            
            $.ajax({
                url: 'auth.php',
                type: 'POST',
                data: $(this).serialize() + '&ajax_login=1',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#loginModal').modal('hide');
                        showToast(response.message, 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        $('#loginError').removeClass('d-none').html(response.message);
                    }
                },
                error: function() {
                    $('#loginError').removeClass('d-none').html('An error occurred. Please try again.');
                }
            });
        });

        // AJAX Register with validation
        $('#registerForm').submit(function(e) {
            e.preventDefault();
            
            // Validate passwords match
            var password = $('#regPassword').val();
            var confirm = $('#regConfirmPassword').val();
            
            if (password !== confirm) {
                $('#registerError').removeClass('d-none').html('Passwords do not match!');
                return;
            }
            
            if (password.length < 6) {
                $('#registerError').removeClass('d-none').html('Password must be at least 6 characters!');
                return;
            }
            
            // Validate phone
            var phone = $('input[name="phone"]').val();
            var phonePattern = /^[6-9][0-9]{9}$/;
            if (!phonePattern.test(phone)) {
                $('#registerError').removeClass('d-none').html('Please enter a valid 10-digit Indian phone number!');
                return;
            }
            
            $.ajax({
                url: 'auth.php',
                type: 'POST',
                data: $(this).serialize() + '&ajax_register=1',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#registerModal').modal('hide');
                        showToast(response.message, 'success');
                        setTimeout(function() {
                            $('#loginModal').modal('show');
                        }, 1500);
                    } else {
                        $('#registerError').removeClass('d-none').html(response.message);
                    }
                },
                error: function() {
                    $('#registerError').removeClass('d-none').html('An error occurred. Please try again.');
                }
            });
        });

        function showToast(message, type) {
            // You can implement a custom toast here
            alert(message); // Simple fallback
        }

        // Check for hash in URL to open login modal
        $(document).ready(function() {
            if (window.location.hash === '#login') {
                $('#loginModal').modal('show');
            }
        });
    </script>
    