<?php
include('Database/connect.php');
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$id = $_GET['id'] ?? 0;
$query = "SELECT * FROM event_bookings WHERE id = '$id'";
$result = mysqli_query($con, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    die("Invoice not found.");
}

$row = mysqli_fetch_assoc($result);

// Calculations
$package_price = $row['package_price'];
$guest_count = $row['guest_count'];
$package_total = $package_price * $guest_count;
$total_amount = $row['total_amount'];
$venue_price = $total_amount - $package_total; // Deduce venue price since we didn't store it separately, or we can hardcode if we knew the prices. 
// Actually, earlier code in booking_enhanced.php: $total_amount = $venue_price + $package_total_cost;
// So Venue Price = Total - Package Total.

$advance_amount = $row['advance_amount'];
$balance_due = $total_amount - $advance_amount;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Invoice #<?php echo str_pad($row['id'], 4, '0', STR_PAD_LEFT); ?> - Classic Events</title>
    <link href="css/enhanced_ui.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f7f6;
            padding: 40px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #444;
        }

        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .invoice-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 20px;
        }

        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin: 30px 0;
        }

        .invoice-table th,
        .invoice-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .invoice-table th {
            text-align: left;
            background: #f9f9f9;
            color: #666;
            font-weight: 600;
        }

        .invoice-total {
            text-align: right;
            margin-top: 30px;
        }

        .invoice-total p {
            margin: 5px 0;
            font-size: 15px;
        }

        .invoice-total h3 {
            margin: 10px 0;
            font-size: 24px;
            color: #333;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .invoice-container {
                box-shadow: none;
                padding: 0;
                width: 100%;
                max-width: 100%;
            }

            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="invoice-container">
        <div class="invoice-header">
            <div>
                <h1 style="color: #4f46e5; margin: 0; font-size: 28px;">CLASSIC EVENTS</h1>
                <p style="margin: 10px 0; color: #666; font-size: 14px;">
                    123 Event Plaza, Main Road<br>
                    Rajkot, Gujarat - 360001<br>
                    Phone: +91 90333 36811<br>
                    Email: info@classicevents.in
                </p>
            </div>
            <div style="text-align: right;">
                <h2 style="color: #333; margin: 0 0 10px 0;">INVOICE</h2>
                <p style="margin: 0; color: #666;">
                    <strong>Invoice #:</strong>
                    INV-<?php echo date('Y') . '-' . str_pad($row['id'], 4, '0', STR_PAD_LEFT); ?><br>
                    <strong>Date:</strong> <?php echo date('d M Y'); ?><br>
                    <strong>Booking ID:</strong> #<?php echo $row['id']; ?>
                </p>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; margin-bottom: 40px;">
            <div>
                <h4
                    style="margin-bottom: 10px; color: #333; text-transform: uppercase; font-size: 12px; letter-spacing: 1px;">
                    Bill To</h4>
                <p style="margin: 0; font-size: 16px; font-weight: 600; color: #000;">
                    <?php echo htmlspecialchars($row['customer_name']); ?>
                </p>
                <p style="margin: 5px 0 0 0; color: #666;">
                    Phone: <?php echo htmlspecialchars($row['phone']); ?>
                </p>
            </div>
            <div style="text-align: right;">
                <h4
                    style="margin-bottom: 10px; color: #333; text-transform: uppercase; font-size: 12px; letter-spacing: 1px;">
                    Event Details</h4>
                <p style="margin: 0; color: #666;">
                    <strong>Type:</strong> <?php echo ucfirst($row['event_type']); ?><br>
                    <strong>Date:</strong> <?php echo date('d M Y', strtotime($row['event_start_date'])); ?><br>
                    <strong>Venue:</strong> <?php echo ucwords(str_replace('_', ' ', $row['venue'])); ?><br>
                    <strong>Guests:</strong> <?php echo $row['guest_count']; ?>
                </p>
            </div>
        </div>

        <table class="invoice-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th style="text-align: right;">Rate</th>
                    <th style="text-align: center;">Qty</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>Venue Rental</strong><br>
                        <small style="color: #888;"><?php echo ucwords(str_replace('_', ' ', $row['venue'])); ?></small>
                    </td>
                    <td style="text-align: right;">₹<?php echo number_format($venue_price); ?></td>
                    <td style="text-align: center;">1</td>
                    <td style="text-align: right;">₹<?php echo number_format($venue_price); ?></td>
                </tr>
                <tr>
                    <td>
                        <strong><?php echo ucfirst($row['package_type']); ?> Package</strong><br>
                        <small style="color: #888;">Per person charge</small>
                    </td>
                    <td style="text-align: right;">₹<?php echo number_format($package_price); ?></td>
                    <td style="text-align: center;"><?php echo $guest_count; ?></td>
                    <td style="text-align: right;">₹<?php echo number_format($package_total); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="invoice-total">
            <!-- <p>Subtotal: ₹<?php echo number_format($total_amount); ?></p> -->
            <h3 style="color: #4f46e5;">Total: ₹<?php echo number_format($total_amount); ?></h3>
            <p style="color: #10b981;">Advance Paid (<?php echo $row['advance_percent']; ?>%):
                ₹<?php echo number_format($advance_amount); ?></p>
            <h4 style="color: #ef4444; margin-top: 10px;">Balance Due: ₹<?php echo number_format($balance_due); ?></h4>
        </div>

        <div style="margin-top: 60px; border-top: 1px solid #eee; padding-top: 20px;">
            <h4 style="font-size: 14px; margin-bottom: 10px;">Terms & Conditions:</h4>
            <ul style="font-size: 13px; color: #888; padding-left: 20px; margin: 0;">
                <li style="margin-bottom: 5px;">This is a computer generated invoice and does not require a physical
                    signature.</li>
                <li style="margin-bottom: 5px;">Balance amount must be paid 2 days before the event.</li>
                <li style="margin-bottom: 5px;">Advance payment is non-refundable in case of cancellation within 7 days
                    of event.</li>
            </ul>
        </div>

        <div class="no-print"
            style="margin-top: 40px; text-align: center; display: flex; justify-content: center; gap: 15px;">
            <button onclick="window.print()" class="btn-print"
                style="background: #4f46e5; color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: 500; display: inline-flex; align-items: center; gap: 8px; transition: background 0.2s;">
                <i class="fa fa-print"></i> Print Invoice
            </button>
            <button onclick="window.close()"
                style="background: #fff; color: #444; border: 1px solid #ddd; padding: 12px 25px; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: 500; transition: background 0.2s;">
                Close
            </button>
        </div>
    </div>

</body>

</html>