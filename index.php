
<?php
ob_start();
require_once 'include/header.php';

$featuredTaxis = $conn->query("SELECT * FROM taxis WHERE status='active' ORDER BY id DESC LIMIT 6");

$testimonials = $conn->query("
SELECT b.*, u.name as user_name
FROM bookings b
JOIN users u ON b.user_id = u.id
WHERE b.status='Completed'
ORDER BY b.id DESC LIMIT 4
");
?>

<!-- HERO SECTION -->
<section class="hero-section d-flex align-items-center" style="background: linear-gradient(135deg,#2563eb 0%,#1e40af 100%);
min-height:600px; position:relative; overflow:hidden;">

	<div class="container">
		<div class="row align-items-center">

			<div class="col-lg-6 text-white">
				<h1 class="display-3 fw-bold mb-4">
					Your <span style="color:#f59e0b;">Safe & Fast</span><br>Taxi Service
				</h1>

				<p class="lead mb-4">
					Book reliable, comfortable and affordable rides with professional drivers.
					Available 24/7 for all your travel needs.
				</p>

				<div class="d-flex gap-3">
					<a href="book-ride.php" class="btn btn-light btn-lg px-4">
						<i class="fas fa-taxi me-2"></i>Book a Ride
					</a>

					<a href="#fleet" class="btn btn-outline-light btn-lg px-4">
						<i class="fas fa-car me-2"></i>View Fleet
					</a>
				</div>
			</div>


			<!-- TAXI ANIMATION AREA -->
			<div class="col-lg-6 text-center position-relative">

				<img id="taxiImage" src="img/Taxi/edit4.png" class="img-fluid taxi-animation" style="max-height:420px;">

				<div class="taxi-shadow"></div>

			</div>

		</div>
	</div>
</section>


<!-- FEATURES -->
<section class="py-5">
	<div class="container">

		<div class="text-center mb-5">
			<h6 class="text-primary text-uppercase fw-bold">Why Choose Us</h6>
			<h2 class="display-5 fw-bold">Premium Features</h2>
		</div>

		<div class="row g-4">

			<div class="col-md-4 text-center">
				<i class="fas fa-shield-alt fa-3x text-primary mb-3"></i>
				<h4>Safe & Secure</h4>
				<p>All drivers verified and vehicles sanitized</p>
			</div>

			<div class="col-md-4 text-center">
				<i class="fas fa-clock fa-3x text-primary mb-3"></i>
				<h4>24/7 Availability</h4>
				<p>Round the clock taxi service</p>
			</div>

			<div class="col-md-4 text-center">
				<i class="fas fa-wallet fa-3x text-primary mb-3"></i>
				<h4>Best Prices</h4>
				<p>Affordable rides with no hidden charges</p>
			</div>

		</div>
	</div>
</section>


<!-- FLEET -->
<section id="fleet" class="py-5 bg-light">
	<div class="container">

		<div class="text-center mb-5">
			<h2 class="display-5 fw-bold">Choose Your Ride</h2>
		</div>

		<div class="row g-4">

			<?php while ($taxi = $featuredTaxis->fetch_assoc()): ?>

				<div class="col-md-4">

					<div class="card shadow">
						<a href="book-ride.php">
							<img src="admin/uploads/<?php echo $taxi['image']; ?>" style="height:200px; object-fit:cover;"
								class="card-img-top">

							<div class="card-body">

								<h4><?php echo $taxi['name']; ?></h4>

								<p class="text-muted">
									<?php echo substr($taxi['description'], 0, 100); ?>...
								</p>

								<h5 class="text-primary">
									₹<?php echo $taxi['price_per_km']; ?> / km
								</h5>
						</a>
						<a href="book-ride.php?taxi=<?php echo $taxi['id']; ?>" class="btn btn-primary mt-2"
							style=color:white;>
							Book Now
						</a>

					</div>
				</div>

			</div>

		<?php endwhile; ?>

	</div>
	</div>
</section>



<style>
	.card a {
		text-decoration: none;
		color: inherit;
	}

	/* TAXI FALL ANIMATION */

	.taxi-animation {
		animation: taxiFall 2s ease;
		position: relative;
		z-index: 2;
	}

	@keyframes taxiFall {

		0% {
			transform: translateY(-350px) scale(0.8);
			opacity: 0;
		}

		60% {
			transform: translateY(30px) scale(1.05);
		}

		80% {
			transform: translateY(-10px);
		}

		100% {
			transform: translateY(0);
			opacity: 1;
		}

	}


	/* SHADOW */

	.taxi-shadow {
		width: 200px;
		height: 20px;
		background: rgba(0, 0, 0, 0.25);
		border-radius: 50%;
		filter: blur(6px);
		margin: auto;
		margin-top: -10px;
		animation: shadowMove 2s ease;
	}

	@keyframes shadowMove {

		0% {
			transform: scale(0.3);
			opacity: 0;
		}

		100% {
			transform: scale(1);
			opacity: 0.4;
		}

	}
</style>



<script>

	/* TAXI CHANGE EVERY 3 SECONDS */

	let taxis = [
		"img/Taxi/edit4.png",
		"img/Taxi/edit3.png",
		"img/Taxi/edit2.png"
	];

	let index = 0;

	setInterval(function () {

		let taxi = document.getElementById("taxiImage");

		index++;

		if (index >= taxis.length) {
			index = 0;
		}

		taxi.style.animation = "none";
		taxi.offsetHeight;

		taxi.src = taxis[index];
		taxi.style.animation = "taxiFall 2s ease";

	}, 3000);

</script>



<?php
include 'include/footer.php';
ob_end_flush();
?>
```