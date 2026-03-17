<?php
require_once '../config/db.php';

// Simple CSV export (NO LIBRARIES NEEDED!)
function exportToCSV($data, $filename, $headers) {
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel to handle special characters
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Add headers
    fputcsv($output, $headers);
    
    // Add data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

// Handle export requests
if (isset($_GET['export_csv'])) {
    $type = $_GET['type'] ?? 'bookings';
    
    if ($type == 'bookings') {
        // Fetch all bookings with details
        $query = "SELECT 
                    b.id as 'Booking ID',
                    u.name as 'Customer Name',
                    u.email as 'Customer Email',
                    u.phone as 'Customer Phone',
                    t.name as 'Taxi Name',
                    b.pickup_location as 'Pickup Location',
                    b.drop_location as 'Drop Location',
                    b.ride_date as 'Ride Date',
                    b.ride_time as 'Ride Time',
                    b.price as 'Price (₹)',
                    b.status as 'Status',
                    b.created_at as 'Booking Date'
                  FROM bookings b
                  JOIN users u ON b.user_id = u.id
                  JOIN taxis t ON b.taxi_id = t.id
                  ORDER BY b.id DESC";
        
        $result = $conn->query($query);
        
        if (!$result) {
            die("Query failed: " . $conn->error);
        }
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
        // Get headers from first row
        $headers = !empty($data) ? array_keys($data[0]) : [];
        
        // Generate filename with timestamp
        $filename = 'bookings_export_' . date('Y-m-d_H-i-s');
        
        // Export to CSV
        exportToCSV($data, $filename, $headers);
    }
}

// For backward compatibility - if someone clicks old Excel link
if (isset($_GET['export_bookings'])) {
    header("Location: excel.php?export_csv=1&type=bookings");
    exit;
}
?>