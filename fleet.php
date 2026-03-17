<?php
ob_start();
require_once 'include/header.php';

$taxis = $conn->query("SELECT * FROM taxis WHERE status = 'active' ORDER BY price_per_km ASC");
?>

<section class="py-5">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h6 class="text-primary text-uppercase fw-bold">Our Premium Fleet</h6>
            <h1 class="display-4 fw-bold">Choose Your Vehicle</h1>
            <p class="lead text-muted">Select from our wide range of comfortable and luxury vehicles</p>
        </div>
        
        <div class="row g-4">
            <?php while ($taxi = $taxis->fetch_assoc()): ?>
            <div class="col-md-4" data-aos="fade-up">
                <div class="card-premium">
                    <img src="admin/uploads/<?php echo htmlspecialchars($taxi['image']); ?>" 
                         class="card-img-top" style="height: 220px; object-fit: cover;" 
                         alt="<?php echo htmlspecialchars($taxi['name']); ?>"
                         onerror="this.src='img/taxi1.jpg'">
                    <div class="card-body p-4">
                        <h3 class="fw-bold mb-2"><?php echo htmlspecialchars($taxi['name']); ?></h3>
                        <p class="text-muted mb-3"><?php echo htmlspecialchars($taxi['description']); ?></p>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-muted">Starting from</span>
                                <h2 class="text-primary fw-bold mb-0">₹<?php echo $taxi['price_per_km']; ?>/km</h2>
                            </div>
                            <a href="book-ride.php?taxi=<?php echo $taxi['id']; ?>" 
                               class="btn btn-primary rounded-pill px-4">
                                Book Now <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<?php
include 'include/footer.php';
ob_end_flush();
?>