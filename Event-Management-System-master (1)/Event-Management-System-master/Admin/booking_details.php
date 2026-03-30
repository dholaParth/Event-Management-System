<?php
include_once('../Database/connect.php');
include_once('session.php');

if (!isset($_GET['id'])) {
    echo "<script>window.location='view_order_enhanced.php';</script>";
    exit;
}

$id = mysqli_real_escape_string($con, $_GET['id']);
$sql = "SELECT * FROM event_bookings WHERE id = '$id'";
$result = mysqli_query($con, $sql);
$booking = mysqli_fetch_assoc($result);

if (!$booking) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Booking not found!</div></div>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Booking Details - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/admin_modern.css" rel="stylesheet">
    <!-- Keep Bootstrap for grid system if needed, or use custom grid -->
    <!-- Using a lightweight approach or relying on admin_modern.css -->
    <style>
        /* Custom overrides for this page */
        .details-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        @media (max-width: 768px) {
            .details-grid {
                grid-template-columns: 1fr;
            }
        }

        .info-group {
            margin-bottom: 1.5rem;
        }

        .info-label {
            color: var(--secondary-color);
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .info-value {
            color: var(--heading-color);
            font-weight: 600;
            font-size: 1.1rem;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.875rem;
            font-weight: 500;
        }

        /* PRINT STYLES */
        .print-header {
            display: none;
        }

        @media print {
            @page {
                size: A4;
                margin: 15mm;
            }

            body {
                background: #fff;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            /* Hide Admin UI */
            .sidebar,
            .top-bar,
            .btn,
            .user-profile,
            nav,
            aside {
                display: none !important;
            }

            .admin-wrapper {
                grid-template-columns: 1fr !important;
                display: block !important;
            }

            .main-content {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            /* Show Print Header */
            .print-header {
                display: block !important;
                text-align: center;
                margin-bottom: 3rem;
                border-bottom: 2px solid #eee;
                padding-bottom: 1rem;
            }

            .print-header h1 {
                font-size: 2rem;
                color: #333;
                margin-bottom: 0.5rem;
                text-transform: uppercase;
                letter-spacing: 2px;
            }

            .print-header p {
                color: #666;
                margin: 0;
            }

            /* Layout Adjustments */
            .details-grid {
                display: block;
                /* Linear layout for print is often safer */
            }

            .card {
                border: 1px solid #ddd;
                box-shadow: none;
                break-inside: avoid;
                /* Prevent splitting across pages */
                margin-bottom: 1.5rem;
                background: #fff;
            }

            .page-title {
                display: none;
            }

            /* Typography */
            body,
            .info-value {
                color: #000 !important;
            }

            .info-label {
                color: #555 !important;
            }
        }
    </style>
</head>

<body>
    <div class="admin-wrapper">
        <?php include('sidebar.php'); ?>

        <div class="main-content">
            <div class="top-bar">
                <div class="flex items-center gap-2">
                    <a href="view_order_enhanced.php" class="btn btn-icon"
                        style="background: #fff; border: 1px solid var(--border-color);">
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>
                    <h1 class="page-title">Booking Details #<?php echo $booking['id']; ?></h1>
                </div>
                <div class="user-profile">
                    <span>Admin User</span>
                    <div class="user-avatar">A</div>
                </div>
            </div>

            <!-- Print Header -->
            <div class="print-header">
                <h1>Classic Events</h1>
                <p>Invoice / Booking Confirmation</p>
                <div style="margin-top: 1rem; font-size: 0.9rem;">
                    <strong>Date:</strong> <?php echo date('d M Y'); ?> &bull;
                    <strong>Booking ID:</strong> #<?php echo $booking['id']; ?>
                </div>
            </div>

            <div class="details-grid">
                <!-- Left Column: Booking Info -->
                <div class="card">
                    <h3
                        style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem;">
                        Event Information</h3>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <div class="info-group">
                            <div class="info-label">Event Type</div>
                            <div class="info-value"><?php echo ucfirst($booking['event_type']); ?></div>
                        </div>
                        <div class="info-group">
                            <div class="info-label">Venue</div>
                            <div class="info-value"><?php echo ucwords(str_replace('_', ' ', $booking['venue'])); ?>
                            </div>
                        </div>
                        <div class="info-group">
                            <div class="info-label">Start Date</div>
                            <div class="info-value"><i class="fa-regular fa-calendar me-2"></i>
                                <?php echo date('d M Y', strtotime($booking['event_start_date'])); ?></div>
                        </div>
                        <div class="info-group">
                            <div class="info-label">End Date</div>
                            <div class="info-value"><i class="fa-regular fa-calendar me-2"></i>
                                <?php echo date('d M Y', strtotime($booking['event_end_date'])); ?></div>
                        </div>
                        <div class="info-group">
                            <div class="info-label">Guest Count</div>
                            <div class="info-value"><i class="fa-solid fa-users me-2"></i>
                                <?php echo $booking['guest_count']; ?> Guests</div>
                        </div>
                        <div class="info-group">
                            <div class="info-label">Seating</div>
                            <div class="info-value"><?php echo ucfirst($booking['seating_type']); ?></div>
                        </div>
                    </div>

                    <h4 style="margin-top: 2rem; margin-bottom: 1rem; color: var(--heading-color);">Package &
                        Requirements</h4>
                    <div style="background: #f8fafc; padding: 1.5rem; border-radius: 8px;">
                        <div class="info-group">
                            <div class="info-label">Package Selected</div>
                            <div class="info-value" style="color: var(--primary-color);">
                                <?php echo ucfirst($booking['package_type']); ?>
                                <span
                                    style="font-size: 0.9rem; color: var(--secondary-color);">(₹<?php echo $booking['package_price']; ?>/head)</span>
                            </div>
                        </div>
                        <div class="info-group" style="margin-bottom: 0;">
                            <div class="info-label">Additional Requirements</div>
                            <div class="info-value" style="font-weight: 400;">
                                <?php echo $booking['requirements'] ? $booking['requirements'] : 'None'; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Customer & Payment -->
                <div>
                    <div class="card">
                        <h3 style="margin-bottom: 1.5rem;">Customer</h3>
                        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                            <div
                                style="width: 50px; height: 50px; background: #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: var(--secondary-color);">
                                <i class="fa-regular fa-user"></i>
                            </div>
                            <div>
                                <div style="font-weight: 700; font-size: 1.1rem;">
                                    <?php echo htmlspecialchars($booking['customer_name']); ?>
                                </div>
                                <div style="color: var(--secondary-color);"><i class="fa-solid fa-phone"
                                        style="font-size: 0.8rem;"></i>
                                    <?php echo htmlspecialchars($booking['phone']); ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="card" style="background: #fff; border: 1px solid var(--border-color);">
                        <h3 style="margin-bottom: 1.5rem;">Payment Summary</h3>

                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.75rem;">
                            <span style="color: var(--secondary-color);">Total Amount</span>
                            <span
                                style="font-weight: 600;">₹<?php echo number_format($booking['total_amount']); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.75rem;">
                            <span style="color: var(--secondary-color);">Advance Paid
                                (<?php echo $booking['advance_percent']; ?>%)</span>
                            <span style="font-weight: 600; color: var(--success-color);">-
                                ₹<?php echo number_format($booking['advance_amount']); ?></span>
                        </div>

                        <div style="border-top: 1px solid var(--border-color); margin: 1rem 0;"></div>

                        <div style="display: flex; justify-content: space-between; margin-bottom: 1.5rem;">
                            <span style="font-weight: 700;">Balance Due</span>
                            <span
                                style="font-weight: 700; color: var(--danger-color); font-size: 1.25rem;">₹<?php echo number_format($booking['total_amount'] - $booking['advance_amount']); ?></span>
                        </div>

                        <button class="btn btn-primary" style="width: 100%;" onclick="window.print()">
                            <i class="fa-solid fa-print" style="margin-right: 8px;"></i> Print Invoice
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>