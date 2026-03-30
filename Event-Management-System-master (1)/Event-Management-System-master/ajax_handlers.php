<?php
include('Database/connect.php');
include('session.php');

// Include currency helper so AJAX responses can return formatted INR strings
if (file_exists(__DIR__ . '/includes/currency.php')) {
    include_once(__DIR__ . '/includes/currency.php');
}

header('Content-Type: application/json');

if(!isset($_POST['action'])) {
    echo json_encode(['success' => false, 'message' => 'No action specified']);
    exit;
}

$action = $_POST['action'];

switch($action) {
    case 'get_venue_details':
        $venue_id = mysqli_real_escape_string($con, $_POST['venue_id']);
        $query = "SELECT * FROM venues WHERE id = '$venue_id' AND is_active = 1";
        $result = mysqli_query($con, $query);
        
        if($result && mysqli_num_rows($result) > 0) {
            $venue = mysqli_fetch_assoc($result);
            echo json_encode([
                'success' => true, 
                'data' => [
                    'capacity' => $venue['capacity'],
                    // numeric value for programmatic use
                    'rental_cost' => floatval($venue['rental_cost']),
                    // formatted string for display
                    'rental_cost_formatted' => format_inr($venue['rental_cost'], 2),
                    'location' => $venue['location'],
                    'description' => $venue['description']
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Venue not found']);
        }
        break;
        
    case 'get_package_details':
        $package_id = mysqli_real_escape_string($con, $_POST['package_id']);
        $query = "SELECT * FROM packages WHERE id = '$package_id' AND is_active = 1";
        $result = mysqli_query($con, $query);
        
        if($result && mysqli_num_rows($result) > 0) {
            $package = mysqli_fetch_assoc($result);
            echo json_encode([
                'success' => true, 
                'data' => [
                    'base_price' => floatval($package['base_price']),
                    'base_price_formatted' => format_inr($package['base_price'], 2),
                    'includes' => $package['includes'],
                    'description' => $package['description']
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Package not found']);
        }
        break;
        
    case 'get_services_total':
        if(isset($_POST['services']) && is_array($_POST['services'])) {
            $services = $_POST['services'];
            $total = 0;
            $service_details = [];
            
            foreach($services as $service_id) {
                $service_id = mysqli_real_escape_string($con, $service_id);
                $query = "SELECT * FROM services WHERE id = '$service_id' AND is_active = 1";
                $result = mysqli_query($con, $query);
                
                if($result && mysqli_num_rows($result) > 0) {
                    $service = mysqli_fetch_assoc($result);
                    $total += $service['min_price'];
                    $service_details[] = [
                        'name' => $service['name'],
                        'price' => $service['min_price']
                    ];
                }
            }
            
            echo json_encode([
                'success' => true, 
                'data' => [
                    // numeric total for calculations
                    'total' => round($total, 2),
                    // formatted total for display
                    'total_formatted' => format_inr($total, 2),
                    'services' => $service_details
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No services selected']);
        }
        break;
        
    case 'validate_coupon':
        $coupon_code = mysqli_real_escape_string($con, $_POST['coupon_code']);
        $query = "SELECT * FROM coupons WHERE code = '$coupon_code' AND is_active = 1 AND expiry_date >= CURDATE() AND (usage_limit IS NULL OR used_count < usage_limit)";
        $result = mysqli_query($con, $query);
        
        if($result && mysqli_num_rows($result) > 0) {
            $coupon = mysqli_fetch_assoc($result);
            $discount_text = '';
            
            if($coupon['discount_type'] == 'percentage') {
                $discount_text = $coupon['discount_value'] . '% off';
            } else {
                $discount_text = format_inr($coupon['discount_value'], 2) . ' off';
            }
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'message' => 'Valid coupon: ' . $discount_text,
                    // numeric discount value for calculations (if fixed amount)
                    'discount' => floatval($coupon['discount_value']),
                    // formatted representation for display
                    'discount_formatted' => $coupon['discount_type'] == 'percentage' ? ($coupon['discount_value'] . '%') : format_inr($coupon['discount_value'], 2),
                    'type' => $coupon['discount_type'],
                    'min_amount' => floatval($coupon['min_amount']),
                    'min_amount_formatted' => format_inr($coupon['min_amount'], 2)
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon code']);
        }
        break;
        
    case 'get_coupon_discount':
        $coupon_code = mysqli_real_escape_string($con, $_POST['coupon_code']);
        $total = floatval($_POST['total']);
        $query = "SELECT * FROM coupons WHERE code = '$coupon_code' AND is_active = 1 AND expiry_date >= CURDATE() AND (usage_limit IS NULL OR used_count < usage_limit)";
        $result = mysqli_query($con, $query);
        
        if($result && mysqli_num_rows($result) > 0) {
            $coupon = mysqli_fetch_assoc($result);
            
            if($total < $coupon['min_amount']) {
                echo json_encode(['success' => false, 'message' => 'Minimum amount not met']);
                break;
            }
            
            $discount = 0;
            if($coupon['discount_type'] == 'percentage') {
                $discount = ($total * $coupon['discount_value']) / 100;
                if(!empty($coupon['max_discount']) && $discount > $coupon['max_discount']) {
                    $discount = $coupon['max_discount'];
                }
            } else {
                $discount = $coupon['discount_value'];
            }
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'discount' => round($discount, 2),
                    'discount_formatted' => format_inr($discount, 2)
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid coupon']);
        }
        break;
        
    case 'get_venue_cost':
        $venue_id = mysqli_real_escape_string($con, $_POST['venue_id']);
        $query = "SELECT rental_cost FROM venues WHERE id = '$venue_id' AND is_active = 1";
        $result = mysqli_query($con, $query);
        
        if($result && mysqli_num_rows($result) > 0) {
            $venue = mysqli_fetch_assoc($result);
            echo json_encode([
                'success' => true,
                'data' => [
                    'rental_cost' => floatval($venue['rental_cost']),
                    'rental_cost_formatted' => format_inr($venue['rental_cost'], 2)
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Venue not found']);
        }
        break;
        
    case 'get_package_cost':
        $package_id = mysqli_real_escape_string($con, $_POST['package_id']);
        $query = "SELECT base_price FROM packages WHERE id = '$package_id' AND is_active = 1";
        $result = mysqli_query($con, $query);
        
        if($result && mysqli_num_rows($result) > 0) {
            $package = mysqli_fetch_assoc($result);
            echo json_encode([
                'success' => true,
                'data' => [
                    'base_price' => floatval($package['base_price']),
                    'base_price_formatted' => format_inr($package['base_price'], 2)
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Package not found']);
        }
        break;
        
    case 'check_venue_availability':
        $venue_id = mysqli_real_escape_string($con, $_POST['venue_id']);
        $start_date = mysqli_real_escape_string($con, $_POST['start_date']);
        $end_date = mysqli_real_escape_string($con, $_POST['end_date']);
        $booking_id = isset($_POST['booking_id']) ? mysqli_real_escape_string($con, $_POST['booking_id']) : 0;
        
        $query = "SELECT id FROM booking WHERE venue_id = '$venue_id' AND booking_status IN ('confirmed', 'pending') AND id != '$booking_id' AND ((start_date <= '$start_date' AND end_date >= '$start_date') OR (start_date <= '$end_date' AND end_date >= '$end_date') OR (start_date >= '$start_date' AND end_date <= '$end_date'))";
        $result = mysqli_query($con, $query);
        
        if($result && mysqli_num_rows($result) > 0) {
            echo json_encode(['success' => false, 'message' => 'Venue is not available for selected dates']);
        } else {
            echo json_encode(['success' => true, 'message' => 'Venue is available']);
        }
        break;
        
    case 'get_booking_details':
        $booking_id = mysqli_real_escape_string($con, $_POST['booking_id']);
        $query = "SELECT b.*, et.name as event_type, v.name as venue_name, p.name as package_name 
                  FROM booking b 
                  LEFT JOIN event_types et ON b.event_type_id = et.id 
                  LEFT JOIN venues v ON b.venue_id = v.id 
                  LEFT JOIN packages p ON b.package_id = p.id 
                  WHERE b.id = '$booking_id'";
        $result = mysqli_query($con, $query);
        
        if($result && mysqli_num_rows($result) > 0) {
            $booking = mysqli_fetch_assoc($result);
            
            // Get services
            $services_query = "SELECT s.name, bs.quantity, bs.price FROM booking_services bs 
                              JOIN services s ON bs.service_id = s.id 
                              WHERE bs.booking_id = '$booking_id'";
            $services_result = mysqli_query($con, $services_query);
            $services = [];
            while($service = mysqli_fetch_assoc($services_result)) {
                $services[] = $service;
            }
            $booking['services'] = $services;
            
            echo json_encode(['success' => true, 'data' => $booking]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Booking not found']);
        }
        break;
        
    case 'update_booking_status':
        if(!isset($_SESSION['admin'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
            break;
        }
        
        $booking_id = mysqli_real_escape_string($con, $_POST['booking_id']);
        $status = mysqli_real_escape_string($con, $_POST['status']);
        
        $allowed_statuses = ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'];
        if(!in_array($status, $allowed_statuses)) {
            echo json_encode(['success' => false, 'message' => 'Invalid status']);
            break;
        }
        
        $query = "UPDATE booking SET booking_status = '$status', updated_at = NOW() WHERE id = '$booking_id'";
        $result = mysqli_query($con, $query);
        
        if($result) {
            echo json_encode(['success' => true, 'message' => 'Booking status updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update booking status']);
        }
        break;
        
    case 'get_booking_statistics':
        if(!isset($_SESSION['admin'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
            break;
        }
        
        $stats = [];
        
        // Total bookings
        $query = "SELECT COUNT(*) as total FROM booking";
        $result = mysqli_query($con, $query);
        $stats['total_bookings'] = mysqli_fetch_assoc($result)['total'];
        
        // Pending bookings
        $query = "SELECT COUNT(*) as total FROM booking WHERE booking_status = 'pending'";
        $result = mysqli_query($con, $query);
        $stats['pending_bookings'] = mysqli_fetch_assoc($result)['total'];
        
        // Total revenue
        $query = "SELECT SUM(total_amount) as total FROM booking WHERE booking_status IN ('confirmed', 'in_progress', 'completed')";
        $result = mysqli_query($con, $query);
        $stats['total_revenue'] = mysqli_fetch_assoc($result)['total'] ?: 0;
        
        // Monthly bookings
        $query = "SELECT COUNT(*) as total FROM booking WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
        $result = mysqli_query($con, $query);
        $stats['monthly_bookings'] = mysqli_fetch_assoc($result)['total'];
        
        echo json_encode(['success' => true, 'data' => $stats]);
        break;
        
    case 'get_recent_bookings':
        if(!isset($_SESSION['admin'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
            break;
        }
        
        $query = "SELECT b.*, et.name as event_type_name, v.name as venue_name, p.name as package_name 
                  FROM booking b 
                  LEFT JOIN event_types et ON b.event_type_id = et.id 
                  LEFT JOIN venues v ON b.venue_id = v.id 
                  LEFT JOIN packages p ON b.package_id = p.id 
                  ORDER BY b.created_at DESC LIMIT 10";
        $result = mysqli_query($con, $query);
        
        $bookings = [];
        while($booking = mysqli_fetch_assoc($result)) {
            $bookings[] = $booking;
        }
        
        echo json_encode(['success' => true, 'data' => $bookings]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

mysqli_close($con);
?>