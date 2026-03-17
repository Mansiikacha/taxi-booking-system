<?php
require_once '../config/db.php';

// Simple invoice HTML (user can print to PDF)
if (isset($_GET['invoice'])) {
    $booking_id = intval($_GET['invoice']);
    
    // Fetch booking details
    $query = $conn->prepare("
        SELECT b.*, u.name as user_name, u.email, u.phone, t.name as taxi_name 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        JOIN taxis t ON b.taxi_id = t.id 
        WHERE b.id = ?
    ");
    $query->bind_param("i", $booking_id);
    $query->execute();
    $booking = $query->get_result()->fetch_assoc();
    
    if (!$booking) {
        die("Booking not found");
    }
    
    // HTML Invoice
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Invoice #<?= $booking['id'] ?></title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 0;
                padding: 20px;
                background: #f5f5f5;
            }
            .invoice-box {
                max-width: 800px;
                margin: auto;
                padding: 30px;
                border: 1px solid #eee;
                box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
                background: white;
            }
            .header {
                text-align: center;
                margin-bottom: 30px;
                padding-bottom: 20px;
                border-bottom: 2px solid #2563eb;
            }
            .header h1 {
                color: #2563eb;
                margin: 0;
                font-size: 32px;
            }
            .header p {
                color: #666;
                margin: 5px 0 0;
            }
            .company-details {
                text-align: right;
                margin-bottom: 30px;
                color: #666;
            }
            .customer-details {
                margin-bottom: 30px;
                padding: 20px;
                background: #f8fafc;
                border-radius: 8px;
            }
            .customer-details h3 {
                margin: 0 0 10px 0;
                color: #2563eb;
            }
            .details-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 30px;
            }
            .details-table th {
                background: #2563eb;
                color: white;
                padding: 12px;
                text-align: left;
            }
            .details-table td {
                padding: 12px;
                border-bottom: 1px solid #ddd;
            }
            .details-table tr:last-child td {
                border-bottom: none;
            }
            .total {
                text-align: right;
                font-size: 24px;
                font-weight: bold;
                color: #2563eb;
                padding: 20px;
                background: #f8fafc;
                border-radius: 8px;
                margin-top: 20px;
            }
            .footer {
                text-align: center;
                margin-top: 50px;
                padding-top: 20px;
                border-top: 1px solid #ddd;
                color: #666;
                font-size: 12px;
            }
            .print-btn {
                text-align: center;
                margin: 20px 0;
            }
            .print-btn button {
                background: #2563eb;
                color: white;
                border: none;
                padding: 12px 30px;
                font-size: 16px;
                border-radius: 5px;
                cursor: pointer;
            }
            .print-btn button:hover {
                background: #1e40af;
            }
            @media print {
                .print-btn { display: none; }
                body { background: white; }
                .invoice-box { box-shadow: none; border: none; }
            }
        </style>
    </head>
    <body>
        <div class="invoice-box">
            <div class="print-btn">
                <button onclick="window.print()">🖨️ Print / Save as PDF</button>
            </div>
            
            <div class="header">
                <h1>TaxiBook</h1>
                <p>Premium Taxi Service</p>
            </div>
            
            <div class="company-details">
                <p>123 Business Park, Mumbai - 400001</p>
                <p>Tel: +91 98765 43210 | Email: support@taxibook.com</p>
            </div>
            
            <div class="customer-details">
                <h3>Invoice To:</h3>
                <p><strong><?= htmlspecialchars($booking['user_name']) ?></strong></p>
                <p>Email: <?= htmlspecialchars($booking['email']) ?></p>
                <p>Phone: <?= htmlspecialchars($booking['phone']) ?></p>
            </div>
            
            <table class="details-table">
                <tr>
                    <th>Description</th>
                    <th>Details</th>
                </tr>
                <tr>
                    <td><strong>Booking ID</strong></td>
                    <td>#<?= $booking['id'] ?></td>
                </tr>
                <tr>
                    <td><strong>Taxi</strong></td>
                    <td><?= htmlspecialchars($booking['taxi_name']) ?></td>
                </tr>
                <tr>
                    <td><strong>Pickup Location</strong></td>
                    <td><?= htmlspecialchars($booking['pickup_location']) ?></td>
                </tr>
                <tr>
                    <td><strong>Drop Location</strong></td>
                    <td><?= htmlspecialchars($booking['drop_location']) ?></td>
                </tr>
                <tr>
                    <td><strong>Ride Date & Time</strong></td>
                    <td><?= date('d M Y', strtotime($booking['ride_date'])) ?> at <?= date('h:i A', strtotime($booking['ride_time'])) ?></td>
                </tr>
                <tr>
                    <td><strong>Booking Date</strong></td>
                    <td><?= date('d M Y h:i A', strtotime($booking['created_at'])) ?></td>
                </tr>
                <tr>
                    <td><strong>Status</strong></td>
                    <td>
                        <span style="color: <?= $booking['status'] == 'Completed' ? 'green' : ($booking['status'] == 'Pending' ? 'orange' : 'red') ?>">
                            <?= $booking['status'] ?>
                        </span>
                    </td>
                </tr>
            </table>
            
            <div class="total">
                Total Amount: ₹<?= number_format($booking['price'], 2) ?>
            </div>
            
            <div class="footer">
                <p>Thank you for choosing TaxiBook!</p>
                <p>This is a computer generated invoice - no signature required.</p>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Handle bulk PDF report (simple HTML)
if (isset($_GET['export_bookings_pdf'])) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Bookings Report</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { color: #2563eb; text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background: #2563eb; color: white; padding: 10px; }
            td { padding: 8px; border-bottom: 1px solid #ddd; }
            .footer { text-align: center; margin-top: 30px; color: #666; }
            .print-btn { text-align: center; margin: 20px; }
        </style>
    </head>
    <body>
        <div class="print-btn">
            <button onclick="window.print()">🖨️ Print / Save as PDF</button>
        </div>
        
        <h1>TaxiBook - Bookings Report</h1>
        <p>Generated on: <?= date('d M Y H:i:s') ?></p>
        
        <table>
            <tr>
                <th>ID</th>
                <th>Customer</th>
                <th>Taxi</th>
                <th>Pickup</th>
                <th>Drop</th>
                <th>Date</th>
                <th>Price</th>
                <th>Status</th>
            </tr>
            <?php
            $query = "SELECT 
                        b.id, u.name as user_name, t.name as taxi_name,
                        b.pickup_location, b.drop_location, b.ride_date,
                        b.price, b.status
                      FROM bookings b
                      JOIN users u ON b.user_id = u.id
                      JOIN taxis t ON b.taxi_id = t.id
                      ORDER BY b.id DESC";
            $result = $conn->query($query);
            
            while ($row = $result->fetch_assoc()):
            ?>
            <tr>
                <td>#<?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['user_name']) ?></td>
                <td><?= htmlspecialchars($row['taxi_name']) ?></td>
                <td><?= htmlspecialchars($row['pickup_location']) ?></td>
                <td><?= htmlspecialchars($row['drop_location']) ?></td>
                <td><?= $row['ride_date'] ?></td>
                <td>₹<?= number_format($row['price'], 2) ?></td>
                <td><?= $row['status'] ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
        
        <div class="footer">
            <p>Total Bookings: <?= $result->num_rows ?></p>
            <p>Generated by TaxiBook System</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>