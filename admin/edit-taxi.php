<?php
session_start();
include('../config/db.php');
include('includes/header.php');
include('includes/sidebar.php');

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$id = $_GET['id'];

$query = mysqli_query($conn, "SELECT * FROM taxis WHERE id='$id'");
$row = mysqli_fetch_assoc($query);

if (isset($_POST['update_taxi'])) {

    $name = $_POST['name'];
    $price = $_POST['price_per_km'];
    $rent_type = $_POST['rent_type'];
    $description = $_POST['description'];

    mysqli_query($conn, "UPDATE taxis SET
        name='$name',
        price_per_km='$price',
        rent_type='$rent_type',
        description='$description'
        WHERE id='$id'
    ");

    echo "<script>window.location='taxis.php';</script>";
}
?>

<div class="container mt-4">
    <div class="card shadow p-4">
        <h4>Edit Taxi</h4>

        <form method="POST">
            <div class="mb-3">
                <label>Taxi Name</label>
                <input type="text" name="name" class="form-control"
                       value="<?php echo $row['name']; ?>" required>
            </div>

            <div class="mb-3">
                <label>Price Per Km</label>
                <input type="number" name="price_per_km" class="form-control"
                       value="<?php echo $row['price_per_km']; ?>" required>
            </div>

            <div class="mb-3">
                <label>Rent Type</label>
                <input type="text" name="rent_type" class="form-control"
                       value="<?php echo $row['rent_type']; ?>" required>
            </div>

            <div class="mb-3">
                <label>Description</label>
                <textarea name="description" class="form-control"><?php echo $row['description']; ?></textarea>
            </div>

            <button type="submit" name="update_taxi" class="btn btn-success">
                Update Taxi
            </button>

            <a href="taxis.php" class="btn btn-secondary">Back</a>
        </form>
    </div>
</div>

<?php include('includes/footer.php'); ?>