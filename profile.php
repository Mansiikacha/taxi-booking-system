<?php
ob_start();
session_start();
require_once 'config/db.php';
require_once 'includes/security.php'; // Add this

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['toast_message'] = "Please login to view your profile";
    $_SESSION['toast_type'] = "info";
    header("Location: index.php");
    exit();
}

include 'include/header.php';

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// If user not found (shouldn't happen, but just in case)
if (!$user) {
    $_SESSION['toast_message'] = "User not found";
    $_SESSION['toast_type'] = "error";
    header("Location: logout.php");
    exit();
}

// Handle profile update
if (isset($_POST['update_profile'])) {
    // Verify CSRF token
    Security::verifyCSRFToken($_POST['csrf_token']);
    
    $name = Security::sanitize($_POST['name']);
    $email = Security::sanitize($_POST['email']);
    $phone = Security::sanitize($_POST['phone']);
    $website = !empty($_POST['website']) ? Security::validateURL($_POST['website']) : '';
    
    // Validation
    $errors = [];
    if (empty($name)) $errors[] = "Name is required";
    if (empty($email) || !Security::validateEmail($email)) $errors[] = "Valid email is required";
    if (empty($phone)) $errors[] = "Phone number is required";
    
    // Validate phone (Indian format)
    if (!empty($phone) && !Security::validatePhone($phone)) {
        $errors[] = "Invalid phone number! Must be 10 digits starting with 6-9";
    }
    
    // Validate website if provided
    if (!empty($_POST['website']) && !$website) {
        $errors[] = "Invalid website URL! Only http/https allowed";
    }
    
    // Check if email already exists (excluding current user)
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $check_stmt->bind_param("si", $email, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $errors[] = "Email already registered by another user";
    }
    
    if (empty($errors)) {
        // Check if website column exists in users table, if not add it
        $check_column = $conn->query("SHOW COLUMNS FROM users LIKE 'website'");
        if ($check_column->num_rows == 0) {
            $conn->query("ALTER TABLE users ADD COLUMN website VARCHAR(255) DEFAULT NULL");
        }
        
        $update_stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, website = ? WHERE id = ?");
        $update_stmt->bind_param("ssssi", $name, $email, $phone, $website, $user_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $success_message = "Profile updated successfully!";
            
            // Refresh user data
            $user['name'] = $name;
            $user['email'] = $email;
            $user['phone'] = $phone;
            $user['website'] = $website;
        } else {
            $error_message = "Failed to update profile";
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    // Verify CSRF token
    Security::verifyCSRFToken($_POST['csrf_token']);
    
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    // Verify current password
    if (!password_verify($current_password, $user['password'])) {
        $errors[] = "Current password is incorrect";
    }
    
    if (strlen($new_password) < 6) {
        $errors[] = "New password must be at least 6 characters";
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = "New passwords do not match";
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update_stmt->bind_param("si", $hashed_password, $user_id);
        
        if ($update_stmt->execute()) {
            $success_message = "Password changed successfully!";
        } else {
            $error_message = "Failed to change password";
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// Get user statistics
$stats = $conn->prepare("
    SELECT 
        COUNT(*) as total_bookings,
        COUNT(CASE WHEN status = 'Completed' THEN 1 END) as completed_rides,
        COUNT(CASE WHEN status = 'Pending' THEN 1 END) as pending_bookings,
        IFNULL(SUM(CASE WHEN status = 'Completed' THEN price ELSE 0 END), 0) as total_spent
    FROM bookings 
    WHERE user_id = ?
");
$stats->bind_param("i", $user_id);
$stats->execute();
$user_stats = $stats->get_result()->fetch_assoc();

// Generate CSRF token for forms
$csrf_token = Security::generateCSRFToken();
?>

<style>
/* Profile Page Styles */
.profile-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 60px 0 100px;
    position: relative;
    overflow: hidden;
}

.profile-header::before {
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

.profile-avatar {
    width: 120px;
    height: 120px;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    border: 4px solid white;
}

.profile-avatar span {
    font-size: 48px;
    font-weight: 700;
    background: linear-gradient(135deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.profile-card {
    background: white;
    border-radius: 20px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
    margin-top: -50px;
    border: 1px solid rgba(0, 0, 0, 0.05);
}

.stat-card {
    background: #f8fafc;
    border-radius: 16px;
    padding: 20px;
    text-align: center;
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
    color: white;
    font-size: 20px;
}

.stat-value {
    font-size: 28px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 5px;
}

.stat-label {
    color: #64748b;
    font-size: 14px;
    margin: 0;
}

.profile-tabs {
    border-bottom: 1px solid #e2e8f0;
    margin-bottom: 30px;
    display: flex;
    flex-wrap: wrap;
}

.profile-tab {
    padding: 15px 25px;
    color: #64748b;
    font-weight: 600;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    transition: all 0.3s ease;
}

.profile-tab:hover {
    color: #667eea;
}

.profile-tab.active {
    color: #667eea;
    border-bottom-color: #667eea;
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
    animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.form-control {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 16px;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.btn-save {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
    color: white;
}

.recent-activity {
    max-height: 400px;
    overflow-y: auto;
}

.activity-item {
    padding: 15px;
    border-bottom: 1px solid #f1f5f9;
    transition: all 0.3s ease;
}

.activity-item:hover {
    background: #f8fafc;
}

.activity-icon {
    width: 40px;
    height: 40px;
    background: #f1f5f9;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #667eea;
}

/* Responsive */
@media (max-width: 768px) {
    .profile-tabs {
        flex-wrap: wrap;
    }
    
    .profile-tab {
        padding: 10px 15px;
        font-size: 14px;
    }
    
    .stat-value {
        font-size: 22px;
    }
}
</style>

<!-- Profile Header -->
<section class="profile-header">
    <div class="container text-center position-relative" style="z-index: 2;">
        <div class="profile-avatar">
            <span><?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?></span>
        </div>
        <h2 class="text-white fw-bold mb-2"><?= htmlspecialchars($user['name'] ?? 'User') ?></h2>
        <p class="text-white-50 mb-0">
            <i class="fas fa-envelope me-2"></i><?= htmlspecialchars($user['email'] ?? '') ?>
            <span class="mx-3">|</span>
            <i class="fas fa-phone me-2"></i><?= htmlspecialchars($user['phone'] ?? '') ?>
        </p>
        <p class="text-white-50 mt-2">
            <i class="fas fa-calendar-alt me-2"></i>Member since <?= date('F Y', strtotime($user['created_at'] ?? 'now')) ?>
        </p>
    </div>
</section>

<!-- Profile Content -->
<section class="py-4">
    <div class="container">
        <!-- Stats Cards -->
        <div class="profile-card">
            <div class="row g-4">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-taxi"></i>
                        </div>
                        <div class="stat-value"><?= $user_stats['total_bookings'] ?? 0 ?></div>
                        <p class="stat-label">Total Bookings</p>
                    </div>
                </div>
                
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-value"><?= $user_stats['completed_rides'] ?? 0 ?></div>
                        <p class="stat-label">Completed Rides</p>
                    </div>
                </div>
                
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-value"><?= $user_stats['pending_bookings'] ?? 0 ?></div>
                        <p class="stat-label">Pending</p>
                    </div>
                </div>
                
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                        <div class="stat-value">₹<?= number_format($user_stats['total_spent'] ?? 0, 2) ?></div>
                        <p class="stat-label">Total Spent</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Success/Error Messages -->
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show mt-4" role="alert">
                <i class="fas fa-check-circle me-2"></i><?= $success_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show mt-4" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?= $error_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Profile Tabs -->
        <div class="profile-card mt-4">
            <div class="profile-tabs">
                <div class="profile-tab active" data-tab="edit-profile">
                    <i class="fas fa-user-edit me-2"></i>Edit Profile
                </div>
                <div class="profile-tab" data-tab="change-password">
                    <i class="fas fa-key me-2"></i>Change Password
                </div>
                <div class="profile-tab" data-tab="activity">
                    <i class="fas fa-history me-2"></i>Recent Activity
                </div>
            </div>
            
            <!-- Edit Profile Tab -->
            <div class="tab-content active" id="edit-profile">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Full Name</label>
                            <input type="text" name="name" class="form-control" 
                                   value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" 
                                   value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
                                   pattern="[6-9][0-9]{9}" 
                                   title="Please enter a valid 10-digit Indian phone number starting with 6-9"
                                   required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Website (Optional)</label>
                            <input type="url" name="website" class="form-control" 
                                   value="<?= htmlspecialchars($user['website'] ?? '') ?>"
                                   placeholder="https://example.com">
                            <small class="text-muted">Enter a valid URL starting with http:// or https://</small>
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" name="update_profile" class="btn btn-save">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Change Password Tab -->
            <div class="tab-content" id="change-password">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">New Password</label>
                            <input type="password" name="new_password" class="form-control" 
                                   placeholder="Min. 6 characters" required minlength="6">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" name="change_password" class="btn btn-save">
                                <i class="fas fa-key me-2"></i>Change Password
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Recent Activity Tab -->
            <div class="tab-content" id="activity">
                <div class="recent-activity">
                    <?php
                    // Fetch recent bookings
                    $activity_stmt = $conn->prepare("
                        SELECT b.*, t.name as taxi_name 
                        FROM bookings b 
                        LEFT JOIN taxis t ON b.taxi_id = t.id 
                        WHERE b.user_id = ? 
                        ORDER BY b.created_at DESC 
                        LIMIT 10
                    ");
                    $activity_stmt->bind_param("i", $user_id);
                    $activity_stmt->execute();
                    $activities = $activity_stmt->get_result();
                    
                    if ($activities && $activities->num_rows > 0):
                        while ($activity = $activities->fetch_assoc()):
                    ?>
                    <div class="activity-item d-flex align-items-center">
                        <div class="activity-icon me-3">
                            <i class="fas <?= $activity['status'] == 'Completed' ? 'fa-check' : ($activity['status'] == 'Pending' ? 'fa-clock' : 'fa-times') ?>"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="mb-1 fw-semibold">Booking #<?= $activity['id'] ?> - <?= htmlspecialchars($activity['taxi_name'] ?? 'Taxi') ?></h6>
                            <p class="mb-0 small text-muted">
                                <?= date('d M Y, h:i A', strtotime($activity['created_at'])) ?> 
                                • ₹<?= number_format($activity['price'], 2) ?> 
                                • <span class="badge bg-<?= $activity['status'] == 'Completed' ? 'success' : ($activity['status'] == 'Pending' ? 'warning' : 'danger') ?>">
                                    <?= $activity['status'] ?>
                                </span>
                            </p>
                        </div>
                    </div>
                    <?php 
                        endwhile;
                    else:
                    ?>
                    <div class="text-center py-5">
                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No recent activity found</p>
                        <a href="book-ride.php" class="btn btn-primary">Book Your First Ride</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Tab switching
document.querySelectorAll('.profile-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        // Remove active class from all tabs and contents
        document.querySelectorAll('.profile-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        
        // Add active class to clicked tab
        this.classList.add('active');
        
        // Show corresponding content
        const tabId = this.dataset.tab;
        document.getElementById(tabId).classList.add('active');
    });
});
</script>

<?php include 'include/footer.php'; ?>
<?php ob_end_flush(); ?>