<?php
include('../config/db.php');
include("includes/header.php");
include("includes/sidebar.php");

/*excel code*/
if (isset($_GET['export_excel'])) {
    $query = "SELECT b.id, u.name as user, t.name as taxi, 
              b.pickup_location, b.drop_location, b.ride_date, b.price, b.status 
              FROM bookings b 
              JOIN users u ON b.user_id = u.id 
              JOIN taxis t ON b.taxi_id = t.id";
    $result = $conn->query($query);
    
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    $headers = ['Booking ID', 'User', 'Taxi', 'Pickup', 'Drop', 'Date', 'Price', 'Status'];
    exportToCSV($data, 'bookings_export_' . date('Y-m-d'), $headers);
}
/*/excel*/


/* ==============================
   UPDATE BOOKING STATUS
============================== */
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    $allowed = ['approve','reject','complete'];

    if (in_array($action, $allowed)) {
        // Get booking details
        $get = $conn->prepare("SELECT taxi_id, status FROM bookings WHERE id=?");
        $get->bind_param("i", $id);
        $get->execute();
        $result = $get->get_result();
        $booking = $result->fetch_assoc();

        if ($booking) {
            $taxi_id = $booking['taxi_id'];

            if ($action == "approve" && $booking['status'] == "Pending") {
                $conn->query("UPDATE bookings SET status='Approved' WHERE id=$id");
                $conn->query("UPDATE taxis SET status='inactive' WHERE id=$taxi_id");
                $success = "Booking approved successfully!";
            }
            elseif ($action == "reject" && $booking['status'] == "Pending") {
                $conn->query("UPDATE bookings SET status='Rejected' WHERE id=$id");
                $success = "Booking rejected successfully!";
            }
            elseif ($action == "complete" && $booking['status'] == "Approved") {
                $conn->query("UPDATE bookings SET status='Completed' WHERE id=$id");
                $conn->query("UPDATE taxis SET status='active' WHERE id=$taxi_id");
                $success = "Booking completed successfully!";
            }
        }
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// PAGINATION SETTINGS
$records_per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Build base query for counting total records
$count_query = "SELECT COUNT(*) as total 
                FROM bookings b
                JOIN users u ON b.user_id = u.id
                JOIN taxis t ON b.taxi_id = t.id";

// Build base query for fetching records
$query = "SELECT b.*, u.name AS user_name, u.email, u.phone, t.name AS taxi_name 
          FROM bookings b
          JOIN users u ON b.user_id = u.id
          JOIN taxis t ON b.taxi_id = t.id";

$where = [];
$params = [];
$types = "";

if($status_filter) {
    $where[] = "b.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}
if($date_filter) {
    $where[] = "DATE(b.ride_date) = ?";
    $params[] = $date_filter;
    $types .= "s";
}
if($search) {
    $where[] = "(u.name LIKE ? OR t.name LIKE ? OR b.pickup_location LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

$where_clause = "";
if(!empty($where)) {
    $where_clause = " WHERE " . implode(" AND ", $where);
    $count_query .= $where_clause;
    $query .= $where_clause;
}

// Get total records for pagination
$stmt = $conn->prepare($count_query);
if(!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total_records = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Add ordering and pagination to main query
$query .= " ORDER BY b.id DESC LIMIT ? OFFSET ?";
$params[] = $records_per_page;
$params[] = $offset;
$types .= "ii";

// Execute main query
$stmt = $conn->prepare($query);
if(!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$bookings = $stmt->get_result();

// Get statistics
$stats = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status='Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status='Approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status='Completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status='Rejected' THEN 1 ELSE 0 END) as rejected,
        SUM(CASE WHEN status='Completed' THEN price ELSE 0 END) as revenue
    FROM bookings
")->fetch_assoc();
?>

<!-- Export Buttons - NO LIBRARIES NEEDED -->
<div class="btn-group">
    <a href="../export/excel.php?export_csv=1&type=bookings" class="btn btn-success">
        <i class="fas fa-file-csv me-2"></i>Export CSV (Excel)
    </a>
    <a href="../export/pdf.php?export_bookings_pdf=1" class="btn btn-danger" target="_blank">
        <i class="fas fa-file-pdf me-2"></i>View PDF Report
    </a>
</div>

<div class="container-fluid px-0">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-2">Booking Management</h4>
            <p class="text-muted mb-0">Manage and track all ride bookings</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="window.print()">
                <i class="fas fa-print me-2"></i>Print Report
            </button>
        </div>
    </div>

    <!-- Success Message -->
    <?php if(isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?= $success ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-xl-2 col-md-4">
            <div class="card border-0 shadow-sm bg-primary bg-opacity-10">
                <div class="card-body text-center">
                    <h3 class="fw-bold text-primary mb-2"><?= $stats['total'] ?></h3>
                    <p class="text-muted mb-0">Total Bookings</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4">
            <div class="card border-0 shadow-sm bg-warning bg-opacity-10">
                <div class="card-body text-center">
                    <h3 class="fw-bold text-warning mb-2"><?= $stats['pending'] ?></h3>
                    <p class="text-muted mb-0">Pending</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4">
            <div class="card border-0 shadow-sm bg-success bg-opacity-10">
                <div class="card-body text-center">
                    <h3 class="fw-bold text-success mb-2"><?= $stats['approved'] ?></h3>
                    <p class="text-muted mb-0">Approved</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4">
            <div class="card border-0 shadow-sm bg-info bg-opacity-10">
                <div class="card-body text-center">
                    <h3 class="fw-bold text-info mb-2"><?= $stats['completed'] ?></h3>
                    <p class="text-muted mb-0">Completed</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4">
            <div class="card border-0 shadow-sm bg-danger bg-opacity-10">
                <div class="card-body text-center">
                    <h3 class="fw-bold text-danger mb-2"><?= $stats['rejected'] ?></h3>
                    <p class="text-muted mb-0">Rejected</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4">
            <div class="card border-0 shadow-sm bg-dark bg-opacity-10">
                <div class="card-body text-center">
                    <h3 class="fw-bold text-dark mb-2">₹<?= number_format($stats['revenue'] ?? 0) ?></h3>
                    <p class="text-muted mb-0">Revenue</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="Pending" <?= $status_filter == 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Approved" <?= $status_filter == 'Approved' ? 'selected' : '' ?>>Approved</option>
                        <option value="Completed" <?= $status_filter == 'Completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="Rejected" <?= $status_filter == 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Date</label>
                    <input type="date" name="date" class="form-control" value="<?= $date_filter ?>">
                </div>
                
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Search</label>
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search user, taxi, location..." value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <a href="bookings.php" class="btn btn-light w-100">
                        <i class="fas fa-redo-alt me-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Bookings Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="bg-light">
                        <tr>
                            <th>ID</th>
                            <th>User Details</th>
                            <th>Taxi</th>
                            <th>Route</th>
                            <th>Date & Time</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($bookings->num_rows > 0): ?>
                            <?php while($row = $bookings->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold">#<?= $row['id'] ?></span>
                                </td>
                                
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle bg-primary bg-opacity-10 me-2">
                                            <span class="text-primary"><?= strtoupper(substr($row['user_name'], 0, 1)) ?></span>
                                        </div>
                                        <div>
                                            <div class="fw-semibold"><?= htmlspecialchars($row['user_name']) ?></div>
                                            <small class="text-muted"><?= $row['email'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                
                                <td>
                                    <span class="badge bg-info bg-opacity-10 text-info px-3 py-2">
                                        <i class="fas fa-taxi me-1"></i>
                                        <?= htmlspecialchars($row['taxi_name']) ?>
                                    </span>
                                </td>
                                
                                <td>
                                    <div class="small">
                                        <i class="fas fa-map-marker-alt text-danger me-1"></i>
                                        <?= htmlspecialchars($row['pickup_location']) ?><br>
                                        <i class="fas fa-flag-checkered text-success me-1"></i>
                                        <?= htmlspecialchars($row['drop_location']) ?>
                                    </div>
                                </td>
                                
                                <td>
                                    <div class="fw-semibold"><?= date('d M Y', strtotime($row['ride_date'])) ?></div>
                                    <small class="text-muted"><?= date('h:i A', strtotime($row['ride_time'])) ?></small>
                                </td>
                                
                                <td>
                                    <span class="fw-bold text-primary">₹<?= number_format($row['price'], 2) ?></span>
                                </td>
                                
                                <td>
                                    <?php
                                    $status_colors = [
                                        'Pending' => ['warning', 'fa-clock'],
                                        'Approved' => ['success', 'fa-check-circle'],
                                        'Completed' => ['info', 'fa-flag-checkered'],
                                        'Rejected' => ['danger', 'fa-times-circle']
                                    ];
                                    $color = $status_colors[$row['status']][0] ?? 'secondary';
                                    $icon = $status_colors[$row['status']][1] ?? 'fa-circle';
                                    ?>
                                    <span class="badge bg-<?= $color ?> bg-opacity-10 text-<?= $color ?> px-3 py-2">
                                        <i class="fas <?= $icon ?> me-1"></i>
                                        <?= $row['status'] ?>
                                    </span>
                                </td>
                                
                                <td>
                                    <div class="btn-group">
                                        <?php if($row['status'] == "Pending"): ?>
                                            <a href="?id=<?= $row['id'] ?>&action=approve&status=<?= $status_filter ?>&date=<?= $date_filter ?>&search=<?= urlencode($search) ?>&page=<?= $page ?>" 
                                               class="btn btn-sm btn-success" 
                                               onclick="return confirm('Approve this booking?')"
                                               title="Approve">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="?id=<?= $row['id'] ?>&action=reject&status=<?= $status_filter ?>&date=<?= $date_filter ?>&search=<?= urlencode($search) ?>&page=<?= $page ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Reject this booking?')"
                                               title="Reject">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php elseif($row['status'] == "Approved"): ?>
                                            <a href="?id=<?= $row['id'] ?>&action=complete&status=<?= $status_filter ?>&date=<?= $date_filter ?>&search=<?= urlencode($search) ?>&page=<?= $page ?>" 
                                               class="btn btn-sm btn-info"
                                               onclick="return confirm('Mark booking as completed?')"
                                               title="Complete">
                                                <i class="fas fa-flag-checkered"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <button class="btn btn-sm btn-outline-secondary" 
                                                onclick="viewDetails(<?= htmlspecialchars(json_encode($row)) ?>)"
                                                title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="fas fa-calendar-times fa-3x mb-3 opacity-50"></i>
                                        <p class="mb-0">No bookings found</p>
                                        <small>Try adjusting your filters</small>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION CONTROLS -->
            <?php if($total_pages > 1): ?>
            <div class="d-flex justify-content-between align-items-center mt-4">
                <div class="text-muted">
                    Showing <?= ($offset + 1) ?> to <?= min($offset + $records_per_page, $total_records) ?> of <?= $total_records ?> entries
                </div>
                
                <nav aria-label="Page navigation">
                    <ul class="pagination mb-0">
                        <!-- Previous Page -->
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page-1 ?>&status=<?= $status_filter ?>&date=<?= $date_filter ?>&search=<?= urlencode($search) ?>" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        
                        <!-- Page Numbers -->
                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        if($start_page > 1) {
                            echo '<li class="page-item"><a class="page-link" href="?page=1&status='.$status_filter.'&date='.$date_filter.'&search='.urlencode($search).'">1</a></li>';
                            if($start_page > 2) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                        }
                        
                        for($i = $start_page; $i <= $end_page; $i++) {
                            ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&status=<?= $status_filter ?>&date=<?= $date_filter ?>&search=<?= urlencode($search) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                            <?php
                        }
                        
                        if($end_page < $total_pages) {
                            if($end_page < $total_pages - 1) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                            echo '<li class="page-item"><a class="page-link" href="?page='.$total_pages.'&status='.$status_filter.'&date='.$date_filter.'&search='.urlencode($search).'">'.$total_pages.'</a></li>';
                        }
                        ?>
                        
                        <!-- Next Page -->
                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page+1 ?>&status=<?= $status_filter ?>&date=<?= $date_filter ?>&search=<?= urlencode($search) ?>" aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    </ul>
                </nav>
                
                <div class="text-muted">
                    Page <?= $page ?> of <?= $total_pages ?>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
    </div>
</div>

<!-- Booking Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Booking Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modalDetails">
                <!-- Details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
}

.btn-group .btn {
    padding: 0.4rem 0.8rem;
}

.table > :not(caption) > * > * {
    padding: 1rem 0.75rem;
}

/* Pagination Styles */
.pagination {
    gap: 5px;
}

.page-link {
    border-radius: 8px !important;
    color: #1e293b;
    border: 1px solid #e2e8f0;
    padding: 0.5rem 1rem;
    font-weight: 500;
}

.page-link:hover {
    background-color: #f1f5f9;
    color: #1e293b;
    border-color: #cbd5e1;
}

.page-item.active .page-link {
    background-color: #3b82f6;
    border-color: #3b82f6;
    color: white;
}

.page-item.disabled .page-link {
    background-color: #f8fafc;
    color: #94a3b8;
    border-color: #e2e8f0;
}
</style>

<script>
function viewDetails(booking) {
    const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
    const details = document.getElementById('modalDetails');
    
    details.innerHTML = `
        <div class="mb-3">
            <h6 class="fw-bold">Booking ID: #${booking.id}</h6>
        </div>
        <table class="table table-sm">
            <tr>
                <th>User:</th>
                <td>${booking.user_name}</td>
            </tr>
            <tr>
                <th>Email:</th>
                <td>${booking.email}</td>
            </tr>
            <tr>
                <th>Phone:</th>
                <td>${booking.phone || 'N/A'}</td>
            </tr>
            <tr>
                <th>Taxi:</th>
                <td>${booking.taxi_name}</td>
            </tr>
            <tr>
                <th>Pickup:</th>
                <td>${booking.pickup_location}</td>
            </tr>
            <tr>
                <th>Drop:</th>
                <td>${booking.drop_location}</td>
            </tr>
            <tr>
                <th>Date:</th>
                <td>${new Date(booking.ride_date).toLocaleDateString()}</td>
            </tr>
            <tr>
                <th>Time:</th>
                <td>${booking.ride_time}</td>
            </tr>
            <tr>
                <th>Price:</th>
                <td>₹${parseFloat(booking.price).toFixed(2)}</td>
            </tr>
            <tr>
                <th>Status:</th>
                <td><span class="badge bg-${booking.status === 'Pending' ? 'warning' : 
                                          booking.status === 'Approved' ? 'success' :
                                          booking.status === 'Completed' ? 'info' : 'danger'}">
                    ${booking.status}
                </span></td>
            </tr>
        </table>
    `;
    
    modal.show();
}

function exportToExcel() {
    // Implement Excel export
    window.location.href = 'export-bookings.php?' + window.location.search.substring(1);
}
</script>

<?php include("includes/footer.php"); ?>