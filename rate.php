<?php
require 'config/db.php';

$booking_id = $_POST['booking_id'];
$rating = $_POST['rating'];

$stmt = $conn->prepare("UPDATE bookings SET rating=? WHERE id=?");
$stmt->bind_param("ii", $rating, $booking_id);
$stmt->execute();

header("Location: my-bookings.php");
exit();