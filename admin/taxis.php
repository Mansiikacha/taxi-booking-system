<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include('../config/db.php');
include('includes/header.php');
include('includes/sidebar.php');

// Handle Add Taxi
if (isset($_POST['add_taxi'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $price = mysqli_real_escape_string($conn, $_POST['price_per_km']);
    $rent_type = mysqli_real_escape_string($conn, $_POST['rent_type']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    
    // Handle image upload
    $image = $_FILES['image']['name'];
    $tmp = $_FILES['image']['tmp_name'];
    
    if (!empty($image)) {
        $ext = pathinfo($image, PATHINFO_EXTENSION);
        $image_name = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($tmp, "uploads/" . $image_name);
    } else {
        $image_name = "default-taxi.png";
    }
    
    $stmt = $conn->prepare("INSERT INTO taxis (name, price_per_km, rent_type, image, description, status, created_at) VALUES (?, ?, ?, ?, ?, 'active', NOW())");
    $stmt->bind_param("sdsss", $name, $price, $rent_type, $image_name, $description);
    
    if($stmt->execute()) {
        $success = "Taxi added successfully!";
    } else {
        $error = "Failed to add taxi";
    }
}

// Get all taxis
$taxis = $conn->query("SELECT * FROM taxis ORDER BY id DESC");
?>

<div class="container-fluid px-0">
    <!-- Add Taxi Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-0 pt-4 pb-0">
            <h5 class="fw-bold mb-0">
                <i class="fas fa-plus-circle text-primary me-2"></i>
                Add New Taxi
            </h5>
        </div>
        <div class="card-body">
            <?php if(isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?= $success ?>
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
            
            <form method="POST" enctype="multipart/form-data">
                <div class="row g-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Taxi Name</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0">
                                <i class="fas fa-taxi text-primary"></i>
                            </span>
                            <input type="text" name="name" class="form-control border-0 bg-light" 
                                   placeholder="Enter taxi name" required>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Price Per Km (₹)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0">
                                <i class="fas fa-rupee-sign text-primary"></i>
                            </span>
                            <input type="number" step="0.1" name="price_per_km" class="form-control border-0 bg-light" 
                                   placeholder="Enter price" required>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Rent Type</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0">
                                <i class="fas fa-tag text-primary"></i>
                            </span>
                            <input type="text" name="rent_type" class="form-control border-0 bg-light" 
                                   placeholder="e.g., Per Km, Per Hour" required>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control border-0 bg-light" 
                                  rows="3" placeholder="Enter taxi description"></textarea>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Taxi Image</label>
                        <input type="file" name="image" class="form-control border-0 bg-light" 
                               accept="image/*" required>
                        <small class="text-muted">Recommended size: 800x600px</small>
                    </div>
                    
                    <div class="col-12">
                        <button type="submit" name="add_taxi" class="btn btn-primary px-5 py-2">
                            <i class="fas fa-plus me-2"></i>Add Taxi
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Taxis List -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-taxi text-primary me-2"></i>
                    Manage Taxis
                </h5>
                <p class="text-muted small">Total <?= $taxis->num_rows ?> taxis in fleet</p>
            </div>
            <div class="input-group w-25">
                <span class="input-group-text bg-light border-0">
                    <i class="fas fa-search text-muted"></i>
                </span>
                <input type="text" id="searchTaxi" class="form-control border-0 bg-light" 
                       placeholder="Search taxis...">
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="taxisTable">
                    <thead class="bg-light">
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Taxi Details</th>
                            <th>Price</th>
                            <th>Rent Type</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($taxis->num_rows > 0): ?>
                            <?php while($taxi = $taxis->fetch_assoc()): ?>
                            <tr>
                                <td><span class="fw-bold">#<?= $taxi['id'] ?></span></td>
                                <td>
                                    <img src="uploads/<?= $taxi['image'] ?>" 
                                         alt="<?= $taxi['name'] ?>"
                                         class="rounded-3 shadow-sm"
                                         width="60" height="60"
                                         style="object-fit: cover;">
                                </td>
                                <td>
                                    <h6 class="mb-1 fw-bold"><?= htmlspecialchars($taxi['name']) ?></h6>
                                    <small class="text-muted"><?= substr(htmlspecialchars($taxi['description']), 0, 50) ?>...</small>
                                </td>
                                <td>
                                    <span class="fw-bold text-primary">₹<?= number_format($taxi['price_per_km'], 2) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-info bg-opacity-10 text-info px-3 py-2">
                                        <?= htmlspecialchars($taxi['rent_type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($taxi['status'] == 'active'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success px-3 py-2">
                                            <i class="fas fa-circle fa-2xs me-1"></i>Active
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2">
                                            <i class="fas fa-circle fa-2xs me-1"></i>Inactive
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="edit-taxi.php?id=<?= $taxi['id'] ?>" 
                                           class="btn btn-sm btn-outline-primary rounded-3 me-2"
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                        <?php if($taxi['status'] == 'active'): ?>
                                            <a href="change-status.php?id=<?= $taxi['id'] ?>&status=inactive" 
                                               class="btn btn-sm btn-outline-warning rounded-3 me-2"
                                               title="Deactivate"
                                               onclick="return confirm('Deactivate this taxi?')">
                                                <i class="fas fa-ban"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="change-status.php?id=<?= $taxi['id'] ?>&status=active" 
                                               class="btn btn-sm btn-outline-success rounded-3 me-2"
                                               title="Activate"
                                               onclick="return confirm('Activate this taxi?')">
                                                <i class="fas fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="delete_taxi.php?id=<?= $taxi['id'] ?>" 
                                           class="btn btn-sm btn-outline-danger rounded-3"
                                           title="Delete"
                                           onclick="return confirm('Are you sure you want to delete this taxi? This action cannot be undone.')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="fas fa-taxi fa-3x mb-3 opacity-50"></i>
                                        <p class="mb-0">No taxis found</p>
                                        <small>Click "Add New Taxi" to get started</small>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Search functionality
document.getElementById('searchTaxi').addEventListener('keyup', function() {
    let searchText = this.value.toLowerCase();
    let tableRows = document.querySelectorAll('#taxisTable tbody tr');
    
    tableRows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchText) ? '' : 'none';
    });
});
</script>

<?php include('includes/footer.php'); ?>