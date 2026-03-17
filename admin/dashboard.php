<?php
include("../config/db.php");
include("includes/header.php");
include("includes/sidebar.php");

// Get counts with single queries
$stats = [];

// Total users
$user_result = $conn->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = $user_result->fetch_assoc()['count'];

// Total taxis
$taxi_result = $conn->query("SELECT COUNT(*) as count FROM taxis");
$stats['total_taxis'] = $taxi_result->fetch_assoc()['count'];

// Total bookings and revenue
$booking_result = $conn->query("
    SELECT 
        COUNT(*) as total_bookings,
        SUM(CASE WHEN status='Completed' THEN price ELSE 0 END) as total_revenue,
        SUM(CASE WHEN status='Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status='Approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status='Completed' THEN 1 ELSE 0 END) as completed
    FROM bookings
");
$booking_stats = $booking_result->fetch_assoc();

// Monthly data for charts
$monthly_data = $conn->query("
    SELECT 
        DATE_FORMAT(ride_date, '%Y-%m') as month,
        COUNT(*) as bookings,
        SUM(CASE WHEN status='Completed' THEN price ELSE 0 END) as revenue
    FROM bookings
    WHERE ride_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(ride_date, '%Y-%m')
    ORDER BY month ASC
");

$months = [];
$bookings = [];
$revenues = [];

while($row = $monthly_data->fetch_assoc()) {
    $months[] = date('M Y', strtotime($row['month'] . '-01'));
    $bookings[] = $row['bookings'];
    $revenues[] = $row['revenue'];
}

// Recent bookings
$recent_bookings = $conn->query("
    SELECT b.*, u.name as user_name, t.name as taxi_name 
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.id
    LEFT JOIN taxis t ON b.taxi_id = t.id
    ORDER BY b.id DESC
    LIMIT 5
");
?>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 bg-primary bg-opacity-10 p-3 rounded-3">
                        <i class="fas fa-users fa-2x text-primary"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-1">Total Users</h6>
                        <h3 class="mb-0 fw-bold"><?= number_format($stats['total_users']) ?></h3>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="badge bg-success bg-opacity-10 text-success">+12%</span>
                    <span class="text-muted ms-2">vs last month</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 bg-success bg-opacity-10 p-3 rounded-3">
                        <i class="fas fa-taxi fa-2x text-success"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-1">Total Taxis</h6>
                        <h3 class="mb-0 fw-bold"><?= number_format($stats['total_taxis']) ?></h3>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="badge bg-primary bg-opacity-10 text-primary">Active Fleet</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 bg-warning bg-opacity-10 p-3 rounded-3">
                        <i class="fas fa-calendar-check fa-2x text-warning"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-1">Total Bookings</h6>
                        <h3 class="mb-0 fw-bold"><?= number_format($booking_stats['total_bookings']) ?></h3>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="badge bg-warning bg-opacity-10 text-warning">Pending: <?= $booking_stats['pending'] ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 bg-info bg-opacity-10 p-3 rounded-3">
                        <i class="fas fa-rupee-sign fa-2x text-info"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-1">Total Revenue</h6>
                        <h3 class="mb-0 fw-bold">₹<?= number_format($booking_stats['total_revenue'] ?? 0, 2) ?></h3>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="badge bg-success bg-opacity-10 text-success">Completed: <?= $booking_stats['completed'] ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0">Booking Overview</h5>
                <p class="text-muted small">Last 6 months performance</p>
            </div>
            <div class="card-body">
                <canvas id="bookingChart" height="100"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0">Booking Status</h5>
                <p class="text-muted small">Current distribution</p>
            </div>
            <div class="card-body d-flex align-items-center">
                <canvas id="statusChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Bookings Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
        <div>
            <h5 class="fw-bold mb-0">Recent Bookings</h5>
            <p class="text-muted small">Latest 5 booking records</p>
        </div>
        <a href="bookings.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>#ID</th>
                        <th>User</th>
                        <th>Taxi</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($recent_bookings->num_rows > 0): ?>
                        <?php while($row = $recent_bookings->fetch_assoc()): ?>
                        <tr>
                            <td><span class="fw-bold">#<?= $row['id'] ?></span></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-secondary bg-opacity-10 rounded-circle p-2 me-2">
                                        <i class="fas fa-user fa-sm text-secondary"></i>
                                    </div>
                                    <?= htmlspecialchars($row['user_name'] ?? 'N/A') ?>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($row['taxi_name'] ?? 'N/A') ?></td>
                            <td><?= date('d M Y', strtotime($row['ride_date'])) ?></td>
                            <td><span class="fw-bold">₹<?= number_format($row['price'], 2) ?></span></td>
                            <td>
                                <?php
                                $status_class = [
                                    'Pending' => 'warning',
                                    'Approved' => 'success',
                                    'Completed' => 'info',
                                    'Rejected' => 'danger'
                                ];
                                $class = $status_class[$row['status']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?= $class ?> bg-opacity-10 text-<?= $class ?> px-3 py-2">
                                    <?= $row['status'] ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="fas fa-inbox fa-2x mb-2"></i>
                                <p>No recent bookings found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Booking Chart
    new Chart(document.getElementById('bookingChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode($months) ?>,
            datasets: [{
                label: 'Bookings',
                data: <?= json_encode($bookings) ?>,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        display: false
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
    
    // Status Chart
    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: ['Pending', 'Approved', 'Completed'],
            datasets: [{
                data: [<?= $booking_stats['pending'] ?>, <?= $booking_stats['approved'] ?>, <?= $booking_stats['completed'] ?>],
                backgroundColor: ['#f59e0b', '#10b981', '#3b82f6'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
</script>

<?php include("includes/footer.php"); ?>