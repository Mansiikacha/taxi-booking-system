<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id']) && isset($_GET['status'])) {

   $stmt = $conn->prepare("UPDATE taxis SET status=? WHERE id=?");
$stmt->bind_param("si", $status, $id);
$stmt->execute();
    header("Location: taxis.php");
    exit();
}
?>