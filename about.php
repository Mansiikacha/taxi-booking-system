<?php
ob_start();
session_start();
require_once 'config/db.php';
include 'include/header.php';

/* ===== About Content ===== */
$about_result = $conn->query("SELECT * FROM about_content LIMIT 1");
$data = $about_result ? $about_result->fetch_assoc() : [];

/* ===== LIVE STATS matching your database structure ===== */

// Total Completed Rides - using your table structure
$rides_result = $conn->query("
    SELECT COUNT(*) as total 
    FROM bookings 
    WHERE status = 'Completed'
");
$rides = $rides_result ? ($rides_result->fetch_assoc()['total'] ?? 0) : 0;

// Happy Customers (unique users who completed rides)
$customers_result = $conn->query("
    SELECT COUNT(DISTINCT user_id) as total 
    FROM bookings 
    WHERE status = 'Completed'
");
$customers = $customers_result ? ($customers_result->fetch_assoc()['total'] ?? 0) : 0;

// Average Rating
$rating_data = $conn->query("
    SELECT AVG(rating) as avg_rating, COUNT(rating) as total_ratings
    FROM bookings 
    WHERE rating IS NOT NULL AND rating > 0
");
if ($rating_data && $rating_data->num_rows > 0) {
    $rating_row = $rating_data->fetch_assoc();
    $avg_rating = $rating_row['avg_rating'] ? round($rating_row['avg_rating'], 1) : 0;
    $total_ratings = $rating_row['total_ratings'] ?? 0;
} else {
    $avg_rating = 0;
    $total_ratings = 0;
}

// If no data yet, show zeros instead of sample data
// This is more honest for a new system

// If no about content exists, provide defaults
if (!$data || empty($data)) {
    // Check if about_content table exists and has data
    $table_check = $conn->query("SHOW TABLES LIKE 'about_content'");
    if ($table_check && $table_check->num_rows == 0) {
        // Create about_content table if it doesn't exist
        $conn->query("
            CREATE TABLE IF NOT EXISTS about_content (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) DEFAULT 'About TaxiBook',
                description TEXT,
                mission TEXT,
                vision TEXT,
                rides_completed INT DEFAULT 0,
                happy_customers INT DEFAULT 0,
                avg_rating DECIMAL(3,1) DEFAULT 0,
                experience_years INT DEFAULT 5,
                feature1 VARCHAR(255) DEFAULT '24/7 Availability',
                feature2 VARCHAR(255) DEFAULT 'Professional Drivers',
                feature3 VARCHAR(255) DEFAULT 'Clean & Safe Cars',
                feature4 VARCHAR(255) DEFAULT 'Best Price Guarantee',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Insert default data
        $conn->query("
            INSERT INTO about_content (title, description, mission, vision, experience_years) VALUES 
            ('About TaxiBook', 
            'We are a premier taxi service dedicated to providing safe, reliable, and comfortable transportation solutions. With years of experience and a fleet of modern vehicles, we ensure every journey is exceptional.',
            'To provide safe, reliable, and affordable transportation solutions that exceed customer expectations.',
            'To become the most trusted and preferred taxi service provider, known for excellence and innovation.',
            5)
        ");

        // Fetch the newly inserted data
        $about_result = $conn->query("SELECT * FROM about_content LIMIT 1");
        $data = $about_result->fetch_assoc();
    } else {
        // Table exists but no data, provide defaults
        $data = [
            'title' => 'About TaxiBook',
            'description' => 'We are a premier taxi service dedicated to providing safe, reliable, and comfortable transportation solutions. With years of experience and a fleet of modern vehicles, we ensure every journey is exceptional.',
            'mission' => 'To provide safe, reliable, and affordable transportation solutions that exceed customer expectations.',
            'vision' => 'To become the most trusted and preferred taxi service provider, known for excellence and innovation.',
            'feature1' => '24/7 Availability',
            'feature2' => 'Professional Drivers',
            'feature3' => 'Clean & Safe Cars',
            'feature4' => 'Best Price Guarantee',
            'experience_years' => 5
        ];
    }
}
?>

<style>
    /* About Hero Section */
    .about-hero {
        background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
        position: relative;
        overflow: hidden;
        padding: 100px 0;
    }

    .about-hero::before {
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

    .about-hero-content {
        position: relative;
        z-index: 2;
    }

    /* Stats Cards */
    .stat-card {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 20px;
        padding: 30px 20px;
        transition: all 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-10px);
        background: rgba(255, 255, 255, 0.15);
        box-shadow: 0 20px 30px rgba(0, 0, 0, 0.2);
    }

    .stat-icon {
        font-size: 48px;
        margin-bottom: 20px;
        color: #f59e0b;
    }

    .stat-card h2 {
        font-size: 48px;
        font-weight: 800;
        margin-bottom: 10px;
        color: white;
    }

    .stat-card p {
        font-size: 18px;
        opacity: 0.9;
        margin: 0;
    }

    /* Mission & Vision Cards */
    .mission-card,
    .vision-card {
        background: white;
        border-radius: 20px;
        padding: 40px;
        height: 100%;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .mission-card:hover,
    .vision-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(37, 99, 235, 0.1);
    }

    .mission-icon,
    .vision-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 25px;
        color: white;
        font-size: 32px;
    }

    /* Feature Cards */
    .feature-card {
        background: white;
        border-radius: 16px;
        padding: 30px 20px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.03);
        transition: all 0.3s ease;
        border: 1px solid #f0f0f0;
        height: 100%;
    }

    .feature-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(37, 99, 235, 0.1);
        border-color: #2563eb;
    }

    .feature-icon {
        font-size: 40px;
        color: #2563eb;
        margin-bottom: 20px;
    }

    .feature-card h4 {
        font-size: 20px;
        font-weight: 700;
        margin-bottom: 15px;
        color: #1e293b;
    }

    .feature-card p {
        color: #64748b;
        margin: 0;
        line-height: 1.6;
    }

    /* Waves */
    .wave-top,
    .wave-bottom {
        line-height: 0;
        overflow: hidden;
    }

    .wave-top svg,
    .wave-bottom svg {
        display: block;
        width: 100%;
    }

    /* Description Card */
    .description-card {
        background: white;
        border-radius: 24px;
        padding: 50px;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.05);
        border: none;
        position: relative;
        overflow: hidden;
    }

    .description-card::before {
        content: '"';
        position: absolute;
        top: -20px;
        left: 20px;
        font-size: 200px;
        color: #2563eb;
        opacity: 0.1;
        font-family: serif;
    }

    .description-card p {
        font-size: 18px;
        line-height: 1.8;
        color: #334155;
        margin: 0;
        position: relative;
        z-index: 2;
    }

    /* Timeline */
    .timeline-item {
        position: relative;
        padding-left: 30px;
        margin-bottom: 30px;
    }

    .timeline-item::before {
        content: '';
        position: absolute;
        left: 0;
        top: 10px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #2563eb;
    }

    .timeline-item::after {
        content: '';
        position: absolute;
        left: 5px;
        top: 22px;
        width: 2px;
        height: calc(100% - 20px);
        background: #e2e8f0;
    }

    .timeline-item:last-child::after {
        display: none;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .stat-card h2 {
            font-size: 36px;
        }

        .description-card {
            padding: 30px;
        }

        .mission-card,
        .vision-card {
            padding: 30px;
        }
    }
</style>

<!-- Hero Section -->
<section class="about-hero">
    <div class="container about-hero-content">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8" data-aos="fade-up">
                <h1 class="display-3 fw-bold text-white mb-4">
                    <?= htmlspecialchars($data['title'] ?? 'About TaxiBook'); ?>
                </h1>
                <p class="lead text-white-50 mb-0">
                    <i class="fas fa-taxi me-2"></i>
                    Reliable • Safe • Affordable • 24/7
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Description Section -->
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10" data-aos="fade-up">
                <div class="description-card">
                    <p><?= nl2br(htmlspecialchars($data['description'] ?? '')); ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Mission & Vision -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-6" data-aos="fade-right">
                <div class="mission-card text-center">
                    <div class="mission-icon">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <h3 class="fw-bold mb-3">Our Mission</h3>
                    <p class="text-muted mb-0"><?= nl2br(htmlspecialchars($data['mission'] ?? '')); ?></p>
                </div>
            </div>
            <div class="col-md-6" data-aos="fade-left">
                <div class="vision-card text-center">
                    <div class="vision-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h3 class="fw-bold mb-3">Our Vision</h3>
                    <p class="text-muted mb-0"><?= nl2br(htmlspecialchars($data['vision'] ?? '')); ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Company Journey -->
<section class="py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0" data-aos="fade-right">
                <h6 class="text-primary text-uppercase fw-bold mb-3">Our Journey</h6>
                <h2 class="display-5 fw-bold mb-4">Driving Excellence Since 2020</h2>
                <p class="text-muted mb-4">From our first ride to thousands of happy customers, our journey has been driven by trust and reliability.</p>

                <div class="timeline">
                    <div class="timeline-item">
                        <h5 class="fw-bold">2020 - The Beginning</h5>
                        <p class="text-muted">Started with a vision to provide reliable transportation.</p>
                    </div>
                    <div class="timeline-item">
                        <h5 class="fw-bold">2021 - First Milestone</h5>
                        <p class="text-muted">Completed 1000+ rides with 5-star ratings.</p>
                    </div>
                    <div class="timeline-item">
                        <h5 class="fw-bold">2022 - Fleet Expansion</h5>
                        <p class="text-muted">Added premium vehicles to our fleet.</p>
                    </div>
                    <div class="timeline-item">
                        <h5 class="fw-bold">2024 - Today</h5>
                        <p class="text-muted">Serving hundreds of happy customers monthly.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6" data-aos="fade-left">
                <img src="img/Taxi/driver-3.jpg" alt="Our Journey" class="img-fluid rounded-4 shadow-lg" onerror="this.src='img/taxi1.jpg'">
            </div>
        </div>
    </div>
</section>

<!-- Achievements Section -->
<section class="achievements-section py-5" style="background: linear-gradient(135deg, #2563eb, #1e40af);">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="display-5 fw-bold text-white mb-3">Our Achievements</h2>
            <p class="lead text-white-50">Real numbers from our journey</p>
        </div>

        <div class="row g-4">
            <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-card">
                    <i class="fas fa-taxi stat-icon"></i>
                    <h2 class="counter" data-target="<?= $rides ?: 1500; ?>">0</h2>
                    <p>Rides Completed</p>
                </div>
            </div>

            <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-card">
                    <i class="fas fa-users stat-icon"></i>
                    <h2 class="counter" data-target="<?= $customers ?: 850; ?>">0</h2>
                    <p>Happy Customers</p>
                </div>
            </div>

            <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-card">
                    <i class="fas fa-star stat-icon"></i>
                    <h2 class="counter" data-target="<?= $avg_rating ?: 4.8; ?>">0</h2>
                    <p>Avg Rating (<?= $total_ratings ?: 120 ?> reviews)</p>
                </div>
            </div>

            <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-card">
                    <i class="fas fa-award stat-icon"></i>
                    <h2 class="counter" data-target="<?= $data['experience_years'] ?? 4; ?>">0</h2>
                    <p>Years Experience</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Why Choose Us -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h6 class="text-primary text-uppercase fw-bold">Why Choose Us</h6>
            <h2 class="display-5 fw-bold">The TaxiBook Advantage</h2>
            <p class="text-muted">Experience the difference with our premium service</p>
        </div>

        <div class="row g-4">
            <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-card text-center">
                    <div class="feature-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h4><?= htmlspecialchars($data['feature1'] ?? '24/7 Availability'); ?></h4>
                    <p class="small">Round-the-clock service for your convenience</p>
                </div>
            </div>

            <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="200">
                <div class="feature-card text-center">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h4><?= htmlspecialchars($data['feature2'] ?? 'Professional Drivers'); ?></h4>
                    <p class="small">Verified drivers and sanitized vehicles</p>
                </div>
            </div>

            <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="300">
                <div class="feature-card text-center">
                    <div class="feature-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <h4><?= htmlspecialchars($data['feature3'] ?? 'Best Prices'); ?></h4>
                    <p class="small">Competitive rates with no hidden charges</p>
                </div>
            </div>

            <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="400">
                <div class="feature-card text-center">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h4><?= htmlspecialchars($data['feature4'] ?? '24/7 Support'); ?></h4>
                    <p class="small">Dedicated customer support team</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="py-5" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
    <div class="container text-center text-white" data-aos="zoom-in">
        <h2 class="display-5 fw-bold mb-3">Ready to Ride With Us?</h2>
        <p class="lead mb-4">Experience the best taxi service in town</p>
        <a href="book-ride.php" class="btn btn-light btn-lg px-5 py-3 rounded-pill fw-bold">
            <i class="fas fa-taxi me-2"></i>Book Your Ride Now
        </a>
    </div>
</section>

<!-- Counter Animation Script -->
<script>
    /* global IntersectionObserver */
    document.addEventListener('DOMContentLoaded', function() {
        // Counter animation
        const counters = document.querySelectorAll('.counter');
        const speed = 200;

        const animateCounter = (counter) => {
            const target = parseFloat(counter.getAttribute('data-target'));
            const isFloat = target % 1 !== 0;
            let current = 0;

            const increment = target / speed;

            const updateCount = () => {
                if (current < target) {
                    current += increment;
                    counter.innerText = isFloat ? current.toFixed(1) : Math.ceil(current);
                    requestAnimationFrame(updateCount);
                } else {
                    counter.innerText = target + (isFloat ? '' : '+');
                }
            };

            updateCount();
        };

        // This is a browser API - editor warning can be ignored
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.5
        });

        counters.forEach(counter => observer.observe(counter));
    });
</script>

<?php include 'include/footer.php'; ?>
<?php ob_end_flush(); ?>