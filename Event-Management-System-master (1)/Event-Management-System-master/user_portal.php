<?php
	include_once("header.php");
	include('Database/connect.php');
	include("session.php");
	
	// Check if user is logged in
	if(!isset($_SESSION['user_id'])) {
		header("Location: login.php");
		exit();
	}
	
	$user_id = $_SESSION['user_id'];
	$user_email = $_SESSION['email'];
	
	// Get user's bookings
	$bookings_query = "SELECT b.*, et.name as event_type_name, v.name as venue_name, p.name as package_name 
		FROM booking b 
		LEFT JOIN event_types et ON b.event_type_id = et.id 
		LEFT JOIN venues v ON b.venue_id = v.id 
		LEFT JOIN packages p ON b.package_id = p.id 
		WHERE b.email = '$user_email' 
		ORDER BY b.created_at DESC";
	$bookings_result = mysqli_query($con, $bookings_query);
	
	// Get booking services for each booking
	$booking_services = array();
	while($booking = mysqli_fetch_assoc($bookings_result)) {
		$services_query = "SELECT s.name, bs.quantity, bs.price 
			FROM booking_services bs 
			JOIN services s ON bs.service_id = s.id 
			WHERE bs.booking_id = '{$booking['id']}'";
		$services_result = mysqli_query($con, $services_query);
		$services = array();
		while($service = mysqli_fetch_assoc($services_result)) {
			$services[] = $service;
		}
		$booking['services'] = $services;
		$booking_services[] = $booking;
	}
	
	// Handle booking cancellation
	if(isset($_POST['cancel_booking'])) {
		$booking_id = mysqli_real_escape_string($con, $_POST['booking_id']);
		$query = "UPDATE booking SET booking_status = 'cancelled', updated_at = NOW() WHERE id = '$booking_id' AND email = '$user_email'";
		
		if(mysqli_query($con, $query)) {
			$success_message = "Booking cancelled successfully!";
		} else {
			$error_message = "Error cancelling booking: " . mysqli_error($con);
		}
		
		// Refresh the page to show updated data
		header("Location: user_portal.php");
		exit();
	}
?>

<style>
.user-dashboard {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 40px 0;
    margin-bottom: 30px;
}

.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.stat-card {
    background: rgba(255,255,255,0.1);
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    backdrop-filter: blur(10px);
}

.stat-number {
    font-size: 2.5em;
    font-weight: bold;
    display: block;
}

.stat-label {
    font-size: 0.9em;
    opacity: 0.9;
}

.booking-card {
    background: white;
    border-radius: 10px;
    padding: 25px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    border-left: 5px solid #007bff;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.booking-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.booking-card.pending {
    border-left-color: #ffc107;
}

.booking-card.confirmed {
    border-left-color: #28a745;
}

.booking-card.in_progress {
    border-left-color: #17a2b8;
}

.booking-card.completed {
    border-left-color: #6f42c1;
}

.booking-card.cancelled {
    border-left-color: #dc3545;
}

.status-badge {
    padding: 8px 15px;
    border-radius: 25px;
    font-size: 0.9em;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-confirmed {
    background: #d4edda;
    color: #155724;
}

.status-in_progress {
    background: #d1ecf1;
    color: #0c5460;
}

.status-completed {
    background: #e2e3f5;
    color: #383d41;
}

.status-cancelled {
    background: #f8d7da;
    color: #721c24;
}

.booking-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f8f9fa;
}

.booking-id {
    font-size: 1.5em;
    font-weight: bold;
    color: #007bff;
}

.booking-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.detail-item {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    border-left: 4px solid #007bff;
}

.detail-label {
    font-weight: bold;
    color: #495057;
    font-size: 0.9em;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 5px;
}

.detail-value {
    color: #212529;
    font-size: 1.1em;
}

.services-section {
    background: #e9ecef;
    padding: 20px;
    border-radius: 8px;
    margin: 20px 0;
}

.service-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #dee2e6;
}

.service-item:last-child {
    border-bottom: none;
}

.pricing-summary {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    padding: 20px;
    border-radius: 10px;
    margin: 20px 0;
}

.pricing-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    padding: 5px 0;
}

.pricing-total {
    border-top: 2px solid rgba(255,255,255,0.3);
    padding-top: 15px;
    font-weight: bold;
    font-size: 1.2em;
}

.booking-actions {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 2px solid #f8f9fa;
}

.btn-cancel {
    background: #dc3545;
    border-color: #dc3545;
    color: white;
}

.btn-cancel:hover {
    background: #c82333;
    border-color: #bd2130;
    color: white;
}

.message {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: bold;
}

.message.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.message.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #6c757d;
}

.empty-state i {
    font-size: 4em;
    margin-bottom: 20px;
    opacity: 0.5;
}

.quick-actions {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.action-btn {
    background: #007bff;
    color: white;
    padding: 15px 25px;
    border-radius: 8px;
    text-decoration: none;
    display: inline-block;
    margin: 5px;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.action-btn:hover {
    background: #0056b3;
    color: white;
    text-decoration: none;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,123,255,0.3);
}

.action-btn.secondary {
    background: #6c757d;
}

.action-btn.secondary:hover {
    background: #545b62;
}
</style>

<!-- User Dashboard Header -->
<div class="user-dashboard">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1><i class="fa fa-user-circle"></i> Welcome Back!</h1>
                <p class="mb-0">Manage your event bookings and view your booking history</p>
            </div>
            <div class="col-md-4 text-right">
                <a href="logout.php" class="btn btn-light">
                    <i class="fa fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
        
        <!-- Dashboard Stats -->
        <div class="dashboard-stats">
            <?php
            $total_bookings = count($booking_services);
            $pending_bookings = count(array_filter($booking_services, function($b) { return $b['booking_status'] == 'pending'; }));
            $confirmed_bookings = count(array_filter($booking_services, function($b) { return $b['booking_status'] == 'confirmed'; }));
            $total_spent = array_sum(array_column($booking_services, 'total_amount'));
            ?>
            <div class="stat-card">
                <span class="stat-number"><?php echo $total_bookings; ?></span>
                <span class="stat-label">Total Bookings</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?php echo $pending_bookings; ?></span>
                <span class="stat-label">Pending</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?php echo $confirmed_bookings; ?></span>
                <span class="stat-label">Confirmed</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?php echo isset($total_spent) ? format_inr($total_spent, 0) : format_inr(0); ?></span>
                <span class="stat-label">Total Spent</span>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <?php if(isset($success_message)): ?>
        <div class="message success">
            <i class="fa fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($error_message)): ?>
        <div class="message error">
            <i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>
    
    <!-- Quick Actions -->
    <div class="quick-actions">
        <h4><i class="fa fa-bolt"></i> Quick Actions</h4>
        <a href="index.php" class="action-btn">
            <i class="fa fa-plus"></i> New Booking
        </a>
        <a href="contact.php" class="action-btn secondary">
            <i class="fa fa-envelope"></i> Contact Support
        </a>
        <a href="gallery.php" class="action-btn secondary">
            <i class="fa fa-images"></i> View Gallery
        </a>
    </div>
    
    <!-- Bookings List -->
    <h3><i class="fa fa-calendar-check"></i> Your Bookings</h3>
    
    <?php if(empty($booking_services)): ?>
        <div class="empty-state">
            <i class="fa fa-calendar-times"></i>
            <h4>No bookings found</h4>
            <p>You haven't made any bookings yet. Start planning your perfect event!</p>
            <a href="index.php" class="action-btn">
                <i class="fa fa-plus"></i> Make Your First Booking
            </a>
        </div>
    <?php else: ?>
        <?php foreach($booking_services as $booking): ?>
            <div class="booking-card <?php echo $booking['booking_status']; ?>">
                <div class="booking-header">
                    <div>
                        <span class="booking-id">Booking #<?php echo $booking['id']; ?></span>
                        <h5 class="mb-0"><?php echo htmlspecialchars($booking['thm_nm']); ?></h5>
                    </div>
                    <span class="status-badge status-<?php echo $booking['booking_status']; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $booking['booking_status'])); ?>
                    </span>
                </div>
                
                <div class="booking-details">
                    <div class="detail-item">
                        <div class="detail-label">Event Type</div>
                        <div class="detail-value"><?php echo htmlspecialchars($booking['event_type_name'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Venue</div>
                        <div class="detail-value"><?php echo htmlspecialchars($booking['venue_name'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Event Dates</div>
                        <div class="detail-value">
                            <?php echo date('M d, Y', strtotime($booking['start_date'])); ?> - 
                            <?php echo date('M d, Y', strtotime($booking['end_date'])); ?>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Guest Count</div>
                        <div class="detail-value"><?php echo $booking['guest_count']; ?> persons</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Package</div>
                        <div class="detail-value"><?php echo htmlspecialchars($booking['package_name'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Booked On</div>
                        <div class="detail-value"><?php echo date('M d, Y H:i', strtotime($booking['created_at'])); ?></div>
                    </div>
                </div>
                
                <?php if(!empty($booking['services'])): ?>
                    <div class="services-section">
                        <h6><i class="fa fa-cogs"></i> Additional Services</h6>
                        <?php foreach($booking['services'] as $service): ?>
                            <div class="service-item">
                                <span><?php echo htmlspecialchars($service['name']); ?></span>
                                <span class="badge badge-primary"><?php echo format_inr($service['price'], 2); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <div class="pricing-summary">
                    <h6><i class="fa fa-calculator"></i> Pricing Summary</h6>
                    <div class="pricing-item">
                        <span>Base Price:</span>
                        <span><?php echo format_inr($booking['price'], 2); ?></span>
                    </div>
                    <?php if($booking['discount_amount'] > 0): ?>
                        <div class="pricing-item">
                            <span>Discount (<?php echo htmlspecialchars($booking['coupon_code']); ?>):</span>
                            <span>-<?php echo format_inr($booking['discount_amount'], 2); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="pricing-item pricing-total">
                        <span>Total Amount:</span>
                        <span><?php echo format_inr($booking['total_amount'], 2); ?></span>
                    </div>
                    <div class="pricing-item">
                        <span>Advance Paid:</span>
                        <span><?php echo format_inr($booking['advance_paid'], 2); ?></span>
                    </div>
                    <div class="pricing-item">
                        <span>Remaining:</span>
                        <span><?php echo format_inr($booking['remaining_amount'], 2); ?></span>
                    </div>
                </div>
                
                <?php if($booking['special_requests']): ?>
                    <div class="services-section">
                        <h6><i class="fa fa-comment"></i> Special Requests</h6>
                        <p><?php echo nl2br(htmlspecialchars($booking['special_requests'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="booking-actions">
                    <?php if($booking['booking_status'] == 'pending' || $booking['booking_status'] == 'confirmed'): ?>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                            <button type="submit" name="cancel_booking" class="btn btn-cancel" 
                                    onclick="return confirm('Are you sure you want to cancel this booking? This action cannot be undone.')">
                                <i class="fa fa-times"></i> Cancel Booking
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if($booking['theme']): ?>
                        <div class="mt-3">
                            <strong>Selected Theme:</strong><br>
                            <img src="images/<?php echo $booking['theme']; ?>" 
                                 alt="Theme" class="img-thumbnail" style="max-width: 200px; max-height: 150px;">
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Add smooth animations
    $('.booking-card').hide().each(function(index) {
        $(this).delay(index * 100).fadeIn(500);
    });
    
    // Add hover effects
    $('.booking-card').hover(
        function() { $(this).addClass('shadow-lg'); },
        function() { $(this).removeClass('shadow-lg'); }
    );
    
    // Add click animation to buttons
    $('.action-btn, .btn').click(function() {
        $(this).addClass('btn-pressed');
        setTimeout(() => {
            $(this).removeClass('btn-pressed');
        }, 200);
    });
});

// Add CSS for button press effect
$('<style>')
    .prop('type', 'text/css')
    .html(`
        .btn-pressed {
            transform: scale(0.95) !important;
            transition: transform 0.1s ease;
        }
    `)
    .appendTo('head');
</script>

<?php include_once("footer.php"); ?>
