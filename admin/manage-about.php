<?php
session_start();
require '../config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// Fetch about content
$result = $conn->query("SELECT * FROM about_content LIMIT 1");
$data = $result->fetch_assoc();

// Handle update
if (isset($_POST['update'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $mission = mysqli_real_escape_string($conn, $_POST['mission']);
    $vision = mysqli_real_escape_string($conn, $_POST['vision']);
    $rides_completed = intval($_POST['rides_completed']);
    $happy_customers = intval($_POST['happy_customers']);
    $avg_rating = floatval($_POST['avg_rating']);
    $experience_years = intval($_POST['experience_years']);
    $feature1 = mysqli_real_escape_string($conn, $_POST['feature1']);
    $feature2 = mysqli_real_escape_string($conn, $_POST['feature2']);
    $feature3 = mysqli_real_escape_string($conn, $_POST['feature3']);
    $feature4 = mysqli_real_escape_string($conn, $_POST['feature4']);

    $stmt = $conn->prepare("UPDATE about_content SET 
        title=?, description=?, mission=?, vision=?, 
        rides_completed=?, happy_customers=?, avg_rating=?, 
        experience_years=?, feature1=?, feature2=?, feature3=?, feature4=? 
        WHERE id=?");
    
    $stmt->bind_param("ssssiidsssssi", 
        $title, $description, $mission, $vision,
        $rides_completed, $happy_customers, $avg_rating,
        $experience_years, $feature1, $feature2, $feature3, $feature4,
        $data['id']
    );
    
    if($stmt->execute()) {
        echo "<script>window.location.href='manage-about.php?success=1';</script>";
        exit();
    } else {
        $error = "Failed to update about page";
    }
}
?>

<div class="container-fluid px-0">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-2">Manage About Page</h4>
            <p class="text-muted mb-0">Update company information and statistics</p>
        </div>
        <div class="d-flex gap-2">
            <a href="../about.php" target="_blank" class="btn btn-outline-primary">
                <i class="fas fa-external-link-alt me-2"></i>View Live Page
            </a>
        </div>
    </div>

    <!-- Success/Error Messages -->
    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            About page updated successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if(isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="POST" id="aboutForm">
        <!-- Main Content Card -->
        <div class="row g-4">
            <div class="col-lg-8">
                <!-- About Section -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 pt-4 pb-0">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-info-circle text-primary me-2"></i>
                            About Section
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Page Title</label>
                            <input type="text" name="title" class="form-control form-control-lg" 
                                   value="<?= htmlspecialchars($data['title'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Description</label>
                            <textarea name="description" class="form-control" rows="5" required><?= htmlspecialchars($data['description'] ?? '') ?></textarea>
                            <small class="text-muted">Main description about your company</small>
                        </div>
                    </div>
                </div>

                <!-- Mission & Vision -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white border-0 pt-4 pb-0">
                                <h5 class="fw-bold mb-0">
                                    <i class="fas fa-bullseye text-success me-2"></i>
                                    Mission
                                </h5>
                            </div>
                            <div class="card-body">
                                <textarea name="mission" class="form-control" rows="4" required><?= htmlspecialchars($data['mission'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white border-0 pt-4 pb-0">
                                <h5 class="fw-bold mb-0">
                                    <i class="fas fa-eye text-info me-2"></i>
                                    Vision
                                </h5>
                            </div>
                            <div class="card-body">
                                <textarea name="vision" class="form-control" rows="4" required><?= htmlspecialchars($data['vision'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 pt-4 pb-0">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-chart-bar text-warning me-2"></i>
                            Company Statistics
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Rides Completed</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-taxi text-primary"></i>
                                </span>
                                <input type="number" name="rides_completed" class="form-control" 
                                       value="<?= $data['rides_completed'] ?? 0 ?>" min="0">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Happy Customers</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-smile text-success"></i>
                                </span>
                                <input type="number" name="happy_customers" class="form-control" 
                                       value="<?= $data['happy_customers'] ?? 0 ?>" min="0">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Average Rating</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-star text-warning"></i>
                                </span>
                                <input type="number" step="0.1" name="avg_rating" class="form-control" 
                                       value="<?= $data['avg_rating'] ?? 0 ?>" min="0" max="5">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Experience Years</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-calendar text-info"></i>
                                </span>
                                <input type="number" name="experience_years" class="form-control" 
                                       value="<?= $data['experience_years'] ?? 0 ?>" min="0">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Features Section -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-star text-warning me-2"></i>
                    Key Features
                </h5>
                <p class="text-muted small">Highlight your company's best features</p>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-3">
                        <div class="feature-input p-3 bg-light rounded-3">
                            <label class="form-label fw-semibold">Feature 1</label>
                            <input type="text" name="feature1" class="form-control border-0" 
                                   value="<?= htmlspecialchars($data['feature1'] ?? '') ?>" 
                                   placeholder="e.g., 24/7 Support">
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="feature-input p-3 bg-light rounded-3">
                            <label class="form-label fw-semibold">Feature 2</label>
                            <input type="text" name="feature2" class="form-control border-0" 
                                   value="<?= htmlspecialchars($data['feature2'] ?? '') ?>" 
                                   placeholder="e.g., GPS Tracking">
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="feature-input p-3 bg-light rounded-3">
                            <label class="form-label fw-semibold">Feature 3</label>
                            <input type="text" name="feature3" class="form-control border-0" 
                                   value="<?= htmlspecialchars($data['feature3'] ?? '') ?>" 
                                   placeholder="e.g., Safety First">
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="feature-input p-3 bg-light rounded-3">
                            <label class="form-label fw-semibold">Feature 4</label>
                            <input type="text" name="feature4" class="form-control border-0" 
                                   value="<?= htmlspecialchars($data['feature4'] ?? '') ?>" 
                                   placeholder="e.g., Best Drivers">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="d-flex justify-content-end gap-2">
            <button type="reset" class="btn btn-light px-4 py-2">
                <i class="fas fa-undo me-2"></i>Reset
            </button>
            <button type="submit" name="update" class="btn btn-primary px-5 py-2">
                <i class="fas fa-save me-2"></i>Save Changes
            </button>
        </div>
    </form>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Preview About Page</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="previewContent">
                <!-- Preview will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
// Live preview functionality
document.getElementById('aboutForm').addEventListener('input', function() {
    // You can implement live preview here if needed
});

// Auto-save indicator
let saving = false;
document.getElementById('aboutForm').addEventListener('change', function() {
    if(!saving) {
        saving = true;
        // Show auto-save indicator
        const btn = document.querySelector('button[type="submit"]');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Unsaved Changes';
        btn.classList.add('btn-warning');
        btn.classList.remove('btn-primary');
        
        setTimeout(() => {
            saving = false;
        }, 2000);
    }
});
</script>

<?php include 'includes/footer.php'; ?>