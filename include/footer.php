  <!-- Add Font Awesome in head -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
.whatsapp-float {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background-color: #25d366;
    color: white;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    text-align: center;
    font-size: 30px;
    box-shadow: 2px 2px 10px rgba(0,0,0,0.2);
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: all 0.3s ease;
}

.whatsapp-float:hover {
    background-color: #128C7E;
    transform: scale(1.1);
}
</style>

<!-- WhatsApp Float Button -->
<?php
// Make sure CONTACT_NUMBER is defined
if (!defined('CONTACT_NUMBER')) {
    define('CONTACT_NUMBER', '9876543210'); // Your number here
}
// Fetch social media links from about_content
$social_query = $conn->query("SELECT facebook_url, twitter_url, instagram_url, linkedin_url FROM about_content LIMIT 1");
$social = $social_query ? $social_query->fetch_assoc() : [];

// Set default values if not found
$facebook_url = $social['facebook_url'] ?? 'https://facebook.com/yourtaxibook';
$twitter_url = $social['twitter_url'] ?? 'https://twitter.com/yourtaxibook';
$instagram_url = $social['instagram_url'] ?? 'https://instagram.com/yourtaxibook';
$linkedin_url = $social['linkedin_url'] ?? 'https://linkedin.com/company/yourtaxibook';
?>

<a href="https://wa.me/91<?php echo preg_replace('/[^0-9]/', '', CONTACT_NUMBER); ?>" 
   class="whatsapp-float" target="_blank" rel="noopener noreferrer">
    <i class="fab fa-whatsapp"></i>
</a>

    <!-- Premium Footer -->
    <footer class="bg-dark text-white pt-5 mt-5">
        <div class="container">
            <div class="row g-4">
                <!-- Company Info -->
                <div class="col-lg-4">
                    <div class="d-flex align-items-center mb-3">
                        <img src="img/Taxi/taxilogo.png"  width="200"alt="Logo">
                    </div>
                    <p class="text-white-50 mb-4">
                        Your trusted partner for safe, reliable, and comfortable taxi services. 
                        Available 24/7 for all your travel needs.
                    </p>
                  
				<div class="d-flex gap-3">
					<a href="<?= $facebook_url ?>" target="_blank" class="social-contact-link" title="Follow us on Facebook">
						<i class="fab fa-facebook-f"></i>
					</a>
					<a href="<?= $twitter_url ?>" target="_blank" class="social-contact-link" title="Follow us on Twitter">
						<i class="fab fa-twitter"></i>
					</a>
					<a href="<?= $instagram_url ?>" target="_blank" class="social-contact-link" title="Follow us on Instagram">
						<i class="fab fa-instagram"></i>
					</a>
					<a href="<?= $linkedin_url ?>" target="_blank" class="social-contact-link" title="Follow us on LinkedIn">
						<i class="fab fa-linkedin-in"></i>
					</a>
				</div>
                </div>
                
                <!-- Quick Links -->
                <div class="col-lg-2 offset-lg-1">
                    <h5 class="text-white mb-3">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="about.php" class="text-white-50 text-decoration-none">About Us</a></li>
                        <li class="mb-2"><a href="book-ride.php" class="text-white-50 text-decoration-none">Book a Ride</a></li>
                        <li class="mb-2"><a href="fleet.php" class="text-white-50 text-decoration-none">Our Fleet</a></li>
                        <li class="mb-2"><a href="contact.php" class="text-white-50 text-decoration-none">Contact</a></li>
                        <li class="mb-2"><a href="privacy.php" class="text-white-50 text-decoration-none">Privacy Policy</a></li>
                    </ul>
                </div>
                
                <!-- Services -->
                <div class="col-lg-2">
                    <h5 class="text-white mb-3">Services</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">City Rides</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Airport Transfer</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Outstation</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Corporate Travel</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Hourly Rental</a></li>
                    </ul>
                </div>
                
                <!-- Contact Info -->
                <div class="col-lg-3">
                    <h5 class="text-white mb-3">Contact Info</h5>
                    <ul class="list-unstyled">
                        <li class="mb-3">
                            <i class="fas fa-map-marker-alt text-primary me-2"></i>
                            <span class="text-white-50">123 Business Park, Mumbai - 400001</span>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-phone text-primary me-2"></i>
                            <a href="tel:<?php echo CONTACT_NUMBER; ?>" class="text-white-50 text-decoration-none">
                                <?php echo CONTACT_NUMBER; ?>
                            </a>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-envelope text-primary me-2"></i>
                            <a href="mailto:<?php echo ADMIN_EMAIL; ?>" class="text-white-50 text-decoration-none">
                                <?php echo ADMIN_EMAIL; ?>
                            </a>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-clock text-primary me-2"></i>
                            <span class="text-white-50">24/7 Available</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <hr class="border-secondary">
            
            <div class="row py-3">
                <div class="col-md-6 text-center text-md-start">
                    <p class="text-white-50 mb-0">
                        © <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.
                    </p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p class="text-white-50 mb-0">
                        Designed with <i class="fas fa-heart text-danger"></i> by Your Team
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Login Modal -->
    <div class="modal fade" id="loginModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header border-0 bg-gradient-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-sign-in-alt me-2"></i>Welcome Back
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form method="POST" action="auth.php">
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-envelope text-primary"></i>
                                </span>
                                <input type="email" name="email" class="form-control border-0 bg-light" 
                                       placeholder="Enter your email" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-lock text-primary"></i>
                                </span>
                                <input type="password" name="password" class="form-control border-0 bg-light" 
                                       placeholder="Enter your password" required>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="remember">
                                <label class="form-check-label" for="remember">Remember me</label>
                            </div>
                            <a href="#" class="text-primary">Forgot password?</a>
                        </div>
                        
                        <button type="submit" name="login" class="btn btn-primary w-100 py-2">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p class="mb-0">Don't have an account? 
                            <a href="#" data-bs-toggle="modal" data-bs-target="#registerModal" 
                               data-bs-dismiss="modal" class="text-primary fw-bold">
                                Register here
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Register Modal -->
    <div class="modal fade" id="registerModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header border-0 bg-gradient-accent text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus me-2"></i>Create Account
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form method="POST" action="auth.php">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-user text-primary"></i>
                                </span>
                                <input type="text" name="name" class="form-control border-0 bg-light" 
                                       placeholder="Enter your full name" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-envelope text-primary"></i>
                                </span>
                                <input type="email" name="email" class="form-control border-0 bg-light" 
                                       placeholder="Enter your email" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-phone text-primary"></i>
                                </span>
                                <input type="tel" name="phone" class="form-control border-0 bg-light" 
                                       placeholder="Enter your phone number" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-lock text-primary"></i>
                                </span>
                                <input type="password" name="password" class="form-control border-0 bg-light" 
                                       placeholder="Create a password" required>
                            </div>
                        </div>
                        
                        <button type="submit" name="register" class="btn btn-primary w-100 py-2">
                            <i class="fas fa-user-plus me-2"></i>Register
                        </button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p class="mb-0">Already have an account? 
                            <a href="#" data-bs-toggle="modal" data-bs-target="#loginModal" 
                               data-bs-dismiss="modal" class="text-primary fw-bold">
                                Login here
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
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
            const toast = document.querySelector('.toast-premium');
            if (toast) {
                toast.style.transition = 'opacity 0.5s ease';
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 500);
            }
        }, 5000);
    </script>
</body>
</html>