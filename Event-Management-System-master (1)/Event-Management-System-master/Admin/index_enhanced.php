<?php
	include_once("header.php");
	include("../Database/connect.php");
	include_once("session.php");
?>

<style>
.dashboard-stats {
    margin-bottom: 30px;
}

.stat-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-card h3 {
    margin: 0;
    font-size: 2.5em;
    font-weight: bold;
}

.stat-card p {
    margin: 5px 0 0 0;
    font-size: 1.1em;
    opacity: 0.9;
}

.stat-card.success {
    background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
}

.stat-card.warning {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
}

.stat-card.info {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
}

.quick-actions {
    margin-bottom: 30px;
}

.action-btn {
    background: #fff;
    border: 2px solid #007bff;
    color: #007bff;
    padding: 15px 20px;
    border-radius: 8px;
    text-decoration: none;
    display: inline-block;
    margin: 5px;
    transition: all 0.3s ease;
    min-width: 200px;
    text-align: center;
}

.action-btn:hover {
    background: #007bff;
    color: white;
    text-decoration: none;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,123,255,0.3);
}

.recent-bookings {
    background: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.booking-item {
    border-left: 4px solid #007bff;
    padding: 15px;
    margin-bottom: 15px;
    background: #f8f9fa;
    border-radius: 5px;
}

.booking-item.pending {
    border-left-color: #ffc107;
}

.booking-item.confirmed {
    border-left-color: #28a745;
}

.booking-item.completed {
    border-left-color: #17a2b8;
}

.status-badge {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 0.8em;
    font-weight: bold;
    text-transform: uppercase;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-confirmed {
    background: #d4edda;
    color: #155724;
}

.status-completed {
    background: #d1ecf1;
    color: #0c5460;
}

.management-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 30px;
}

.management-card {
    background: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    text-align: center;
}

.management-card h4 {
    color: #007bff;
    margin-bottom: 15px;
}

.management-card .btn {
    margin: 5px;
}
</style>

<!-- Dashboard Stats -->
<div class="dashboard-stats">
    <div class="container">
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card success">
                    <h3 id="total-bookings">0</h3>
                    <p>Total Bookings</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card warning">
                    <h3 id="pending-bookings">0</h3>
                    <p>Pending Bookings</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card info">
                    <h3 id="total-revenue">$0</h3>
                    <p>Total Revenue</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <h3 id="monthly-bookings">0</h3>
                    <p>This Month</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Welcome Message -->
<div class="w3-agile-text">
    <div class="container"> 
        <?php
            @session_start();
            if(isset($_SESSION['admin'])) {
                $adm=$_SESSION['admin'];
                echo "<h2 align='center'>Welcome Back, ".$adm."!</h2>";
                echo "<p align='center' style='color: #666;'>Manage your event bookings and system settings from this dashboard.</p>";
            } 
        ?>
    </div>
</div>

<!-- Quick Actions -->
<div class="quick-actions">
    <div class="container">
        <h3 class="w3ltitle">Quick Actions</h3>
        <div class="text-center">
            <a href="view_order.php" class="action-btn">
                <i class="fa fa-list"></i> View All Bookings
            </a>
            <a href="manage_venues.php" class="action-btn">
                <i class="fa fa-building"></i> Manage Venues
            </a>
            <a href="manage_packages.php" class="action-btn">
                <i class="fa fa-box"></i> Manage Packages
            </a>
            <a href="manage_services.php" class="action-btn">
                <i class="fa fa-cogs"></i> Manage Services
            </a>
            <a href="manage_coupons.php" class="action-btn">
                <i class="fa fa-ticket"></i> Manage Coupons
            </a>
            <a href="reports.php" class="action-btn">
                <i class="fa fa-chart-bar"></i> View Reports
            </a>
        </div>
    </div>
</div>

<!-- Recent Bookings -->
<div class="recent-bookings">
    <div class="container">
        <h3 class="w3ltitle">Recent Bookings</h3>
        <div id="recent-bookings-list">
            <!-- Recent bookings will be loaded here via AJAX -->
        </div>
    </div>
</div>

<!-- Management Grid -->
<div class="management-grid">
    <div class="container">
        <h3 class="w3ltitle">System Management</h3>
        <div class="row">
            <div class="col-md-4">
                <div class="management-card">
                    <h4><i class="fa fa-heart"></i> Wedding Events</h4>
                    <p>Manage wedding themes and decorations</p>
                    <a href="add_wed.php" class="btn btn-primary">Add Wedding</a>
                    <a href="wed_disp.php" class="btn btn-secondary">View All</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="management-card">
                    <h4><i class="fa fa-gift"></i> Birthday Parties</h4>
                    <p>Manage birthday party themes and services</p>
                    <a href="add_birthd.php" class="btn btn-primary">Add Birthday</a>
                    <a href="birthd_disp.php" class="btn btn-secondary">View All</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="management-card">
                    <h4><i class="fa fa-glass"></i> Anniversary</h4>
                    <p>Manage anniversary celebration packages</p>
                    <a href="add_anni.php" class="btn btn-primary">Add Anniversary</a>
                    <a href="anni_disp.php" class="btn btn-secondary">View All</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="management-card">
                    <h4><i class="fa fa-music"></i> Other Events</h4>
                    <p>Manage corporate and other event types</p>
                    <a href="add_other.php" class="btn btn-primary">Add Event</a>
                    <a href="other_disp.php" class="btn btn-secondary">View All</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="management-card">
                    <h4><i class="fa fa-comments"></i> Feedback</h4>
                    <p>View and manage customer feedback</p>
                    <a href="view_feedback.php" class="btn btn-primary">View Feedback</a>
                    <a href="delete_feedback.php" class="btn btn-secondary">Manage</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="management-card">
                    <h4><i class="fa fa-chart-line"></i> Analytics</h4>
                    <p>View booking statistics and reports</p>
                    <a href="analytics.php" class="btn btn-primary">View Analytics</a>
                    <a href="export_data.php" class="btn btn-secondary">Export Data</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Load dashboard statistics
    loadDashboardStats();
    
    // Load recent bookings
    loadRecentBookings();
    
    // Refresh data every 30 seconds
    setInterval(function() {
        loadDashboardStats();
        loadRecentBookings();
    }, 30000);
});

function loadDashboardStats() {
    $.ajax({
        url: '../ajax_handlers.php',
        type: 'POST',
        data: {action: 'get_booking_statistics'},
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                $('#total-bookings').text(response.data.total_bookings);
                $('#pending-bookings').text(response.data.pending_bookings);
                $('#total-revenue').text('$' + parseFloat(response.data.total_revenue).toLocaleString());
                $('#monthly-bookings').text(response.data.monthly_bookings);
            }
        },
        error: function() {
            console.log('Error loading dashboard statistics');
        }
    });
}

function loadRecentBookings() {
    $.ajax({
        url: '../ajax_handlers.php',
        type: 'POST',
        data: {action: 'get_recent_bookings'},
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                displayRecentBookings(response.data);
            }
        },
        error: function() {
            $('#recent-bookings-list').html('<p>Error loading recent bookings</p>');
        }
    });
}

function displayRecentBookings(bookings) {
    var html = '';
    if(bookings.length === 0) {
        html = '<p>No recent bookings found.</p>';
    } else {
        bookings.forEach(function(booking) {
            var statusClass = 'booking-item ' + booking.booking_status;
            var statusBadge = 'status-' + booking.booking_status;
            
            html += '<div class="' + statusClass + '">';
            html += '<div class="row">';
            html += '<div class="col-md-8">';
            html += '<h5>' + booking.nm + '</h5>';
            html += '<p><strong>Event:</strong> ' + booking.thm_nm + '</p>';
            html += '<p><strong>Date:</strong> ' + booking.start_date + ' to ' + booking.end_date + '</p>';
            html += '<p><strong>Amount:</strong> $' + parseFloat(booking.total_amount).toLocaleString() + '</p>';
            html += '</div>';
            html += '<div class="col-md-4 text-right">';
            html += '<span class="status-badge ' + statusBadge + '">' + booking.booking_status + '</span><br><br>';
            html += '<a href="booking_details.php?id=' + booking.id + '" class="btn btn-sm btn-primary">View Details</a>';
            html += '</div>';
            html += '</div>';
            html += '</div>';
        });
    }
    $('#recent-bookings-list').html(html);
}

function updateBookingStatus(bookingId, status) {
    if(confirm('Are you sure you want to update this booking status?')) {
        $.ajax({
            url: '../ajax_handlers.php',
            type: 'POST',
            data: {
                action: 'update_booking_status',
                booking_id: bookingId,
                status: status
            },
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    alert('Booking status updated successfully!');
                    loadRecentBookings();
                    loadDashboardStats();
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('Error updating booking status');
            }
        });
    }
}
</script>

<?php include_once("footer.php"); ?>
