<?php
// Debug helpers (safe to keep in dev; remove/disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

include('Database/connect.php');
session_start();

$booking_success = false;
$booking_id = "";
$error_msg = "";
$customer_name = "";
$advance_amount = 0;

// Venue Configuration (Server-side reference)
$venues = [
    'grand_hall' => ['price' => 50000, 'capacity' => 500, 'name' => 'Grand Ballroom'],
    'garden_lawn' => ['price' => 80000, 'capacity' => 1000, 'name' => 'Royal Garden Lawn'],
    'banquet_hall' => ['price' => 25000, 'capacity' => 200, 'name' => 'Crystal Banquet']
];

$packages = [
    'silver' => 500,
    'gold' => 800,
    'platinum' => 1200
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Sanitize & Validate Inputs
    $event_type = mysqli_real_escape_string($con, $_POST['event_type'] ?? '');
    $event_start_date = mysqli_real_escape_string($con, $_POST['event_start_date'] ?? '');
    $event_end_date = mysqli_real_escape_string($con, $_POST['event_end_date'] ?? '');
    $venue_key = mysqli_real_escape_string($con, $_POST['venue'] ?? '');
    $guest_count = (int) ($_POST['guest_count'] ?? 0);
    $seating_type = mysqli_real_escape_string($con, $_POST['seating_type'] ?? '');

    // Handle requirements array
    $req_array = isset($_POST['req']) ? $_POST['req'] : [];
    $requirements = mysqli_real_escape_string($con, implode(", ", $req_array));

    $package_key = mysqli_real_escape_string($con, $_POST['package_type'] ?? '');
    $customer_name = mysqli_real_escape_string($con, $_POST['customer_name'] ?? '');
    $phone = mysqli_real_escape_string($con, $_POST['phone'] ?? '');
    $advance_percent = (int) ($_POST['advance_percent'] ?? 25);

    // Parse dates once for validation
    $event_start_obj = DateTime::createFromFormat('Y-m-d', $event_start_date);
    $event_end_obj = DateTime::createFromFormat('Y-m-d', $event_end_date);

    // Validation Logic
    if (empty($event_type)) {
        $error_msg = "Event type is required.";
    } elseif (empty($event_start_date) || empty($event_end_date)) {
        $error_msg = "Start and end dates are required.";
    } elseif (!$event_start_obj || !$event_end_obj) {
        $error_msg = "Please provide valid dates.";
    } elseif (empty($venue_key) || !array_key_exists($venue_key, $venues)) {
        $error_msg = "Please select a valid venue.";
    } elseif ($guest_count < 1) {
        $error_msg = "Guest count must be at least 1.";
    } elseif ($guest_count > $venues[$venue_key]['capacity']) {
        $error_msg = "Guest count exceeds venue capacity.";
    } elseif ($event_end_obj < $event_start_obj) {
        $error_msg = "End date cannot be before start date.";
    } elseif (empty($seating_type)) {
        $error_msg = "Please select a seating arrangement.";
    } elseif (empty($package_key) || !array_key_exists($package_key, $packages)) {
        $error_msg = "Please select a valid package.";
    } elseif (empty($customer_name) || empty($phone)) {
        $error_msg = "Customer details are required.";
    } else {
        // 2. Calculate Costs (Server-Side)
        $venue_price = $venues[$venue_key]['price'];
        $package_price_per_head = $packages[$package_key];
        $package_total_cost = $guest_count * $package_price_per_head;
        $total_amount = $venue_price + $package_total_cost;

        $advance_amount = round($total_amount * ($advance_percent / 100));

        // 3. Insert into Database
        $sql = "INSERT INTO event_bookings (
            event_type, event_start_date, event_end_date, venue, guest_count, 
            seating_type, requirements, package_type, package_price, 
            customer_name, phone, total_amount, advance_percent, advance_amount
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        if ($stmt = mysqli_prepare($con, $sql)) {
            mysqli_stmt_bind_param(
                $stmt,
                "ssssisssissiii",
                $event_type,
                $event_start_date,
                $event_end_date,
                $venues[$venue_key]['name'],
                $guest_count,
                $seating_type,
                $requirements,
                $package_key,
                $package_price_per_head,
                $customer_name,
                $phone,
                $total_amount,
                $advance_percent,
                $advance_amount
            );

            if (mysqli_stmt_execute($stmt)) {
                $booking_success = true;
                $booking_id = mysqli_insert_id($con);
            } else {
                $error_msg = "Database Error: " . mysqli_error($con);
            }
            mysqli_stmt_close($stmt);
        } else {
            $error_msg = "Prepare Error: " . mysqli_error($con);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Event Booking</title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="css/booking_modern.css" rel="stylesheet">
</head>

<body>

    <!-- Navbar (Optional but good for complete UI) -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-transparent position-absolute w-100" style="z-index: 10;">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php"><i class="fas fa-gem me-2"></i>EventMaster</a>
        </div>
    </nav>

    <div class="container py-5" style="margin-top: 60px;">
        <div class="row justify-content-center">
            <div class="col-12 mb-5 text-center fade-in">
                <h1 class="fw-bold text-white mb-2" style="font-size: 3.5rem; text-shadow: 0 4px 15px rgba(0,0,0,0.4);">
                    Book Your Event</h1>
                <p class="text-white opacity-90 fs-5">Create memories that last a lifetime with our premium venues</p>
            </div>
        </div>

        <?php if ($booking_success): ?>
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="glass-container text-center py-5 fade-in">
                        <div class="mb-4">
                            <div class="success-icon-container">
                                <i class="fas fa-check"></i>
                            </div>
                        </div>
                        <h2 class="mb-3 text-dark fw-bold">Booking Confirmed!</h2>
                        <p class="lead text-muted">Thank you, <?php echo htmlspecialchars($customer_name); ?>.</p>
                        <div class="alert alert-success d-inline-block px-5 py-3 rounded-4 shadow-sm my-3 border-0">
                            Booking ID: <strong class="fs-5">#<?php echo $booking_id; ?></strong>
                        </div>
                        <p class="mt-2 text-muted">We have received your advance payment of
                            <strong class="text-dark fs-5">₹<?php echo number_format($advance_amount); ?></strong>.
                        </p>
                        <hr class="w-50 mx-auto my-4">
                        <div class="d-flex justify-content-center gap-3 flex-wrap">
                            <a href="index.php" class="btn btn-outline-dark rounded-pill px-4">Back to Home</a>
                            <a href="invoice_view.php?id=<?php echo $booking_id; ?>" target="_blank"
                                class="btn btn-outline-primary rounded-pill px-4">
                                <i class="fas fa-print me-2"></i>Print Invoice
                            </a>
                            <a href="booking_enhanced.php" class="btn btn-primary-gradient px-4">Book Another</a>
                        </div>
                    </div>
                </div>
            </div>

            <style>
                .success-icon-container {
                    width: 90px;
                    height: 90px;
                    background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin: 0 auto;
                    color: #059669;
                    font-size: 2.8rem;
                    box-shadow: 0 10px 20px rgba(16, 185, 129, 0.2);
                    animation: popIn 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                }

                @keyframes popIn {
                    0% {
                        transform: scale(0);
                        opacity: 0;
                    }

                    100% {
                        transform: scale(1);
                        opacity: 1;
                    }
                }

                .fade-in {
                    animation: fadeIn 0.8s ease-out;
                }

                @keyframes fadeIn {
                    from {
                        opacity: 0;
                        transform: translateY(20px);
                    }

                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            </style>
        <?php else: ?>

            <div class="row g-4 justify-content-center">
                <!-- Main Form -->
                <div class="col-lg-8">
                    <form id="bookingForm" method="POST" action="booking_enhanced.php">
                        <div class="glass-container position-relative fade-in">

                            <!-- Stepper -->
                            <div class="stepper">
                                <div class="step active" data-step="1">
                                    <div class="step-circle">1</div>
                                    <div class="step-label">Event</div>
                                </div>
                                <div class="step" data-step="2">
                                    <div class="step-circle">2</div>
                                    <div class="step-label">Guests</div>
                                </div>
                                <div class="step" data-step="3">
                                    <div class="step-circle">3</div>
                                    <div class="step-label">Package</div>
                                </div>
                                <div class="step" data-step="4">
                                    <div class="step-circle">4</div>
                                    <div class="step-label">Payment</div>
                                </div>
                            </div>

                            <?php if ($error_msg): ?>
                                <div
                                    class="alert alert-danger rounded-4 shadow-sm border-0 mb-4 fade-in d-flex align-items-center">
                                    <i class="fas fa-exclamation-circle me-3 fs-4"></i>
                                    <div>
                                        <strong>Oops!</strong> <?php echo $error_msg; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Step 1: Event Details -->
                            <div class="step-content" id="step1">
                                <h4 class="mb-4 fw-bold">Event Details</h4>
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <label class="form-label">Event Type</label>
                                        <select class="form-select" name="event_type" id="eventType" required>
                                            <option value="">Select Type</option>
                                            <option value="Wedding">Wedding</option>
                                            <option value="Birthday">Birthday Party</option>
                                            <option value="Corporate">Corporate Event</option>
                                            <option value="Anniversary">Anniversary</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Venue</label>
                                        <select class="form-select" name="venue" id="venueSelect" required>
                                            <option value="">Choose Venue</option>
                                            <option value="grand_hall" data-capacity="500" data-price="50000">Grand Ballroom
                                                (Cap: 500)</option>
                                            <option value="garden_lawn" data-capacity="1000" data-price="80000">Royal Garden
                                                Lawn (Cap: 1000)</option>
                                            <option value="banquet_hall" data-capacity="200" data-price="25000">Crystal
                                                Banquet (Cap: 200)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Start Date</label>
                                        <input type="date" class="form-control" name="event_start_date" id="startDate"
                                            min="<?php echo date('Y-m-d'); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">End Date</label>
                                        <input type="date" class="form-control" name="event_end_date" id="endDate"
                                            min="<?php echo date('Y-m-d'); ?>" required>
                                    </div>
                                </div>
                            </div>

                            <!-- Step 2: Guests -->
                            <div class="step-content" id="step2" style="display:none;">
                                <h4 class="mb-4 fw-bold">Guest Details</h4>
                                <div class="mb-4">
                                    <label class="form-label">Number of Guests</label>
                                    <input type="number" class="form-control" name="guest_count" id="guestCount" min="1"
                                        placeholder="e.g. 150" required>
                                    <div id="capacityWarning" class="text-danger mt-2 small" style="display:none;">
                                        <i class="fas fa-exclamation-triangle me-1"></i> Exceeds venue capacity! Please
                                        choose a larger venue.
                                    </div>
                                </div>

                                <label class="form-label mb-3">Seating Arrangement</label>
                                <div class="selection-grid mb-4">
                                    <div class="selection-card" onclick="selectOption(this, 'seatingInput', 'Theatre')">
                                        <div class="icon-wrapper mb-3">
                                            <i class="fas fa-chair fa-lg"></i>
                                        </div>
                                        <div class="fw-bold">Theatre</div>
                                    </div>
                                    <div class="selection-card" onclick="selectOption(this, 'seatingInput', 'Banquet')">
                                        <div class="icon-wrapper mb-3">
                                            <i class="fas fa-utensils fa-lg"></i>
                                        </div>
                                        <div class="fw-bold">Banquet</div>
                                    </div>
                                    <div class="selection-card" onclick="selectOption(this, 'seatingInput', 'Classroom')">
                                        <div class="icon-wrapper mb-3">
                                            <i class="fas fa-chalkboard-teacher fa-lg"></i>
                                        </div>
                                        <div class="fw-bold">Classroom</div>
                                    </div>
                                </div>
                                <input type="hidden" name="seating_type" id="seatingInput">

                                <label class="form-label">Requirements (Optional)</label>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div
                                            class="form-check position-relative p-3 border rounded-3 bg-white hover-shadow transition-all">
                                            <input class="form-check-input" type="checkbox" name="req[]" value="Catering"
                                                id="req1">
                                            <label class="form-check-label w-100 stretched-link cursor-pointer"
                                                for="req1">Catering Services</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div
                                            class="form-check position-relative p-3 border rounded-3 bg-white hover-shadow transition-all">
                                            <input class="form-check-input" type="checkbox" name="req[]" value="Decoration"
                                                id="req2">
                                            <label class="form-check-label w-100 stretched-link cursor-pointer"
                                                for="req2">Decoration</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div
                                            class="form-check position-relative p-3 border rounded-3 bg-white hover-shadow transition-all">
                                            <input class="form-check-input" type="checkbox" name="req[]" value="Photography"
                                                id="req3">
                                            <label class="form-check-label w-100 stretched-link cursor-pointer"
                                                for="req3">Photography</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div
                                            class="form-check position-relative p-3 border rounded-3 bg-white hover-shadow transition-all">
                                            <input class="form-check-input" type="checkbox" name="req[]" value="Sound"
                                                id="req4">
                                            <label class="form-check-label w-100 stretched-link cursor-pointer"
                                                for="req4">Sound & Light</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Step 3: Packages -->
                            <div class="step-content" id="step3" style="display:none;">
                                <h4 class="mb-4 fw-bold">Select Package</h4>
                                <div class="selection-grid">
                                    <div class="selection-card" onclick="selectPackage(this, 'silver', 500)">
                                        <h5 class="text-secondary fw-bold">Silver</h5>
                                        <h3 class="text-primary my-3">₹500</h3>
                                        <small class="text-muted d-block mb-3">per head</small>
                                        <div class="package-features text-start small text-muted border-top pt-3">
                                            <div class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Basic
                                                Decor</div>
                                            <div class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Standard
                                                Menu</div>
                                            <div class="mb-2"><i class="fas fa-times-circle text-danger me-2"></i>No DJ
                                            </div>
                                        </div>
                                    </div>
                                    <div class="selection-card" onclick="selectPackage(this, 'gold', 800)">
                                        <div
                                            class="badge bg-warning text-dark position-absolute top-0 end-0 m-3 rounded-pill px-3">
                                            Popular</div>
                                        <h5 class="text-dark fw-bold">Gold</h5>
                                        <h3 class="text-primary my-3">₹800</h3>
                                        <small class="text-muted d-block mb-3">per head</small>
                                        <div class="package-features text-start small text-muted border-top pt-3">
                                            <div class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Premium
                                                Decor</div>
                                            <div class="mb-2"><i
                                                    class="fas fa-check-circle text-success me-2"></i>Inter-continental
                                            </div>
                                            <div class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>DJ &
                                                Music</div>
                                        </div>
                                    </div>
                                    <div class="selection-card" onclick="selectPackage(this, 'platinum', 1200)">
                                        <h5 class="text-info fw-bold">Platinum</h5>
                                        <h3 class="text-primary my-3">₹1200</h3>
                                        <small class="text-muted d-block mb-3">per head</small>
                                        <div class="package-features text-start small text-muted border-top pt-3">
                                            <div class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Royal
                                                Theme</div>
                                            <div class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Unltd.
                                                Buffet</div>
                                            <div class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Live Band
                                                + Bar</div>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="package_type" id="packageInput">
                                <input type="hidden" name="package_price" id="packagePrice">
                            </div>

                            <!-- Step 4: Payment -->
                            <div class="step-content" id="step4" style="display:none;">
                                <h4 class="mb-4 fw-bold">Confirm & Pay</h4>
                                <div class="row g-4 mb-4">
                                    <div class="col-md-6">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control" name="customer_name" id="customerName"
                                            placeholder="John Doe" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" name="phone" id="customerPhone"
                                            pattern="[0-9]{10}" title="10 digit mobile number" placeholder="10-digit number"
                                            required>
                                    </div>
                                </div>

                                <div class="bg-light p-4 rounded-4 mb-4 border shadow-sm">
                                    <h5 class="mb-4 fw-bold">Order Summary</h5>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Venue Cost</span>
                                        <span id="finalVenueCost" class="fw-medium">₹0</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Package Cost</span>
                                        <span id="finalPackageCost" class="fw-medium">₹0</span>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between align-items-center mb-4">
                                        <span class="fw-bold fs-5">Total Amount</span>
                                        <strong class="text-primary fs-3" id="finalTotal">₹0</strong>
                                    </div>

                                    <div class="input-group mb-3 p-3 bg-white rounded-3 border">
                                        <label class="form-label w-100 d-flex justify-content-between mb-2">
                                            <span class="fw-medium">Advance Payment Percentage</span>
                                            <span class="badge bg-primary rounded-pill"><span
                                                    id="advancePercentDisplay">25</span>%</span>
                                        </label>
                                        <input type="range" class="form-range" name="advance_percent" id="advanceRange"
                                            min="25" max="100" value="25" step="5" oninput="updateAdvance()">
                                    </div>

                                    <div
                                        class="d-flex justify-content-between align-items-center mt-3 p-4 bg-primary bg-opacity-10 rounded-3 border border-primary border-opacity-25">
                                        <div>
                                            <span class="text-muted d-block small text-uppercase fw-bold">Amount to Pay
                                                Now</span>
                                            <small class="text-muted">To confirm your booking</small>
                                        </div>
                                        <strong class="text-primary fs-2" id="payNowAmount">₹0</strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Navigation -->
                            <div class="d-flex justify-content-between mt-5 pt-3 border-top">
                                <button type="button" class="btn btn-outline-secondary px-4 rounded-pill" id="prevBtn"
                                    onclick="nextPrev(-1)" style="display:none;">Previous</button>
                                <button type="button" class="btn btn-primary-gradient ms-auto px-5" id="nextBtn"
                                    onclick="nextPrev(1)">Next Step</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Sidebar Summary -->
                <div class="col-lg-4 d-none d-lg-block">
                    <div class="glass-container sticky-top fade-in" style="top: 20px; transition: top 0.3s;">
                        <h5 class="mb-4 fw-bold">Live Summary</h5>

                        <div class="d-flex gap-3 mb-3 pb-3 border-bottom border-light">
                            <div class="summary-icon rounded-circle bg-white shadow-sm p-2 d-flex align-items-center justify-content-center"
                                style="width: 45px; height: 45px;">
                                <i class="fas fa-calendar-alt text-primary"></i>
                            </div>
                            <div>
                                <small class="text-muted d-block text-uppercase"
                                    style="font-size: 0.75rem; letter-spacing: 0.5px;">Date</small>
                                <div id="summaryDate" class="fw-bold text-dark">Select Date</div>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-3 pb-3 border-bottom border-light">
                            <div class="summary-icon rounded-circle bg-white shadow-sm p-2 d-flex align-items-center justify-content-center"
                                style="width: 45px; height: 45px;">
                                <i class="fas fa-map-marker-alt text-danger"></i>
                            </div>
                            <div>
                                <small class="text-muted d-block text-uppercase"
                                    style="font-size: 0.75rem; letter-spacing: 0.5px;">Venue</small>
                                <div id="summaryVenue" class="fw-bold text-dark">Select Venue</div>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-3 pb-3 border-bottom border-light">
                            <div class="summary-icon rounded-circle bg-white shadow-sm p-2 d-flex align-items-center justify-content-center"
                                style="width: 45px; height: 45px;">
                                <i class="fas fa-users text-success"></i>
                            </div>
                            <div>
                                <small class="text-muted d-block text-uppercase"
                                    style="font-size: 0.75rem; letter-spacing: 0.5px;">Guests</small>
                                <div id="summaryGuests" class="fw-bold text-dark">-</div>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-3">
                            <div class="summary-icon rounded-circle bg-white shadow-sm p-2 d-flex align-items-center justify-content-center"
                                style="width: 45px; height: 45px;">
                                <i class="fas fa-box text-warning"></i>
                            </div>
                            <div>
                                <small class="text-muted d-block text-uppercase"
                                    style="font-size: 0.75rem; letter-spacing: 0.5px;">Package</small>
                                <div id="summaryPackage" class="fw-bold text-dark">-</div>
                            </div>
                        </div>

                        <div class="mt-4 p-3 bg-white rounded-3 shadow-sm border text-center">
                            <small class="text-muted text-uppercase tracking-wide fw-bold"
                                style="font-size: 0.7rem;">Estimated Total</small>
                            <div class="price-display text-primary fw-bold mt-1" id="summaryTotal"
                                style="font-size: 1.8rem;">₹0</div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Additional Styles for Specific Elements -->
    <style>
        .hover-shadow:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            background-color: #f8fafc !important;
        }

        .transition-all {
            transition: all 0.3s ease;
        }

        .cursor-pointer {
            cursor: pointer;
        }

        .icon-wrapper {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            color: #64748b;
            transition: all 0.3s;
        }

        .selection-card:hover .icon-wrapper {
            background: #dbeafe;
            color: #2563eb;
        }

        .selection-card.selected .icon-wrapper {
            background: #2563eb;
            color: #fff;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentStep = 0;
        showStep(currentStep);

        function showStep(n) {
            let steps = document.getElementsByClassName("step-content");
            let indicators = document.getElementsByClassName("step");

            for (let i = 0; i < steps.length; i++) steps[i].style.display = "none";
            steps[n].style.display = "block";

            // Button visibility
            let prevBtn = document.getElementById("prevBtn");
            let nextBtn = document.getElementById("nextBtn");

            if (prevBtn) prevBtn.style.display = n == 0 ? "none" : "block";
            if (nextBtn) {
                if (n == (steps.length - 1)) {
                    nextBtn.innerHTML = "Confirm Booking <i class='fas fa-check-circle ms-2'></i>";
                    nextBtn.classList.remove('btn-primary-gradient');
                    nextBtn.classList.add('btn-success', 'shadow');
                } else {
                    nextBtn.innerHTML = "Next Step <i class='fas fa-arrow-right ms-2'></i>";
                    nextBtn.classList.add('btn-primary-gradient');
                    nextBtn.classList.remove('btn-success', 'shadow');
                }
            }

            // Update Indicators
            for (let i = 0; i < indicators.length; i++) {
                indicators[i].classList.remove("active", "completed");
                if (i < n) indicators[i].classList.add("completed");
                if (i == n) indicators[i].classList.add("active");
            }
        }

        function nextPrev(n) {
            let steps = document.getElementsByClassName("step-content");

            // Validate step before moving forward
            if (n == 1 && !validateStep(currentStep)) {
                // Shake animation for error
                steps[currentStep].classList.add('shake-animation');
                setTimeout(() => steps[currentStep].classList.remove('shake-animation'), 500);
                return false;
            }

            // Hide current step
            steps[currentStep].style.display = "none";

            // Increment/Decrement step
            currentStep = currentStep + n;

            // If at the end, submit
            if (currentStep >= steps.length) {
                document.getElementById("bookingForm").submit();
                return false;
            }

            showStep(currentStep);
        }

        function validateStep(stepIndex) {
            let valid = true;
            let currentTab = document.getElementsByClassName("step-content")[stepIndex];
            let inputs = currentTab.querySelectorAll("input[required], select[required]");

            // 1. Check Standard Inputs
            inputs.forEach(input => {
                if (!input.value) {
                    input.classList.add("is-invalid");
                    valid = false;
                } else {
                    input.classList.remove("is-invalid");
                }
            });

            // 2. Custom Validations
            if (stepIndex == 0) { // Event
                // Check if date is selected
                let startDate = document.getElementById('startDate').value;
                let endDate = document.getElementById('endDate').value;
                if (!startDate) valid = false;
                if (startDate && endDate && endDate < startDate) {
                    alert("End date must be after start date");
                    valid = false;
                }
            }

            if (stepIndex == 1) { // Guests
                let guests = parseInt(document.getElementById("guestCount").value) || 0;
                let seating = document.getElementById("seatingInput").value;
                if (!seating) {
                    alert("Please select a seating arrangement");
                    valid = false;
                }

                // Capacity Check
                let venueSelect = document.getElementById("venueSelect");
                let capacity = parseInt(venueSelect.options[venueSelect.selectedIndex]?.dataset.capacity) || 0;
                if (guests > capacity) {
                    alert("Guest count exceeds venue capacity!");
                    valid = false;
                }
            }

            if (stepIndex == 2) { // Package
                if (!document.getElementById("packageInput").value) {
                    alert("Please select a package.");
                    valid = false;
                }
            }

            return valid;
        }

        function selectOption(element, inputId, value) {
            document.getElementById(inputId).value = value;

            // UI Feedback
            let siblings = element.parentElement.children;
            for (let i = 0; i < siblings.length; i++) {
                siblings[i].classList.remove('selected');
                // Reset icon colors if needed, but handled by CSS
            }
            element.classList.add('selected');
        }

        function selectPackage(element, pkgName, price) {
            document.getElementById("packageInput").value = pkgName;
            document.getElementById("packagePrice").value = price;

            // UI Feedback
            let container = element.parentElement;
            let cards = container.getElementsByClassName('selection-card');
            for (let card of cards) {
                card.classList.remove('selected');
            }
            element.classList.add('selected');

            updateCalculations();

            // Update Summary
            document.getElementById("summaryPackage").innerText = pkgName.charAt(0).toUpperCase() + pkgName.slice(1);
        }

        function updateCalculations() {
            // Get Values
            let venueSelect = document.getElementById("venueSelect");
            let venuePrice = parseInt(venueSelect.options[venueSelect.selectedIndex]?.dataset.price) || 0;
            let venueName = venueSelect.options[venueSelect.selectedIndex]?.text.split('(')[0] || "Select Venue";

            let guests = parseInt(document.getElementById("guestCount").value) || 0;
            let pkgPrice = parseInt(document.getElementById("packagePrice").value) || 0;
            let startDate = document.getElementById("startDate").value;

            // Calculations
            let totalPkgCost = guests * pkgPrice;
            let total = venuePrice + totalPkgCost;

            // Update Sidebar
            document.getElementById("summaryVenue").innerText = venueName;
            document.getElementById("summaryGuests").innerText = guests > 0 ? guests : "-";
            document.getElementById("summaryDate").innerText = startDate || "Select Date";
            document.getElementById("summaryTotal").innerText = "₹" + total.toLocaleString();

            // Update Payment Step
            document.getElementById("finalVenueCost").innerText = "₹" + venuePrice.toLocaleString();
            document.getElementById("finalPackageCost").innerText = "₹" + totalPkgCost.toLocaleString();
            document.getElementById("finalTotal").innerText = "₹" + total.toLocaleString();

            // Show/Hide Warning
            let capacity = parseInt(venueSelect.options[venueSelect.selectedIndex]?.dataset.capacity) || 0;
            let warning = document.getElementById("capacityWarning");
            let guestInput = document.getElementById("guestCount");

            if (guests > capacity && venueSelect.value !== "") {
                if (warning) warning.style.display = "block";
                guestInput.classList.add("is-invalid");
            } else {
                if (warning) warning.style.display = "none";
                guestInput.classList.remove("is-invalid");
            }

            updateAdvance();
        }

        function updateAdvance() {
            let totalText = document.getElementById("finalTotal").innerText.replace(/[^0-9]/g, '');
            let total = parseInt(totalText) || 0;
            let percent = document.getElementById("advanceRange").value;

            document.getElementById("advancePercentDisplay").innerText = percent;
            let advance = Math.round(total * (percent / 100));
            document.getElementById("payNowAmount").innerText = "₹" + advance.toLocaleString();
        }

        // Event Listeners for Dynamic Updates
        let startDateEl = document.getElementById("startDate");
        if (startDateEl) {
            startDateEl.addEventListener("change", function () {
                document.getElementById("endDate").min = this.value;
                updateCalculations();
            });
        }

        ['venueSelect', 'guestCount', 'endDate'].forEach(id => {
            let el = document.getElementById(id);
            if (el) {
                el.addEventListener("change", updateCalculations);
                el.addEventListener("input", updateCalculations);
            }
        });

    </script>
    <style>
        @keyframes shake {
            0% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-5px);
            }

            50% {
                transform: translateX(5px);
            }

            75% {
                transform: translateX(-5px);
            }

            100% {
                transform: translateX(0);
            }
        }

        .shake-animation {
            animation: shake 0.4s ease-in-out;
        }
    </style>
</body>

</html>