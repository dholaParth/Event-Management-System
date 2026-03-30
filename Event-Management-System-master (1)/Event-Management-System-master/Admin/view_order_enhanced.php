<?php
include_once('../Database/connect.php');
include_once('session.php');

// Handle Delete
if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($con, $_GET['delete']);
    mysqli_query($con, "DELETE FROM event_bookings WHERE id = '$id'");
    echo "<script>alert('Booking deleted successfully'); window.location='view_order_enhanced.php';</script>";
}

// Fetch Bookings
$sql = "SELECT * FROM event_bookings ORDER BY created_at DESC";
$result = mysqli_query($con, $sql);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Manage Bookings - Admin</title>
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
                <h1 class="page-title">Manage Bookings</h1>
                <div class="user-profile">
                    <span>Admin User</span>
                    <div class="user-avatar">A</div>
                </div>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Event Type</th>
                                <th>Date</th>
                                <th>Venue</th>
                                <th>Guests</th>
                                <th>Total Amount</th>
                                <th>Advance</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><strong>#<?php echo $row['id']; ?></strong></td>
                                        <td>
                                            <div style="font-weight: 500;">
                                                <?php echo htmlspecialchars($row['customer_name']); ?></div>
                                            <div style="font-size: 0.8rem; color: var(--secondary-color);">
                                                <?php echo htmlspecialchars($row['phone']); ?></div>
                                        </td>
                                        <td>
                                            <span
                                                style="background: rgba(79, 70, 229, 0.1); color: var(--primary-color); padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                                                <?php echo ucfirst($row['event_type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo date('d M Y', strtotime($row['event_start_date'])); ?>
                                        </td>
                                        <td><?php echo ucwords(str_replace('_', ' ', $row['venue'])); ?></td>
                                        <td><?php echo $row['guest_count']; ?></td>
                                        <td style="font-weight: 600;">₹<?php echo number_format($row['total_amount']); ?></td>
                                        <td style="color: var(--success-color);">
                                            ₹<?php echo number_format($row['advance_amount']); ?>
                                            (<?php echo $row['advance_percent']; ?>%)</td>
                                        <td>
                                            <div class="flex gap-2">
                                                <a href="booking_details.php?id=<?php echo $row['id']; ?>" class="btn btn-icon"
                                                    style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;"
                                                    title="View Details">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>
                                                <a href="view_order_enhanced.php?delete=<?php echo $row['id']; ?>"
                                                    class="btn btn-icon"
                                                    style="background: rgba(239, 68, 68, 0.1); color: #ef4444;"
                                                    onclick="return confirm('Are you sure?')" title="Delete">
                                                    <i class="fa-solid fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9"
                                        style="text-align: center; padding: 2rem; color: var(--secondary-color);">No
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