<?php
ob_start();
session_start();
require_once 'config/db.php';
include 'include/header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['toast_message'] = "Please login to view your bookings";
    $_SESSION['toast_type'] = "info";
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* ===== PAGINATION SETUP ===== */
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 5; // Show 5 bookings per page
$offset = ($page - 1) * $records_per_page;

/* Filter */
$filter = $_GET['filter'] ?? 'All';
$allowed_filters = ['All','Pending','Approved','Completed','Rejected'];
if (!in_array($filter, $allowed_filters)) {
    $filter = 'All';
}

/* Cancel Booking */
if (isset($_GET['cancel'])) {
    $id = intval($_GET['cancel']);

    $stmt = $conn->prepare("
        UPDATE bookings 
        SET status='Rejected' 
        WHERE id=? AND user_id=? AND status='Pending'
    ");
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();

    echo "<script>window.location='my-bookings.php';</script>";
    exit();
}

/* ===== STATS ===== */
$stats = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        IFNULL(SUM(price),0) as total_amount,
        COUNT(CASE WHEN status='Pending' THEN 1 END) as pending,
        COUNT(CASE WHEN status='Approved' THEN 1 END) as approved,
        COUNT(CASE WHEN status='Completed' THEN 1 END) as completed,
        COUNT(CASE WHEN status='Rejected' THEN 1 END) as rejected
    FROM bookings
    WHERE user_id=?
");
$stats->bind_param("i", $user_id);
$stats->execute();
$data = $stats->get_result()->fetch_assoc();

/* ===== GET TOTAL RECORDS FOR PAGINATION ===== */
if ($filter == "All") {
    $count_query = "SELECT COUNT(*) as total FROM bookings WHERE user_id = $user_id";
} else {
    $count_query = "SELECT COUNT(*) as total FROM bookings WHERE user_id = $user_id AND status = '$filter'";
}
$count_result = $conn->query($count_query);
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

/* ===== FETCH BOOKINGS WITH PAGINATION ===== */
if ($filter == "All") {
    $query = $conn->prepare("
        SELECT b.*, t.name AS taxi_name
        FROM bookings b
        LEFT JOIN taxis t ON b.taxi_id = t.id
        WHERE b.user_id=?
        ORDER BY b.id DESC
        LIMIT ?, ?
    ");
    $query->bind_param("iii", $user_id, $offset, $records_per_page);
} else {
    $query = $conn->prepare("
        SELECT b.*, t.name AS taxi_name
        FROM bookings b
        LEFT JOIN taxis t ON b.taxi_id = t.id
        WHERE b.user_id=? AND b.status=?
        ORDER BY b.id DESC
        LIMIT ?, ?
    ");
    $query->bind_param("isii", $user_id, $filter, $offset, $records_per_page);
}

$query->execute();
$result = $query->get_result();
?>

<section class="py-5">
<div class="container">

<h2 class="text-center mb-4">My Bookings</h2>

<!-- SUMMARY CARDS -->
<div class="row text-center mb-4">
    <div class="col-md-2">
        <a href="?filter=All" class="text-decoration-none">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Total</h6>
                    <h4><?= $data['total']; ?></h4>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-2">
        <a href="?filter=Pending" class="text-decoration-none">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Pending</h6>
                    <h4 class="text-warning"><?= $data['pending']; ?></h4>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-2">
        <a href="?filter=Approved" class="text-decoration-none">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Approved</h6>
                    <h4 class="text-success"><?= $data['approved']; ?></h4>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-2">
        <a href="?filter=Completed" class="text-decoration-none">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Completed</h6>
                    <h4 class="text-primary"><?= $data['completed']; ?></h4>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-2">
        <a href="?filter=Rejected" class="text-decoration-none">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Rejected</h6>
                    <h4 class="text-danger"><?= $data['rejected']; ?></h4>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-2">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Total Spent</h6>
                <h5 class="text-dark">₹<?= $data['total_amount']; ?></h5>
            </div>
        </div>
    </div>
</div>

<!-- Filter Dropdown -->
<div class="row mb-4">
    <div class="col-md-4">
        <select class="form-select" onchange="window.location='?filter='+this.value">
            <option value="All" <?= $filter == 'All' ? 'selected' : '' ?>>All Bookings</option>
            <option value="Pending" <?= $filter == 'Pending' ? 'selected' : '' ?>>Pending</option>
            <option value="Approved" <?= $filter == 'Approved' ? 'selected' : '' ?>>Approved</option>
            <option value="Completed" <?= $filter == 'Completed' ? 'selected' : '' ?>>Completed</option>
            <option value="Rejected" <?= $filter == 'Rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
    </div>
    <div class="col-md-8 text-end">
        <p>Showing <?= $result->num_rows ?> of <?= $total_records ?> bookings</p>
    </div>
</div>

<!-- TABLE -->
<div class="card shadow">
<div class="card-body">
<div class="table-responsive">

<table class="table table-bordered table-hover text-center align-middle">
<thead class="table-dark">
<tr>
    <th>ID</th>
    <th>Taxi</th>
    <th>Pickup</th>
    <th>Drop</th>
    <th>Date</th>
    <th>Time</th>
    <th>Price</th>
    <th>Status</th>
    <th>Action</th>
</tr>
</thead>

<tbody>

<?php if ($result->num_rows > 0): ?>
<?php while ($row = $result->fetch_assoc()):
$status = $row['status'] ?? 'Pending';
?>

<tr>
    <td>#<?= $row['id']; ?></td>
    <td><?= htmlspecialchars($row['taxi_name'] ?? 'Taxi Removed'); ?></td>
    <td><?= htmlspecialchars($row['pickup_location']); ?></td>
    <td><?= htmlspecialchars($row['drop_location']); ?></td>
    <td><?= date('d M Y', strtotime($row['ride_date'])); ?></td>
    <td><?= date('h:i A', strtotime($row['ride_time'])); ?></td>
    <td>₹<?= number_format($row['price'], 2); ?></td>

    <td>
        <?php
        $badge = [
            "Pending" => "warning text-dark",
            "Approved" => "success",
            "Completed" => "primary",
            "Rejected" => "danger"
        ];
        ?>
        <span class='badge bg-<?= $badge[$status] ?> px-3 py-2'><?= $status ?></span>
    </td>

    <td>
        <?php if($row['status'] == "Pending"): ?>
            <a href="?cancel=<?= $row['id']; ?>&filter=<?= $filter ?>&page=<?= $page ?>" 
               class="btn btn-danger btn-sm"
               onclick="return confirm('Cancel this booking?')">
               Cancel
            </a>
            
        <?php elseif($row['status'] == "Completed"): ?>
            <!-- Invoice Button -->
            <a href="export/pdf.php?invoice=<?= $row['id'] ?>" 
               class="btn btn-sm btn-outline-danger mb-1" 
               target="_blank">
                <i class="fas fa-file-pdf me-1"></i>Invoice
            </a>
            
            <?php if(empty($row['rating'])): ?>
                <!-- Rating Form -->
                <form method="POST" action="rate.php" class="d-flex gap-2 mt-1">
                    <input type="hidden" name="booking_id" value="<?= $row['id']; ?>">
                    <select name="rating" class="form-select form-select-sm" required>
                        <option value="">Rate</option>
                        <option value="5">⭐⭐⭐⭐⭐</option>
                        <option value="4">⭐⭐⭐⭐</option>
                        <option value="3">⭐⭐⭐</option>
                        <option value="2">⭐⭐</option>
                        <option value="1">⭐</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary">
                        Submit
                    </button>
                </form>
            <?php else: ?>
                <span class="text-warning d-block mt-1">
                    <?= str_repeat("⭐", $row['rating']); ?>
                </span>
            <?php endif; ?>
            
        <?php else: ?>
            <span class="text-muted">No Action</span>
        <?php endif; ?>
    </td>
</tr>

<?php endwhile; ?>
<?php else: ?>
<tr>
    <td colspan="9">
        <div class="alert alert-info mb-0">
            No bookings found.
        </div>
    </td>
</tr>
<?php endif; ?>

</tbody>
</table>

<!-- PAGINATION SECTION -->
<?php if ($total_pages > 1): ?>
<nav aria-label="Page navigation" class="mt-4">
    <ul class="pagination justify-content-center">
        <!-- Previous Page -->
        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
            <a class="page-link" href="?filter=<?= $filter ?>&page=<?= $page-1 ?>" aria-label="Previous">
                <span aria-hidden="true">&laquo;</span>
            </a>
        </li>
        
        <!-- Page Numbers -->
        <?php for($i = 1; $i <= $total_pages; $i++): ?>
            <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                <a class="page-link" href="?filter=<?= $filter ?>&page=<?= $i ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>
        
        <!-- Next Page -->
        <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
            <a class="page-link" href="?filter=<?= $filter ?>&page=<?= $page+1 ?>" aria-label="Next">
                <span aria-hidden="true">&raquo;</span>
            </a>
        </li>
    </ul>
</nav>

<!-- Page Info -->
<div class="text-center text-muted mt-2">
    Showing page <?= $page ?> of <?= $total_pages ?> 
    (<?= $offset + 1 ?> - <?= min($offset + $records_per_page, $total_records) ?> of <?= $total_records ?> bookings)
</div>
<?php endif; ?>

</div>
</div>
</div>

</div>
</section>

<?php include 'include/footer.php'; ?>
<?php ob_end_flush(); ?>