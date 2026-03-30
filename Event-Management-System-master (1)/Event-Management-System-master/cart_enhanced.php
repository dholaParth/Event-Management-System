<?php
	include('Database/connect.php');
	include('session.php');		
	include("header.php");
	
	// Get event types for dropdown
	$event_types_query = mysqli_query($con, "SELECT * FROM event_types WHERE id IS NOT NULL");
	$event_types = array();
	while($row = mysqli_fetch_assoc($event_types_query)) {
		$event_types[] = $row;
	}
	
	// Get venues for dropdown
	$venues_query = mysqli_query($con, "SELECT * FROM venues WHERE is_active = 1");
	$venues = array();
	while($row = mysqli_fetch_assoc($venues_query)) {
		$venues[] = $row;
	}
	
	// Get packages for dropdown
	$packages_query = mysqli_query($con, "SELECT * FROM packages WHERE is_active = 1");
	$packages = array();
	while($row = mysqli_fetch_assoc($packages_query)) {
		$packages[] = $row;
	}
	
	// Get services for add-ons
	$services_query = mysqli_query($con, "SELECT * FROM services WHERE is_active = 1 ORDER BY category");
	$services = array();
	while($row = mysqli_fetch_assoc($services_query)) {
		$services[] = $row;
	}
	
	// Get temp theme data
	$q = mysqli_query($con, "select * from temp");
	$temp_data = array();
	while($f = mysqli_fetch_row($q)) {
		$temp_data = array(
			'id' => $f[0],
			'image' => $f[1],
			'name' => $f[2],
			'price' => $f[3]
		);
	}
	
	$errors = array();
	$success_message = "";
	
	if(isset($_POST['submit'])) {
		// Get form data
		$name = mysqli_real_escape_string($con, $_POST['nm']);
		$email = mysqli_real_escape_string($con, $_POST['email']);
		$mobile = mysqli_real_escape_string($con, $_POST['mo']);
		$start_date = mysqli_real_escape_string($con, $_POST['start_date']);
		$end_date = mysqli_real_escape_string($con, $_POST['end_date']);
		$event_type_id = mysqli_real_escape_string($con, $_POST['event_type']);
		$venue_id = mysqli_real_escape_string($con, $_POST['venue']);
		$guest_count = mysqli_real_escape_string($con, $_POST['guest_count']);
		$package_id = mysqli_real_escape_string($con, $_POST['package']);
		$selected_services = isset($_POST['services']) ? $_POST['services'] : array();
		$coupon_code = mysqli_real_escape_string($con, $_POST['coupon_code']);
		$special_requests = mysqli_real_escape_string($con, $_POST['special_requests']);
		
		// Validation
		if(empty($name) || !preg_match("/^[a-zA-Z\s]{2,50}$/", $name)) {
			$errors[] = "Please enter a valid name (2-50 characters, letters only)";
		}
		
		if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$errors[] = "Please enter a valid email address";
		}
		
		if(empty($mobile) || !preg_match("/^[7-9][0-9]{9}$/", $mobile)) {
			$errors[] = "Please enter a valid 10-digit mobile number starting with 7, 8, or 9";
		}
		
		if(empty($start_date)) {
			$errors[] = "Please select an event start date";
		}
		
		if(empty($end_date)) {
			$errors[] = "Please select an event end date";
		}
		
		if(empty($event_type_id)) {
			$errors[] = "Please select an event type";
		}
		
		if(empty($venue_id)) {
			$errors[] = "Please select a venue";
		}
		
		if(empty($guest_count) || $guest_count < 1) {
			$errors[] = "Please enter a valid guest count";
		}
		
		if(empty($package_id)) {
			$errors[] = "Please select a package";
		}
		
		// Date validation
		if(!empty($start_date) && !empty($end_date)) {
			$start = new DateTime($start_date);
			$end = new DateTime($end_date);
			$today = new DateTime();
			
			if($start < $today) {
				$errors[] = "Event start date cannot be in the past";
			}
			
			if($end < $start) {
				$errors[] = "Event end date cannot be before start date";
			}
			
			$diff = $end->diff($start)->days;
			if($diff > 30) {
				$errors[] = "Event duration cannot exceed 30 days";
			}
		}
		
		// Check venue capacity
		if(!empty($venue_id) && !empty($guest_count)) {
			$venue_check = mysqli_query($con, "SELECT capacity FROM venues WHERE id = '$venue_id'");
			$venue_data = mysqli_fetch_assoc($venue_check);
			if($guest_count > $venue_data['capacity']) {
				$errors[] = "Guest count exceeds venue capacity (" . $venue_data['capacity'] . " persons)";
			}
		}
		
		// Check venue availability
		if(!empty($venue_id) && !empty($start_date) && !empty($end_date)) {
			$availability_check = mysqli_query($con, "SELECT id FROM booking WHERE venue_id = '$venue_id' AND booking_status IN ('confirmed', 'pending') AND ((start_date <= '$start_date' AND end_date >= '$start_date') OR (start_date <= '$end_date' AND end_date >= '$end_date') OR (start_date >= '$start_date' AND end_date <= '$end_date'))");
			if(mysqli_num_rows($availability_check) > 0) {
				$errors[] = "Selected venue is not available for the chosen dates";
			}
		}
		
		// Validate coupon if provided
		$discount_amount = 0;
		if(!empty($coupon_code)) {
			$coupon_check = mysqli_query($con, "SELECT * FROM coupons WHERE code = '$coupon_code' AND is_active = 1 AND expiry_date >= CURDATE() AND (usage_limit IS NULL OR used_count < usage_limit)");
			if(mysqli_num_rows($coupon_check) == 0) {
				$errors[] = "Invalid or expired coupon code";
			} else {
				$coupon_data = mysqli_fetch_assoc($coupon_check);
			}
		}
		
		// Calculate pricing
		$base_price = $temp_data['price'];
		$venue_cost = 0;
		$package_cost = 0;
		$services_cost = 0;
		
		// Get venue cost
		$venue_query = mysqli_query($con, "SELECT rental_cost FROM venues WHERE id = '$venue_id'");
		$venue_data = mysqli_fetch_assoc($venue_query);
		$venue_cost = $venue_data['rental_cost'];
		
		// Get package cost
		$package_query = mysqli_query($con, "SELECT base_price FROM packages WHERE id = '$package_id'");
		$package_data = mysqli_fetch_assoc($package_query);
		$package_cost = $package_data['base_price'];
		
		// Calculate services cost
		if(!empty($selected_services)) {
			foreach($selected_services as $service_id) {
				$service_query = mysqli_query($con, "SELECT min_price FROM services WHERE id = '$service_id'");
				$service_data = mysqli_fetch_assoc($service_query);
				$services_cost += $service_data['min_price'];
			}
		}
		
		// Calculate total
		$total_amount = $base_price + $venue_cost + $package_cost + $services_cost;
		
		// Apply coupon discount
		if(!empty($coupon_code) && isset($coupon_data)) {
			if($coupon_data['discount_type'] == 'percentage') {
				$discount_amount = ($total_amount * $coupon_data['discount_value']) / 100;
				if(!empty($coupon_data['max_discount']) && $discount_amount > $coupon_data['max_discount']) {
					$discount_amount = $coupon_data['max_discount'];
				}
			} else {
				$discount_amount = $coupon_data['discount_value'];
			}
			
			if($total_amount < $coupon_data['min_amount']) {
				$errors[] = "Minimum amount required for this coupon: $" . $coupon_data['min_amount'];
			}
		}
		
		$final_amount = $total_amount - $discount_amount;
		$advance_paid = $final_amount * 0.3; // 30% advance
		$remaining_amount = $final_amount - $advance_paid;
		
		// If no errors, proceed with booking
		if(empty($errors)) {
			mysqli_autocommit($con, FALSE);
			
			try {
				// Insert main booking
				$booking_query = "INSERT INTO booking (nm, email, mo, theme, thm_nm, price, start_date, end_date, event_type_id, venue_id, guest_count, package_id, total_amount, discount_amount, advance_paid, remaining_amount, coupon_code, booking_status, special_requests) VALUES ('$name', '$email', '$mobile', '{$temp_data['image']}', '{$temp_data['name']}', '$base_price', '$start_date', '$end_date', '$event_type_id', '$venue_id', '$guest_count', '$package_id', '$final_amount', '$discount_amount', '$advance_paid', '$remaining_amount', '$coupon_code', 'pending', '$special_requests')";
				
				$booking_result = mysqli_query($con, $booking_query);
				
				if(!$booking_result) {
					throw new Exception("Booking insertion failed: " . mysqli_error($con));
				}
				
				$booking_id = mysqli_insert_id($con);
				
				// Insert selected services
				if(!empty($selected_services)) {
					foreach($selected_services as $service_id) {
						$service_query = mysqli_query($con, "SELECT min_price FROM services WHERE id = '$service_id'");
						$service_data = mysqli_fetch_assoc($service_query);
						$service_price = $service_data['min_price'];
						
						$booking_service_query = "INSERT INTO booking_services (booking_id, service_id, quantity, price) VALUES ('$booking_id', '$service_id', 1, '$service_price')";
						$booking_service_result = mysqli_query($con, $booking_service_query);
						
						if(!$booking_service_result) {
							throw new Exception("Service insertion failed: " . mysqli_error($con));
						}
					}
				}
				
				// Update coupon usage if used
				if(!empty($coupon_code)) {
					$coupon_update_query = "UPDATE coupons SET used_count = used_count + 1 WHERE code = '$coupon_code'";
					mysqli_query($con, $coupon_update_query);
				}
				
				mysqli_commit($con);
				$success_message = "Your event has been booked successfully! Booking ID: #" . $booking_id . ". Total Amount: $" . $final_amount . ". Advance to be paid: $" . $advance_paid;
				
			} catch (Exception $e) {
				mysqli_rollback($con);
				$errors[] = "Booking failed: " . $e->getMessage();
			}
			
			mysqli_autocommit($con, TRUE);
		}
	}
?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
	// Set minimum date to today
	var today = new Date().toISOString().split('T')[0];
	$('#start_date').attr('min', today);
	$('#end_date').attr('min', today);
	
	// Auto-update end date minimum when start date changes
	$('#start_date').on('change', function() {
		var startDate = $(this).val();
		if(startDate) {
			$('#end_date').attr('min', startDate);
		}
	});
	
	// Venue selection handler
	$('#venue').on('change', function() {
		var venueId = $(this).val();
		if(venueId) {
			$.ajax({
				url: 'ajax_handlers.php',
				type: 'POST',
				data: {action: 'get_venue_details', venue_id: venueId},
				dataType: 'json',
				success: function(response) {
					if(response.success) {
						$('#venue_capacity').text('Capacity: ' + response.data.capacity + ' persons');
						// show formatted rental cost if provided, otherwise format numerically
						var vcost = (response.data.rental_cost_formatted !== undefined) ? response.data.rental_cost_formatted : response.data.rental_cost;
						$('#venue_cost').text('Rental Cost: ' + formatINR(vcost));
						$('#venue_location').text('Location: ' + response.data.location);
					}
				}
			});
		}
	});
	
	// Package selection handler
	$('#package').on('change', function() {
		var packageId = $(this).val();
		if(packageId) {
			$.ajax({
				url: 'ajax_handlers.php',
				type: 'POST',
				data: {action: 'get_package_details', package_id: packageId},
				dataType: 'json',
				success: function(response) {
					if(response.success) {
						var pprice = (response.data.base_price_formatted !== undefined) ? response.data.base_price_formatted : response.data.base_price;
						$('#package_details').html('<h4>Package Details:</h4><p><strong>Price:</strong> ' + formatINR(pprice) + '</p><p><strong>Includes:</strong> ' + response.data.includes + '</p>');
					}
				}
			});
		}
	});
	
	// Service selection handler
	$('input[name="services[]"]').on('change', function() {
		var selectedServices = [];
		$('input[name="services[]"]:checked').each(function() {
			selectedServices.push($(this).val());
		});
		
		if(selectedServices.length > 0) {
			$.ajax({
				url: 'ajax_handlers.php',
				type: 'POST',
				data: {action: 'get_services_total', services: selectedServices},
				dataType: 'json',
				success: function(response) {
					if(response.success) {
						var stotal = (response.data.total_formatted !== undefined) ? response.data.total_formatted : response.data.total;
						$('#services_total').text('Additional Services: ' + formatINR(stotal));
					}
				}
			});
		} else {
			$('#services_total').text('');
		}
	});
	
	// Coupon validation
	$('#coupon_code').on('blur', function() {
		var couponCode = $(this).val();
		if(couponCode) {
			$.ajax({
				url: 'ajax_handlers.php',
				type: 'POST',
				data: {action: 'validate_coupon', coupon_code: couponCode},
				dataType: 'json',
				success: function(response) {
					if(response.success) {
						$('#coupon_message').html('<span style="color: green;">✓ ' + response.data.message + '</span>');
						// Show discount: if percentage, message contains it; otherwise format amount
						if(response.data.type && response.data.type === 'percentage') {
							$('#coupon_discount').text('Discount: ' + response.data.discount + '%');
						} else if(response.data.discount !== undefined) {
							$('#coupon_discount').text('Discount: ' + formatINR(response.data.discount));
						} else {
							$('#coupon_discount').text('');
						}
					} else {
						$('#coupon_message').html('<span style="color: red;">✗ ' + response.data.message + '</span>');
						$('#coupon_discount').text('');
					}
				}
			});
		} else {
			$('#coupon_message').html('');
			$('#coupon_discount').text('');
		}
	});
	
	// Helper: parse numeric value from various AJAX responses (handles formatted strings)
	function parseNumberFromResponse(v) {
		if (v === null || v === undefined) return 0;
		if (typeof v === 'number') return v;
		// strip non numeric characters except dot and minus
		var s = String(v).replace(/[^0-9.-]/g, '');
		return parseFloat(s) || 0;
	}

	// Helper: format number or formatted-string into INR currency string
	function formatINR(v, decimals) {
		decimals = (decimals === undefined) ? 2 : decimals;
		var num = parseNumberFromResponse(v);
		try {
			return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', minimumFractionDigits: decimals, maximumFractionDigits: decimals }).format(num);
		} catch (e) {
			// Fallback
			return '₹ ' + num.toFixed(decimals);
		}
	}

	// Calculate total amount
	function calculateTotal() {
		var basePrice = <?php echo $temp_data['price']; ?>;
		var venueCost = 0;
		var packageCost = 0;
		var servicesCost = 0;
		var discount = 0;
		
		// Get venue cost
		if($('#venue').val()) {
			$.ajax({
				url: 'ajax_handlers.php',
				type: 'POST',
				data: {action: 'get_venue_cost', venue_id: $('#venue').val()},
				dataType: 'json',
				async: false,
				success: function(response) {
					if(response.success) {
						venueCost = parseNumberFromResponse(response.data.rental_cost);
						// update venue cost display
						$('#venue_cost_display').text(formatINR(response.data.rental_cost));
					}
				}
			});
		}
		
		// Get package cost
		if($('#package').val()) {
			$.ajax({
				url: 'ajax_handlers.php',
				type: 'POST',
				data: {action: 'get_package_cost', package_id: $('#package').val()},
				dataType: 'json',
				async: false,
				success: function(response) {
					if(response.success) {
						packageCost = parseNumberFromResponse(response.data.base_price);
						$('#package_cost_display').text(formatINR(response.data.base_price));
					}
				}
			});
		}
		
		// Get services cost
		var selectedServices = [];
		$('input[name="services[]"]:checked').each(function() {
			selectedServices.push($(this).val());
		});
		
		if(selectedServices.length > 0) {
			$.ajax({
				url: 'ajax_handlers.php',
				type: 'POST',
				data: {action: 'get_services_total', services: selectedServices},
				dataType: 'json',
				async: false,
				success: function(response) {
					if(response.success) {
						servicesCost = parseNumberFromResponse(response.data.total);
						$('#services_cost_display').text(formatINR(response.data.total));
					}
				}
			});
		}
		
		// Get discount
		if($('#coupon_code').val()) {
			$.ajax({
				url: 'ajax_handlers.php',
				type: 'POST',
				data: {action: 'get_coupon_discount', coupon_code: $('#coupon_code').val(), total: basePrice + venueCost + packageCost + servicesCost},
				dataType: 'json',
				async: false,
				success: function(response) {
					if(response.success) {
						discount = parseNumberFromResponse(response.data.discount);
						$('#discount_display').text('-' + formatINR(response.data.discount));
					}
				}
			});
		}
		
		var total = basePrice + venueCost + packageCost + servicesCost - discount;
		var advance = total * 0.3;
		var remaining = total - advance;

		$('#total_amount').text(formatINR(total));
		$('#advance_amount').text(formatINR(advance));
		$('#remaining_amount').text(formatINR(remaining));
	}
	
	// Recalculate on any change
	$('#venue, #package, input[name="services[]"], #coupon_code').on('change', calculateTotal);
	
	// Initial calculation
	calculateTotal();
});
</script>

<style>
.booking-form {
	max-width: 1200px;
	margin: 0 auto;
	padding: 20px;
}

.form-section {
	background: #f8f9fa;
	padding: 20px;
	margin-bottom: 20px;
	border-radius: 8px;
	border-left: 4px solid #007bff;
}

.section-title {
	color: #007bff;
	font-size: 1.2em;
	font-weight: bold;
	margin-bottom: 15px;
}

.form-group {
	margin-bottom: 15px;
}

.form-group label {
	font-weight: bold;
	color: #333;
}

.required {
	color: red;
}

.service-item {
	display: flex;
	justify-content: space-between;
	align-items: center;
	padding: 10px;
	border: 1px solid #ddd;
	margin-bottom: 10px;
	border-radius: 5px;
}

.service-item:hover {
	background-color: #f8f9fa;
}

.pricing-summary {
	background: #e9ecef;
	padding: 20px;
	border-radius: 8px;
	margin-top: 20px;
}

.pricing-item {
	display: flex;
	justify-content: space-between;
	margin-bottom: 10px;
}

.pricing-total {
	border-top: 2px solid #007bff;
	padding-top: 10px;
	font-weight: bold;
	font-size: 1.1em;
}

.btn-primary {
	background-color: #007bff;
	border-color: #007bff;
	padding: 12px 30px;
	font-size: 1.1em;
}

.btn-primary:hover {
	background-color: #0056b3;
	border-color: #0056b3;
}

.error-message {
	color: #dc3545;
	background-color: #f8d7da;
	border: 1px solid #f5c6cb;
	padding: 10px;
	border-radius: 5px;
	margin-bottom: 20px;
}

.success-message {
	color: #155724;
	background-color: #d4edda;
	border: 1px solid #c3e6cb;
	padding: 10px;
	border-radius: 5px;
	margin-bottom: 20px;
}

.theme-preview {
	text-align: center;
	margin-bottom: 20px;
}

.theme-preview img {
	max-width: 300px;
	border-radius: 8px;
	box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.submit-button {
	text-align: center;
	margin-top: 20px;
}
</style>

<div class="booking-form">
	<div class="container">
		<h2 class="text-center mb-4">Enhanced Event Booking System</h2>
		
		<?php if(!empty($errors)): ?>
			<div class="error-message">
				<ul style="margin: 0; padding-left: 20px;">
					<?php foreach($errors as $error): ?>
						<li><?php echo htmlspecialchars($error); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		
		<?php if(!empty($success_message)): ?>
			<div class="success-message">
				<?php echo htmlspecialchars($success_message); ?>
			</div>
		<?php endif; ?>
		
		<form action="" method="post" enctype="multipart/form-data">
			
			<!-- Personal Information Section -->
			<div class="form-section">
				<div class="section-title">Personal Information</div>
				
				<div class="row">
					<div class="col-md-6">
						<div class="form-group">
							<label for="nm" class="required">Full Name *</label>
							<input type="text" class="form-control" name="nm" id="nm" 
								   pattern="[A-Za-z\s]{2,50}" 
								   title="Please enter a valid name (2-50 characters, letters only)" 
								   placeholder="Enter your full name" 
								   value="<?php echo isset($_POST['nm']) ? htmlspecialchars($_POST['nm']) : ''; ?>" required>
						</div>
					</div>
					<div class="col-md-6">
						<div class="form-group">
							<label for="email" class="required">Email Address *</label>
							<input type="email" class="form-control" name="email" id="email" 
								   pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$" 
								   title="Please enter a valid email address" 
								   placeholder="Enter your email address" 
								   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
						</div>
					</div>
				</div>
				
				<div class="row">
					<div class="col-md-6">
						<div class="form-group">
							<label for="mo" class="required">Mobile Number *</label>
							<input type="tel" class="form-control" name="mo" id="mo" 
								   pattern="[7-9][0-9]{9}" 
								   title="Please enter a valid 10-digit mobile number starting with 7, 8, or 9" 
								   maxlength="10" 
								   placeholder="Enter your mobile number" 
								   value="<?php echo isset($_POST['mo']) ? htmlspecialchars($_POST['mo']) : ''; ?>" required>
						</div>
					</div>
					<div class="col-md-6">
						<div class="form-group">
							<label for="guest_count" class="required">Expected Guest Count *</label>
							<input type="number" class="form-control" name="guest_count" id="guest_count" 
								   min="1" max="1000" 
								   placeholder="Enter expected number of guests" 
								   value="<?php echo isset($_POST['guest_count']) ? htmlspecialchars($_POST['guest_count']) : ''; ?>" required>
						</div>
					</div>
				</div>
			</div>
			
			<!-- Event Details Section -->
			<div class="form-section">
				<div class="section-title">Event Details</div>
				
				<div class="row">
					<div class="col-md-6">
						<div class="form-group">
							<label for="event_type" class="required">Event Type *</label>
							<select class="form-control" name="event_type" id="event_type" required>
								<option value="">Select Event Type</option>
								<?php foreach($event_types as $type): ?>
									<option value="<?php echo $type['id']; ?>" 
											<?php echo (isset($_POST['event_type']) && $_POST['event_type'] == $type['id']) ? 'selected' : ''; ?>>
										<?php echo htmlspecialchars($type['name']); ?> - <?php echo format_inr($type['base_price'], 2); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
					<div class="col-md-6">
						<div class="form-group">
							<label for="venue" class="required">Venue *</label>
							<select class="form-control" name="venue" id="venue" required>
								<option value="">Select Venue</option>
								<?php foreach($venues as $venue): ?>
									<option value="<?php echo $venue['id']; ?>" 
											data-capacity="<?php echo $venue['capacity']; ?>"
											data-cost="<?php echo $venue['rental_cost']; ?>"
											<?php echo (isset($_POST['venue']) && $_POST['venue'] == $venue['id']) ? 'selected' : ''; ?>>
										<?php echo htmlspecialchars($venue['name']); ?> - <?php echo format_inr($venue['rental_cost'], 2); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<div id="venue_details" class="mt-2"></div>
						</div>
					</div>
				</div>
				
				<div class="row">
					<div class="col-md-6">
						<div class="form-group">
							<label for="start_date" class="required">Event Start Date *</label>
							<input type="date" class="form-control" name="start_date" id="start_date" 
								   title="Select the start date for your event" 
								   value="<?php echo isset($_POST['start_date']) ? htmlspecialchars($_POST['start_date']) : ''; ?>" required>
						</div>
					</div>
					<div class="col-md-6">
						<div class="form-group">
							<label for="end_date" class="required">Event End Date *</label>
							<input type="date" class="form-control" name="end_date" id="end_date" 
								   title="Select the end date for your event" 
								   value="<?php echo isset($_POST['end_date']) ? htmlspecialchars($_POST['end_date']) : ''; ?>" required>
						</div>
					</div>
				</div>
			</div>
			
			<!-- Theme Selection Section -->
			<div class="form-section">
				<div class="section-title">Selected Theme</div>
				<div class="theme-preview">
					<img src="./images/<?php echo $temp_data['image']; ?>" alt="Selected Theme">
					<h4><?php echo htmlspecialchars($temp_data['name']); ?></h4>
					<p><strong>Base Price: <?php echo format_inr($temp_data['price'], 2); ?></strong></p>
				</div>
			</div>
			
			<!-- Package Selection Section -->
			<div class="form-section">
				<div class="section-title">Package Selection</div>
				
				<div class="form-group">
					<label for="package" class="required">Select Package *</label>
					<select class="form-control" name="package" id="package" required>
						<option value="">Select a Package</option>
						<?php foreach($packages as $package): ?>
							<option value="<?php echo $package['id']; ?>" 
									<?php echo (isset($_POST['package']) && $_POST['package'] == $package['id']) ? 'selected' : ''; ?>>
								<?php echo htmlspecialchars($package['name']); ?> - <?php echo format_inr($package['base_price'], 2); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<div id="package_details" class="mt-2"></div>
				</div>
			</div>
			
			<!-- Additional Services Section -->
			<div class="form-section">
				<div class="section-title">Additional Services (Optional)</div>
				
				<?php 
				$current_category = '';
				foreach($services as $service): 
					if($current_category != $service['category']):
						if($current_category != '') echo '</div>';
						echo '<h5>' . htmlspecialchars($service['category']) . '</h5><div class="services-list">';
						$current_category = $service['category'];
					endif;
				?>
					<div class="service-item">
						<div>
							<input type="checkbox" name="services[]" value="<?php echo $service['id']; ?>" 
								   id="service_<?php echo $service['id']; ?>"
								   <?php echo (isset($_POST['services']) && in_array($service['id'], $_POST['services'])) ? 'checked' : ''; ?>>
							<label for="service_<?php echo $service['id']; ?>">
								<strong><?php echo htmlspecialchars($service['name']); ?></strong><br>
								<small><?php echo htmlspecialchars($service['description']); ?></small>
							</label>
						</div>
						<div>
							<span class="badge badge-primary"><?php echo format_inr($service['min_price'], 2); ?> - <?php echo format_inr($service['max_price'], 2); ?></span>
						</div>
					</div>
				<?php endforeach; ?>
				<?php if($current_category != '') echo '</div>'; ?>
				
				<div id="services_total" class="mt-2"></div>
			</div>
			
			<!-- Coupon Section -->
			<div class="form-section">
				<div class="section-title">Coupon Code (Optional)</div>
				
				<div class="row">
					<div class="col-md-6">
						<div class="form-group">
							<label for="coupon_code">Coupon Code</label>
							<input type="text" class="form-control" name="coupon_code" id="coupon_code" 
								   placeholder="Enter coupon code" 
								   value="<?php echo isset($_POST['coupon_code']) ? htmlspecialchars($_POST['coupon_code']) : ''; ?>">
							<div id="coupon_message" class="mt-1"></div>
							<div id="coupon_discount" class="mt-1"></div>
						</div>
					</div>
				</div>
			</div>
			
			<!-- Special Requests Section -->
			<div class="form-section">
				<div class="section-title">Special Requests</div>
				
				<div class="form-group">
					<label for="special_requests">Special Requirements or Requests</label>
					<textarea class="form-control" name="special_requests" id="special_requests" rows="4" 
							  placeholder="Any special requirements, dietary restrictions, accessibility needs, or other requests..."><?php echo isset($_POST['special_requests']) ? htmlspecialchars($_POST['special_requests']) : ''; ?></textarea>
				</div>
			</div>
			
			<!-- Pricing Summary -->
			<div class="pricing-summary">
				<h4>Pricing Summary</h4>
				<div class="pricing-item">
					<span>Base Theme Price:</span>
					<span><?php echo format_inr($temp_data['price'], 2); ?></span>
				</div>
				<div class="pricing-item">
					<span>Venue Cost:</span>
					<span id="venue_cost_display">$0.00</span>
				</div>
				<div class="pricing-item">
					<span>Package Cost:</span>
					<span id="package_cost_display">$0.00</span>
				</div>
				<div class="pricing-item">
					<span>Additional Services:</span>
					<span id="services_cost_display">$0.00</span>
				</div>
				<div class="pricing-item">
					<span>Discount:</span>
					<span id="discount_display">-$0.00</span>
				</div>
				<div class="pricing-item pricing-total">
					<span>Total Amount:</span>
					<span id="total_amount">$0.00</span>
				</div>
				<div class="pricing-item">
					<span>Advance Payment (30%):</span>
					<span id="advance_amount">$0.00</span>
				</div>
				<div class="pricing-item">
					<span>Remaining Amount:</span>
					<span id="remaining_amount">$0.00</span>
				</div>
			</div>
			
			<!-- Submit Button -->
			<div class="text-center mt-4 submit-button">
				<button type="submit" name="submit" class="btn btn-primary btn-lg">
					<i class="fa fa-check"></i> Confirm Booking
				</button>
			</div>
		</form>
	</div>
</div>

<?php include_once("footer.php"); ?>
