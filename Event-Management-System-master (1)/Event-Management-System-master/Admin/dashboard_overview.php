<?php
include('../Database/connect.php');
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin'])) {
    header('location:login.php');
}

// Fetch Stats
$total_bookings_query = mysqli_query($con, "SELECT COUNT(*) as count FROM event_bookings");
$total_bookings = mysqli_fetch_assoc($total_bookings_query)['count'];

$total_revenue_query = mysqli_query($con, "SELECT SUM(total_amount) as total FROM event_bookings");
$total_revenue_row = mysqli_fetch_assoc($total_revenue_query);
$total_revenue = $total_revenue_row['total'] ?? 0;

// For this month
$month_revenue_query = mysqli_query($con, "SELECT SUM(total_amount) as total FROM event_bookings WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
$month_revenue_row = mysqli_fetch_assoc($month_revenue_query);
$month_revenue = $month_revenue_row['total'] ?? 0;

// Recent Bookings
$recent_query = mysqli_query($con, "SELECT * FROM event_bookings ORDER BY created_at DESC LIMIT 5");

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Admin Dashboard - Classic Events</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/admin_modern.css" rel="stylesheet">
</head>

<body>
    <div class="admin-wrapper">
        <?php include('sidebar.php'); ?>

        <div class="main-content">
            <div class="top-bar">
                <h1 class="page-title">Dashboard Overview</h1>
                <div class="user-profile">
                    <span>Admin User</span>
                    <div class="user-avatar">A</div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="row"
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                <div class="card stat-card">
                    <div class="stat-details">
                        <h3><?php echo $total_bookings; ?></h3>
                        <p>Total Bookings</p>
                    </div>
                    <div class="stat-icon blue"><i class="fa-solid fa-calendar-check"></i></div>
                </div>
                <div class="card stat-card">
                    <div class="stat-details">
                        <h3>₹<?php echo number_format($month_revenue); ?></h3>
                        <p>Revenue (Month)</p>
                    </div>
                    <div class="stat-icon green"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                </div>
                <div class="card stat-card">
                    <div class="stat-details">
                        <h3>₹<?php echo number_format($total_revenue); ?></h3>
                        <p>Total Revenue</p>
                    </div>
                    <div class="stat-icon purple"><i class="fa-solid fa-chart-line"></i></div>
                </div>
                <div class="card stat-card">
                    <div class="stat-details">
                        <h3><?php echo date('M Y'); ?></h3>
                        <p>Current Period</p>
                    </div>
                    <div class="stat-icon orange"><i class="fa-regular fa-clock"></i></div>
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="card">
                <div class="flex items-center justify-between mb-4">
                    <h3 style="font-size: 1.25rem; font-weight: 700; margin: 0;">Recent Bookings</h3>
                    <a href="view_order_enhanced.php" class="btn btn-primary btn-sm">View All</a>
                </div>
                <div class="table-container">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Event</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($recent_query) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($recent_query)): ?>
                                    <tr>
                                        <td>#<?php echo $row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                        <td><?php echo ucfirst($row['event_type']); ?></td>
                                        <td><?php echo date('d M Y', strtotime($row['event_start_date'])); ?></td>
                                        <td>₹<?php echo number_format($row['total_amount']); ?></td>
                                        <td>
                                            <a href="booking_details.php?id=<?php echo $row['id']; ?>" class="btn btn-icon"
                                                style="color: var(--primary-color); background: rgba(79, 70, 229, 0.1);">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: var(--secondary-color);">No recent
                                        bookings found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>

</html>