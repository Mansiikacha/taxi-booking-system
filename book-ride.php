<?php
ob_start();
session_start();
require_once 'config/db.php';
require_once 'includes/security.php';

// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'book-ride.php';
    $_SESSION['toast_message'] = "Please login to book a ride";
    $_SESSION['toast_type'] = "info";
    header("Location: index.php#login");
    exit();
}

include 'include/header.php';

$user_id = $_SESSION['user_id'];
$selected_taxi_id = isset($_GET['taxi']) ? intval($_GET['taxi']) : 0;
$selected_taxi = null;

// Generate CSRF token for the form
$csrf_token = Security::generateCSRFToken();

// If a specific taxi was selected from fleet page, fetch its details
if ($selected_taxi_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM taxis WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $selected_taxi_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $selected_taxi = $result->fetch_assoc();
}

// Fetch all active taxis for dropdown
$taxis = $conn->query("SELECT * FROM taxis WHERE status = 'active' ORDER BY price_per_km ASC");

// Handle booking submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_ride'])) {
    try {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !Security::verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception("Invalid security token. Please refresh the page and try again.");
        }
        
        // Check if terms were accepted
        if (!isset($_POST['accept_terms'])) {
            throw new Exception("Please accept terms and conditions");
        }
        
        // Sanitize and validate inputs
        $taxi_id = intval($_POST['taxi_id']);
        $pickup = trim(Security::sanitize($_POST['pickup_location']));
        $drop = trim(Security::sanitize($_POST['drop_location']));
        $ride_date = Security::sanitize($_POST['ride_date']);
        $ride_time = Security::sanitize($_POST['ride_time']);
        $distance = isset($_POST['distance']) && $_POST['distance'] !== '' ? floatval($_POST['distance']) : 0;
        
        // Validate inputs
        $errors = [];
        
        if (empty($pickup)) $errors[] = "Pickup location is required";
        if (empty($drop)) $errors[] = "Drop location is required";
        if (empty($ride_date)) $errors[] = "Ride date is required";
        if (empty($ride_time)) $errors[] = "Ride time is required";
        if ($taxi_id == 0) $errors[] = "Please select a taxi";
        
        // Validate date (cannot be in the past)
        if (!empty($ride_date)) {
            $selected_date = strtotime($ride_date);
            $today = strtotime(date('Y-m-d'));
            if ($selected_date < $today) {
                $errors[] = "Ride date cannot be in the past";
            }
        }
        
        // Validate time for today
        if (!empty($ride_date) && !empty($ride_time) && $ride_date == date('Y-m-d')) {
            $selected_time = strtotime($ride_date . ' ' . $ride_time);
            $now = time();
            if ($selected_time < $now) {
                $errors[] = "Ride time cannot be in the past";
            }
        }
        
        if (!empty($errors)) {
            throw new Exception(implode("<br>", $errors));
        }
        
        // Get taxi price and check availability
        $taxi_stmt = $conn->prepare("SELECT price_per_km, name, id FROM taxis WHERE id = ? AND status = 'active'");
        $taxi_stmt->bind_param("i", $taxi_id);
        $taxi_stmt->execute();
        $taxi_result = $taxi_stmt->get_result();
        
        if ($taxi_result->num_rows == 0) {
            throw new Exception("Selected taxi is not available");
        }
        
        $taxi = $taxi_result->fetch_assoc();
        
        // Calculate price
        $price = $taxi['price_per_km']; // Base rate per km
        if ($distance > 0) {
            $price = $distance * $taxi['price_per_km'];
        }
        
        // Check if taxi is already booked for this time
        $check_stmt = $conn->prepare("
            SELECT id FROM bookings 
            WHERE taxi_id = ? 
            AND ride_date = ? 
            AND ride_time = ? 
            AND status IN ('Pending', 'Approved')
        ");
        $check_stmt->bind_param("iss", $taxi_id, $ride_date, $ride_time);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            throw new Exception("This taxi is already booked for the selected date and time");
        }
        
        // Insert booking
        $insert_stmt = $conn->prepare("
            INSERT INTO bookings 
            (user_id, taxi_id, pickup_location, drop_location, ride_date, ride_time, price, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())
        ");
        
        if (!$insert_stmt) {
            throw new Exception("Database error: " . $conn->error);
        }
        
        $insert_stmt->bind_param("iissssd", $user_id, $taxi_id, $pickup, $drop, $ride_date, $ride_time, $price);
        
        if ($insert_stmt->execute()) {
            $booking_id = $conn->insert_id;
            
            // Create notification for user
            $notify_stmt = $conn->prepare("
                INSERT INTO notifications (user_id, message, type) 
                VALUES (?, ?, 'booking')
            ");
            $notify_message = "Your booking #{$booking_id} has been created successfully. Awaiting approval.";
            $notify_stmt->bind_param("is", $user_id, $notify_message);
            $notify_stmt->execute();
            
            $_SESSION['toast_message'] = "Booking successful! Your booking ID is #" . $booking_id;
            $_SESSION['toast_type'] = "success";
            header("Location: my-bookings.php");
            exit();
        } else {
            throw new Exception("Failed to create booking: " . $insert_stmt->error);
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<section class="py-5">
    <div class="container">
        <div class="row">
            <!-- Booking Form Column -->
            <div class="col-lg-8" data-aos="fade-right">
                <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="card-header bg-primary text-white p-4">
                        <h3 class="mb-0 fw-bold">
                            <i class="fas fa-taxi me-2"></i>Book Your Ride
                        </h3>
                        <p class="mb-0 text-white-50">Fill in your journey details below</p>
                    </div>

                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" id="bookingForm" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            
                            <!-- Taxi Selection -->
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Select Taxi</label>
                                <select name="taxi_id" id="taxi_select" class="form-select form-select-lg" required>
                                    <option value="">-- Choose a taxi --</option>
                                    <?php
                                    if ($taxis && $taxis->num_rows > 0) {
                                        $taxis->data_seek(0);
                                        while ($taxi = $taxis->fetch_assoc()):
                                            $selected = '';
                                            if (isset($_POST['taxi_id']) && $_POST['taxi_id'] == $taxi['id']) {
                                                $selected = 'selected';
                                            } elseif ($selected_taxi && $selected_taxi['id'] == $taxi['id']) {
                                                $selected = 'selected';
                                            }
                                    ?>
                                        <option value="<?php echo $taxi['id']; ?>" <?php echo $selected; ?> data-price="<?php echo $taxi['price_per_km']; ?>">
                                            <?php echo htmlspecialchars($taxi['name']); ?> - ₹<?php echo $taxi['price_per_km']; ?>/km
                                        </option>
                                    <?php 
                                        endwhile;
                                    } else {
                                        echo '<option value="">No taxis available</option>';
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="row">
                                <!-- Pickup Location -->
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">
                                        <i class="fas fa-map-marker-alt text-danger me-1"></i>Pickup Location
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-0">
                                            <i class="fas fa-location-dot text-primary"></i>
                                        </span>
                                        <input type="text" name="pickup_location" id="pickup_location" 
                                            class="form-control form-control-lg"
                                            placeholder="Enter pickup location (e.g., Rajkot)" 
                                            value="<?php echo isset($_POST['pickup_location']) ? htmlspecialchars($_POST['pickup_location']) : ''; ?>"
                                            required>
                                    </div>
                                </div>

                                <!-- Drop Location -->
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">
                                        <i class="fas fa-flag-checkered text-success me-1"></i>Drop Location
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-0">
                                            <i class="fas fa-location-dot text-success"></i>
                                        </span>
                                        <input type="text" name="drop_location" id="drop_location" 
                                            class="form-control form-control-lg"
                                            placeholder="Enter drop location" 
                                            value="<?php echo isset($_POST['drop_location']) ? htmlspecialchars($_POST['drop_location']) : ''; ?>"
                                            required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <!-- Date -->
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">
                                        <i class="fas fa-calendar-alt text-primary me-1"></i>Ride Date
                                    </label>
                                    <input type="date" name="ride_date" id="ride_date" class="form-control form-control-lg"
                                        min="<?php echo date('Y-m-d'); ?>" 
                                        value="<?php echo isset($_POST['ride_date']) ? htmlspecialchars($_POST['ride_date']) : ''; ?>"
                                        required>
                                </div>

                                <!-- Time -->
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">
                                        <i class="fas fa-clock text-primary me-1"></i>Ride Time
                                    </label>
                                    <input type="time" name="ride_time" id="ride_time" class="form-control form-control-lg"
                                        value="<?php echo isset($_POST['ride_time']) ? htmlspecialchars($_POST['ride_time']) : ''; ?>"
                                        required>
                                </div>
                            </div>

                            <!-- Distance (Optional) -->
                            <div class="mb-4">
                                <label class="form-label fw-semibold">
                                    <i class="fas fa-road text-primary me-1"></i>Approximate Distance (km) - Optional
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0">
                                        <i class="fas fa-arrows-left-right"></i>
                                    </span>
                                    <input type="number" name="distance" id="distance_input" class="form-control form-control-lg"
                                        placeholder="Enter distance in km" step="0.1" min="0"
                                        value="<?php echo isset($_POST['distance']) ? floatval($_POST['distance']) : ''; ?>">
                                </div>
                                <small class="text-muted">Leave empty to use base rate (₹15/km)</small>
                            </div>

                            <!-- Price Estimate -->
                            <div class="bg-light p-4 rounded-3 mb-4">
                                <h5 class="mb-3">Price Estimate</h5>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Base Rate:</span>
                                    <span class="fw-bold" id="baseRate">₹0/km</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <span class="text-muted">Distance:</span>
                                    <span class="fw-bold" id="distanceDisplay">0 km</span>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="h5 mb-0">Total Estimate:</span>
                                    <span class="h4 text-primary mb-0 fw-bold" id="totalEstimate">₹0</span>
                                </div>
                            </div>

                            <!-- Terms and Conditions -->
                            <div class="mb-4">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" name="accept_terms" id="terms" <?php echo isset($_POST['accept_terms']) ? 'checked' : ''; ?> required>
                                    <label class="form-check-label" for="terms">
                                        I agree to the <a href="javascript:void(0);" class="text-primary" onclick="showTermsModal()">Terms and Conditions</a> and 
                                        <a href="javascript:void(0);" class="text-primary" onclick="showCancellationModal()">Cancellation Policy</a>
                                    </label>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" name="book_ride" class="btn btn-primary btn-lg w-100 py-3" id="submitBtn">
                                <i class="fas fa-check-circle me-2"></i>Confirm Booking
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Information Sidebar (keep as is) -->
            <div class="col-lg-4" data-aos="fade-left">
                <!-- ... existing sidebar code ... -->
            </div>
        </div>
    </div>
</section>

<!-- Terms and Conditions Modal -->
<div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="termsModalLabel">
                    <i class="fas fa-file-contract me-2"></i>Terms and Conditions
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="terms-content">
                    <h6 class="fw-bold mb-3">📋 Booking Terms:</h6>
                    <ul class="list-unstyled mb-4">
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Booking must be made at least 1 hour in advance</strong>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Cancellation free up to 30 minutes before ride</strong>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Driver details will be shared 30 minutes before pickup</strong>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Prices are subject to change based on distance and time</strong>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Smoking and drinking are strictly prohibited in the vehicle</strong>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal" onclick="document.getElementById('terms').checked = true">
                    <i class="fas fa-check me-2"></i>I Agree
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Cancellation Policy Modal -->
<div class="modal fade" id="cancellationModal" tabindex="-1" aria-labelledby="cancellationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="cancellationModalLabel">
                    <i class="fas fa-calendar-times me-2"></i>Cancellation Policy
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="cancellation-content">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Please read our cancellation policy carefully before booking.</strong>
                    </div>
                    
                    <h6 class="fw-bold mb-3">⏰ Cancellation Timeline:</h6>
                    <div class="timeline">
                        <div class="d-flex mb-4">
                            <div class="timeline-icon bg-success text-white rounded-circle p-2 me-3">
                                <i class="fas fa-check"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">More than 30 minutes before pickup</h6>
                                <p class="text-muted mb-0">✅ Free cancellation - Full refund</p>
                            </div>
                        </div>
                        
                        <div class="d-flex mb-4">
                            <div class="timeline-icon bg-warning text-dark rounded-circle p-2 me-3">
                                <i class="fas fa-exclamation"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Within 30 minutes of pickup</h6>
                                <p class="text-muted mb-0">⚠️ 50% cancellation charge</p>
                            </div>
                        </div>
                        
                        <div class="d-flex mb-4">
                            <div class="timeline-icon bg-danger text-white rounded-circle p-2 me-3">
                                <i class="fas fa-times"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">No-show / Last minute cancellation</h6>
                                <p class="text-muted mb-0">❌ 100% charge - No refund</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-warning" data-bs-dismiss="modal">
                    <i class="fas fa-check me-2"></i>Got It
                </button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const taxiSelect = document.getElementById('taxi_select');
    const distanceInput = document.getElementById('distance_input');
    const baseRateSpan = document.getElementById('baseRate');
    const distanceSpan = document.getElementById('distanceDisplay');
    const totalSpan = document.getElementById('totalEstimate');
    const bookingForm = document.getElementById('bookingForm');
    const submitBtn = document.getElementById('submitBtn');
    const termsCheckbox = document.getElementById('terms');
    
    // Price calculation
    function calculateEstimate() {
        const selectedOption = taxiSelect.options[taxiSelect.selectedIndex];
        const pricePerKm = selectedOption && selectedOption.value ? parseFloat(selectedOption.dataset.price) : 0;
        const distance = parseFloat(distanceInput.value) || 0;
        
        baseRateSpan.textContent = '₹' + (pricePerKm ? pricePerKm.toFixed(2) : '0') + '/km';
        distanceSpan.textContent = distance.toFixed(1) + ' km';
        
        const total = pricePerKm * distance;
        totalSpan.textContent = '₹' + (distance > 0 && pricePerKm > 0 ? total.toFixed(2) : pricePerKm.toFixed(2));
    }
    
    taxiSelect.addEventListener('change', calculateEstimate);
    distanceInput.addEventListener('input', calculateEstimate);
    calculateEstimate();
    
    // Form submission - SIMPLIFIED
    bookingForm.addEventListener('submit', function(e) {
        // Let the form submit normally
        // The browser will handle required fields
        
        // Just add loading state
        setTimeout(function() {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
        }, 100);
    });
});

// Modal functions
function showTermsModal() {
    const termsModal = new bootstrap.Modal(document.getElementById('termsModal'));
    termsModal.show();
}

function showCancellationModal() {
    const cancellationModal = new bootstrap.Modal(document.getElementById('cancellationModal'));
    cancellationModal.show();
}
</script>

<style>
/* Your existing styles */
</style>

<?php include 'include/footer.php'; ?>
<?php ob_end_flush(); ?>