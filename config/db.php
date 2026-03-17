<?php
// Define constants only if they're not already defined
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_NAME')) define('DB_NAME', 'taxi_booking');

// Create connection with error reporting
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// Site configuration - define only if not already defined
if (!defined('SITE_NAME')) define('SITE_NAME', 'TaxiBook');
if (!defined('SITE_URL')) define('SITE_URL', 'http://localhost/ATLANTA');
if (!defined('ADMIN_EMAIL')) define('ADMIN_EMAIL', 'admin@taxibook.com');
if (!defined('CONTACT_NUMBER')) define('CONTACT_NUMBER', '+91 98765 43210');

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error reporting (turn off in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>