<?php
include('../config/db.php');

$id = intval($_GET['id']);
$stmt = $conn->prepare("DELETE FROM taxis WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();

header("Location: taxis.php");
?>  