<?php
ob_start();
session_start();
require_once 'config/db.php';
include 'include/header.php';

// Handle contact form submission
$contact_success = false;
$contact_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
	$name = trim($_POST['name']);
	$email = trim($_POST['email']);
	$phone = trim($_POST['phone']);
	$subject = trim($_POST['subject']);
	$message = trim($_POST['message']);

	// Validation
	$errors = [];
	if (empty($name)) $errors[] = "Name is required";
	if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
	if (empty($phone)) $errors[] = "Phone number is required";
	if (empty($subject)) $errors[] = "Subject is required";
	if (empty($message)) $errors[] = "Message is required";

	if (empty($errors)) {
		// Save to database (create a contacts table if needed)
		$stmt = $conn->prepare("
            INSERT INTO contact_messages (name, email, phone, subject, message, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
		$stmt->bind_param("sssss", $name, $email, $phone, $subject, $message);

		if ($stmt->execute()) {
			$contact_success = true;
			// Send email notification (optional)
			// mail(ADMIN_EMAIL, "New Contact: $subject", $message, "From: $email");
		} else {
			$contact_error = "Failed to send message. Please try again.";
		}
	} else {
		$contact_error = implode("<br>", $errors);
	}
}

// At the top of contact.php, after including header
// Fetch social media links from about_content
$social_query = $conn->query("SELECT facebook_url, twitter_url, instagram_url, linkedin_url FROM about_content LIMIT 1");
$social = $social_query ? $social_query->fetch_assoc() : [];

// Set default values if not found
$facebook_url = $social['facebook_url'] ?? 'https://facebook.com/yourtaxibook';
$twitter_url = $social['twitter_url'] ?? 'https://twitter.com/yourtaxibook';
$instagram_url = $social['instagram_url'] ?? 'https://instagram.com/yourtaxibook';
$linkedin_url = $social['linkedin_url'] ?? 'https://linkedin.com/company/yourtaxibook';
?>


<style>
	/* Contact Page Specific Styles */
	.contact-hero {
		background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
		position: relative;
		overflow: hidden;
		padding: 80px 0;
	}

	.contact-hero::before {
		content: '';
		position: absolute;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,170.7C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"/></svg>');
		background-position: bottom;
		background-repeat: no-repeat;
		opacity: 0.2;
	}

	.contact-info-card {
		background: white;
		border-radius: 20px;
		padding: 30px;
		box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
		transition: all 0.3s ease;
		height: 100%;
		border: 1px solid rgba(0, 0, 0, 0.05);
	}

	.contact-info-card:hover {
		transform: translateY(-10px);
		box-shadow: 0 20px 40px rgba(37, 99, 235, 0.1);
	}

	.contact-icon {
		width: 70px;
		height: 70px;
		background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
		border-radius: 50%;
		display: flex;
		align-items: center;
		justify-content: center;
		margin-bottom: 20px;
		color: white;
		font-size: 28px;
	}

	.contact-form-wrapper {
		background: white;
		border-radius: 24px;
		padding: 40px;
		box-shadow: 0 20px 40px rgba(0, 0, 0, 0.05);
	}

	.form-control,
	.form-select {
		border: 1px solid #e2e8f0;
		border-radius: 12px;
		padding: 12px 16px;
		font-size: 1rem;
		transition: all 0.3s ease;
	}

	.form-control:focus,
	.form-select:focus {
		border-color: #2563eb;
		box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
	}

	.form-label {
		font-weight: 600;
		color: #1e293b;
		margin-bottom: 8px;
	}

	.btn-contact {
		background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
		color: white;
		border: none;
		padding: 14px 40px;
		border-radius: 50px;
		font-weight: 600;
		font-size: 1.1rem;
		transition: all 0.3s ease;
	}

	.btn-contact:hover {
		transform: translateY(-3px);
		box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
		color: white;
	}

	.map-container {
		border-radius: 20px;
		overflow: hidden;
		box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
	}

	.social-contact-link {
		display: inline-flex;
		width: 45px;
		height: 45px;
		background: #f1f5f9;
		border-radius: 50%;
		align-items: center;
		justify-content: center;
		color: #2563eb;
		margin-right: 10px;
		transition: all 0.3s ease;
		font-size: 20px;
	}

	.social-contact-link:hover {
		background: #2563eb;
		color: white;
		transform: translateY(-3px);
	}

	.alert-custom {
		border-radius: 12px;
		padding: 16px 20px;
		border: none;
		box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
	}

	/* Responsive */
	@media (max-width: 768px) {
		.contact-form-wrapper {
			padding: 25px;
		}

		.contact-info-card {
			padding: 20px;
		}
	}
</style>

<!-- Hero Section -->
<section class="contact-hero">
	<div class="container position-relative" style="z-index: 2;">
		<div class="row justify-content-center text-center">
			<div class="col-lg-8" data-aos="fade-up">
				<h1 class="display-3 fw-bold text-white mb-4">Get In Touch</h1>
				<p class="lead text-white-50 mb-0">
					We're here to help 24/7. Reach out to us anytime!
				</p>
			</div>
		</div>
	</div>
</section>

<!-- Contact Info Cards -->
<section class="py-5">
	<div class="container">
		<div class="row g-4">
			<div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
				<div class="contact-info-card text-center">
					<div class="contact-icon mx-auto">
						<i class="fas fa-phone-alt"></i>
					</div>
					<h4 class="fw-bold mb-3">Phone Support</h4>
					<p class="text-muted mb-2">24/7 Customer Support</p>
					<h5 class="text-primary fw-bold mb-0">
						<a href="tel:<?= CONTACT_NUMBER ?>" class="text-decoration-none"><?= CONTACT_NUMBER ?></a>
					</h5>
					<p class="small text-muted mt-2">Toll-free</p>
				</div>
			</div>

			<div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
				<div class="contact-info-card text-center">
					<div class="contact-icon mx-auto">
						<i class="fas fa-envelope"></i>
					</div>
					<h4 class="fw-bold mb-3">Email Support</h4>
					<p class="text-muted mb-2">Get replies within 24hrs</p>
					<h5 class="text-primary fw-bold mb-0">
						<a href="mailto:<?= ADMIN_EMAIL ?>" class="text-decoration-none"><?= ADMIN_EMAIL ?></a>
					</h5>
					<p class="small text-muted mt-2">Support</p>
				</div>
			</div>

			<div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
				<div class="contact-info-card text-center">
					<div class="contact-icon mx-auto">
						<i class="fas fa-map-marker-alt"></i>
					</div>
					<h4 class="fw-bold mb-3">Visit Us</h4>
					<p class="text-muted mb-2">Main Office</p>
					<h5 class="text-primary fw-bold mb-0">
						123 Business Park,<br>Mumbai - 400001
					</h5>
					<p class="small text-muted mt-2">Maharashtra, India</p>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- Map Section -->
<section class="py-5 bg-light">
	<div class="container">
		<div class="row align-items-center">
			<div class="col-lg-6 mb-4 mb-lg-0" data-aos="fade-right">
				<h6 class="text-primary text-uppercase fw-bold mb-3">Our Location</h6>
				<h2 class="display-5 fw-bold mb-4">Find Us Here</h2>
				<p class="text-muted mb-4">Visit our office for in-person support or just to say hello. We're conveniently located in the heart of the city.</p>

				<div class="d-flex align-items-center mb-3">
					<i class="fas fa-check-circle text-primary me-3 fa-2x"></i>
					<div>
						<h5 class="fw-bold mb-1">Easy Access</h5>
						<p class="text-muted mb-0">Near main metro station</p>
					</div>
				</div>

				<div class="d-flex align-items-center mb-3">
					<i class="fas fa-check-circle text-primary me-3 fa-2x"></i>
					<div>
						<h5 class="fw-bold mb-1">Parking Available</h5>
						<p class="text-muted mb-0">Free parking for visitors</p>
					</div>
				</div>

				<div class="d-flex align-items-center mb-4">
					<i class="fas fa-check-circle text-primary me-3 fa-2x"></i>
					<div>
						<h5 class="fw-bold mb-1">Wheelchair Accessible</h5>
						<p class="text-muted mb-0">Full accessibility</p>
					</div>
				</div>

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

			<div class="col-lg-6" data-aos="fade-left">
				<div class="map-container">
					<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3691.3693529212487!2d70.76609207529255!3d22.30186687968535!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3959c9811e2da4e7%3A0xf51a27690e7d269a!2sNear%20Raiya%20Circle%2C%20Girirajnagar%2C%20Rajkot%2C%20Gujarat%20360007!5e0!3m2!1sen!2sin!4v1772192892360!5m2!1sen!2sin"
						width="100%"
						height="400"
						style="border:0;"
						allowfullscreen=""
						loading="lazy">
					</iframe>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- Contact Form Section -->
<section class="py-5">
	<div class="container">
		<div class="row justify-content-center">
			<div class="col-lg-8">
				<div class="text-center mb-5" data-aos="fade-up">
					<h6 class="text-primary text-uppercase fw-bold mb-3">Send Message</h6>
					<h2 class="display-5 fw-bold mb-3">Get In Touch</h2>
					<p class="text-muted">Have questions? We'd love to hear from you. Send us a message and we'll respond as soon as possible.</p>
				</div>

				<?php if ($contact_success): ?>
					<div class="alert alert-success alert-custom alert-dismissible fade show" role="alert" data-aos="fade-up">
						<i class="fas fa-check-circle me-2"></i>
						<strong>Thank you!</strong> Your message has been sent successfully. We'll get back to you soon.
						<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
					</div>
				<?php endif; ?>

				<?php if ($contact_error): ?>
					<div class="alert alert-danger alert-custom alert-dismissible fade show" role="alert" data-aos="fade-up">
						<i class="fas fa-exclamation-circle me-2"></i>
						<strong>Error!</strong> <?= $contact_error ?>
						<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
					</div>
				<?php endif; ?>

				<div class="contact-form-wrapper" data-aos="fade-up" data-aos-delay="100">
					<form method="POST" action="">
						<div class="row g-4">
							<div class="col-md-6">
								<label class="form-label">Your Name *</label>
								<input type="text" name="name" class="form-control" placeholder="Enter your full name" required>
							</div>

							<div class="col-md-6">
								<label class="form-label">Email Address *</label>
								<input type="email" name="email" class="form-control" placeholder="Enter your email" required>
							</div>

							<div class="col-md-6">
								<label class="form-label">Phone Number *</label>
								<input type="tel" name="phone" class="form-control" placeholder="Enter your phone number" required>
							</div>

							<div class="col-md-6">
								<label class="form-label">Subject *</label>
								<input type="text" name="subject" class="form-control" placeholder="What is this about?" required>
							</div>

							<div class="col-12">
								<label class="form-label">Message *</label>
								<textarea name="message" rows="6" class="form-control" placeholder="Write your message here..." required></textarea>
							</div>

							<div class="col-12 text-center">
								<button type="submit" name="send_message" class="btn btn-contact px-5">
									<i class="fas fa-paper-plane me-2"></i>Send Message
								</button>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- FAQ Section -->
<section class="py-5 bg-light">
	<div class="container">
		<div class="text-center mb-5" data-aos="fade-up">
			<h6 class="text-primary text-uppercase fw-bold mb-3">FAQ</h6>
			<h2 class="display-5 fw-bold mb-3">Frequently Asked Questions</h2>
			<p class="text-muted">Quick answers to common questions</p>
		</div>

		<div class="row g-4">
			<div class="col-md-6" data-aos="fade-up" data-aos-delay="100">
				<div class="card border-0 shadow-sm p-4">
					<h5 class="fw-bold mb-3">
						<i class="fas fa-question-circle text-primary me-2"></i>
						How do I book a ride?
					</h5>
					<p class="text-muted mb-0">Simply click on "Book Ride" in the navigation menu, select your taxi, fill in the details, and confirm your booking.</p>
				</div>
			</div>

			<div class="col-md-6" data-aos="fade-up" data-aos-delay="200">
				<div class="card border-0 shadow-sm p-4">
					<h5 class="fw-bold mb-3">
						<i class="fas fa-question-circle text-primary me-2"></i>
						What payment methods do you accept?
					</h5>
					<p class="text-muted mb-0">We accept cash, credit/debit cards, UPI, and all major digital wallets.</p>
				</div>
			</div>

			<div class="col-md-6" data-aos="fade-up" data-aos-delay="300">
				<div class="card border-0 shadow-sm p-4">
					<h5 class="fw-bold mb-3">
						<i class="fas fa-question-circle text-primary me-2"></i>
						Can I cancel my booking?
					</h5>
					<p class="text-muted mb-0">Yes, you can cancel your booking from the "My Bookings" page if the status is still pending.</p>
				</div>
			</div>

			<div class="col-md-6" data-aos="fade-up" data-aos-delay="400">
				<div class="card border-0 shadow-sm p-4">
					<h5 class="fw-bold mb-3">
						<i class="fas fa-question-circle text-primary me-2"></i>
						Are your drivers verified?
					</h5>
					<p class="text-muted mb-0">Yes, all our drivers are background verified and professionally trained.</p>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- Call to Action -->
<section class="py-5" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
	<div class="container text-center text-white" data-aos="zoom-in">
		<h2 class="display-5 fw-bold mb-3">Need Immediate Assistance?</h2>
		<p class="lead mb-4">Our support team is available 24/7. Give us a call now!</p>
		<a href="tel:<?= CONTACT_NUMBER ?>" class="btn btn-light btn-lg px-5 py-3 rounded-pill fw-bold">
			<i class="fas fa-phone-alt me-2"></i><?= CONTACT_NUMBER ?>
		</a>
	</div>
</section>

<!-- Create contact_messages table if not exists -->
<?php
$conn->query("
    CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        subject VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");
?>

<?php include 'include/footer.php'; ?>
<?php ob_end_flush(); ?>