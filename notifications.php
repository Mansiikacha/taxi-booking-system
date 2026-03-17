<?php
ob_start();
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

include 'include/header.php';

$user_id = $_SESSION['user_id'];

// Mark notifications as read
$conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $user_id");

// Fetch notifications
$notifications = $conn->query("SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC");
?>

<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold">Notifications</h2>
                    <span class="badge bg-primary"><?= $notifications->num_rows ?> Total</span>
                </div>

                <?php if ($notifications->num_rows > 0): ?>
                    <div class="card border-0 shadow-sm">
                        <div class="list-group list-group-flush">
                            <?php while ($notif = $notifications->fetch_assoc()): ?>
                                <div class="list-group-item d-flex align-items-center p-4">
                                    <div class="me-3">
                                        <div class="bg-<?= $notif['type'] == 'welcome' ? 'success' : 'primary' ?> bg-opacity-10 p-3 rounded-circle">
                                            <i class="fas fa-<?= $notif['type'] == 'welcome' ? 'heart' : 'info' ?> text-<?= $notif['type'] == 'welcome' ? 'success' : 'primary' ?>"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <p class="mb-1"><?= htmlspecialchars($notif['message']) ?></p>
                                        <small class="text-muted"><?= date('d M Y, h:i A', strtotime($notif['created_at'])) ?></small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                        <h5>No Notifications</h5>
                        <p class="text-muted">You're all caught up!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include 'include/footer.php'; ?>
<?php ob_end_flush(); ?>