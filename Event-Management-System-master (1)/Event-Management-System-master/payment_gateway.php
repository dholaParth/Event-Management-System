<?php
include('Database/connect.php');
include('session.php');
include_once('includes/currency.php');

// Check if booking ID is provided
if (!isset($_GET['booking_id'])) {
    header("Location: user_portal.php");
    exit();
}

$booking_id = mysqli_real_escape_string($con, $_GET['booking_id']);

// Get booking details
$booking_query = "SELECT b.*, et.name as event_type_name, v.name as venue_name, p.name as package_name 
		FROM booking b 
		LEFT JOIN event_types et ON b.event_type_id = et.id 
		LEFT JOIN venues v ON b.venue_id = v.id 
		LEFT JOIN packages p ON b.package_id = p.id 
		WHERE b.id = '$booking_id' AND b.email = '{$_SESSION['email']}'";
$booking_result = mysqli_query($con, $booking_query);

if (!$booking_result || mysqli_num_rows($booking_result) == 0) {
    header("Location: user_portal.php");
    exit();
}

$booking = mysqli_fetch_assoc($booking_result);

$message = '';
$message_type = '';

// Handle payment processing
if (isset($_POST['process_payment'])) {
    $payment_type = mysqli_real_escape_string($con, $_POST['payment_type']);
    $amount_inr = mysqli_real_escape_string($con, $_POST['amount']);

    // Convert INR amount back to USD for database storage
    $amount = $amount_inr / USD_TO_INR_RATE;
    $transaction_id = 'TXN_' . time() . '_' . rand(1000, 9999);
    $status = 'completed'; // In real implementation, this would come from payment gateway

    // Insert payment record
    $payment_query = "INSERT INTO payments (booking_id, amount, payment_type, transaction_id, status, notes) 
			VALUES ('$booking_id', '$amount', '$payment_type', '$transaction_id', '$status', 'Payment processed successfully')";

    if (mysqli_query($con, $payment_query)) {
        // Update booking with payment
        $new_advance = $booking['advance_paid'] + $amount;
        $new_remaining = $booking['remaining_amount'] - $amount;

        $update_booking = "UPDATE booking SET advance_paid = '$new_advance', remaining_amount = '$new_remaining' WHERE id = '$booking_id'";

        if (mysqli_query($con, $update_booking)) {
            $message = "Payment processed successfully! Transaction ID: " . $transaction_id;
            $message_type = "success";

            // Refresh booking data
            $booking_result = mysqli_query($con, $booking_query);
            $booking = mysqli_fetch_assoc($booking_result);
        } else {
            $message = "Payment processed but failed to update booking. Please contact support.";
            $message_type = "error";
        }
    } else {
        $message = "Payment processing failed. Please try again.";
        $message_type = "error";
    }
}

// Get payment history
$payments_query = "SELECT * FROM payments WHERE booking_id = '$booking_id' ORDER BY payment_date DESC";
$payments_result = mysqli_query($con, $payments_query);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway - Event Management System</title>
    <link href="css/bootstrap.css" rel="stylesheet">
    <link href="css/font-awesome.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <style>
        .payment-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }

        .payment-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border-left: 5px solid #007bff;
        }

        .booking-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .payment-method {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .payment-method:hover {
            border-color: #007bff;
            background: #f8f9ff;
        }

        .payment-method.selected {
            border-color: #007bff;
            background: #e7f3ff;
        }

        .payment-method i {
            font-size: 2em;
            color: #007bff;
            margin-bottom: 10px;
        }

        .amount-input {
            font-size: 1.5em;
            font-weight: bold;
            text-align: center;
        }

        .payment-history {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .payment-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
        }

        .payment-item:last-child {
            border-bottom: none;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: bold;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-failed {
            background: #f8d7da;
            color: #721c24;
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

        .btn-pay {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
            padding: 15px 30px;
            font-size: 1.1em;
            font-weight: bold;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .btn-pay:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
            color: white;
        }
    </style>
</head>

<body>
    <?php include("header.php"); ?>

    <div class="payment-container">
        <h2 class="text-center mb-4"><i class="fa fa-credit-card"></i> Payment Gateway</h2>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Booking Summary -->
        <div class="booking-summary">
            <h4><i class="fa fa-calendar-check"></i> Booking Summary</h4>
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Booking ID:</strong> #<?php echo $booking['id']; ?></p>
                    <p><strong>Event:</strong> <?php echo htmlspecialchars($booking['thm_nm']); ?></p>
                    <p><strong>Venue:</strong> <?php echo htmlspecialchars($booking['venue_name'] ?: 'N/A'); ?></p>
                    <p><strong>Event Date:</strong> <?php echo date('M d, Y', strtotime($booking['start_date'])); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Total Amount:</strong> <?php echo format_inr($booking['total_amount'], 2); ?></p>
                    <p><strong>Advance Paid:</strong> <?php echo format_inr($booking['advance_paid'], 2); ?></p>
                    <p><strong>Remaining:</strong> <?php echo format_inr($booking['remaining_amount'], 2); ?></p>
                    <p><strong>Status:</strong> <span
                            class="badge badge-info"><?php echo ucfirst($booking['booking_status']); ?></span></p>
                </div>
            </div>
        </div>

        <?php if ($booking['remaining_amount'] > 0): ?>
            <!-- Payment Form -->
            <div class="payment-card">
                <h4><i class="fa fa-money-bill-wave"></i> Make Payment</h4>

                <form method="post" id="paymentForm">
                    <div class="form-group">
                        <label><strong>Payment Amount</strong></label>
                        <div class="row">
                            <div class="col-md-6">
                                <?php $remaining_inr = usd_to_inr_value($booking['remaining_amount']); ?>
                                <input type="number" name="amount" id="amount" class="form-control amount-input" min="1"
                                    max="<?php echo number_format($remaining_inr, 2, '.', ''); ?>" step="0.01"
                                    value="<?php echo number_format($remaining_inr, 2, '.', ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <p class="form-control-static">Maximum:
                                    <?php echo format_inr($booking['remaining_amount'], 2); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><strong>Select Payment Method</strong></label>
                        <div class="payment-methods">
                            <div class="payment-method" data-method="credit_card">
                                <i class="fa fa-credit-card"></i>
                                <h6>Credit Card</h6>
                                <small>Visa, MasterCard, Amex</small>
                            </div>
                            <div class="payment-method" data-method="debit_card">
                                <i class="fa fa-credit-card"></i>
                                <h6>Debit Card</h6>
                                <small>Bank Debit Card</small>
                            </div>
                            <div class="payment-method" data-method="net_banking">
                                <i class="fa fa-university"></i>
                                <h6>Net Banking</h6>
                                <small>Online Banking</small>
                            </div>
                            <div class="payment-method" data-method="upi">
                                <i class="fa fa-mobile-alt"></i>
                                <h6>UPI</h6>
                                <small>Google Pay, PhonePe</small>
                            </div>
                            <div class="payment-method" data-method="wallet">
                                <i class="fa fa-wallet"></i>
                                <h6>Digital Wallet</h6>
                                <small>Paytm, MobiKwik</small>
                            </div>
                            <div class="payment-method" data-method="bank_transfer">
                                <i class="fa fa-exchange-alt"></i>
                                <h6>Bank Transfer</h6>
                                <small>NEFT, RTGS</small>
                            </div>
                        </div>
                        <input type="hidden" name="payment_type" id="payment_type" required>
                    </div>

                    <div class="text-center mt-4">
                        <button type="submit" name="process_payment" class="btn btn-pay btn-lg">
                            <i class="fa fa-lock"></i> Process Payment
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="payment-card text-center">
                <i class="fa fa-check-circle fa-3x text-success mb-3"></i>
                <h4>Payment Complete!</h4>
                <p class="text-muted">This booking has been fully paid. Thank you for your payment!</p>
                <a href="user_portal.php" class="btn btn-primary">Back to Dashboard</a>
            </div>
        <?php endif; ?>

        <!-- Payment History -->
        <div class="payment-history">
            <h4><i class="fa fa-history"></i> Payment History</h4>
            <?php if (mysqli_num_rows($payments_result) == 0): ?>
                <p class="text-muted text-center py-3">No payments made yet.</p>
            <?php else: ?>
                <?php while ($payment = mysqli_fetch_assoc($payments_result)): ?>
                    <div class="payment-item">
                        <div>
                            <strong><?php echo format_inr($payment['amount'], 2); ?></strong><br>
                            <small class="text-muted">
                                <?php echo date('M d, Y H:i', strtotime($payment['payment_date'])); ?>
                                <br>Transaction ID: <?php echo htmlspecialchars($payment['transaction_id']); ?>
                            </small>
                        </div>
                        <div class="text-right">
                            <span class="status-badge status-<?php echo $payment['status']; ?>">
                                <?php echo ucfirst($payment['status']); ?>
                            </span><br>
                            <small
                                class="text-muted"><?php echo ucfirst(str_replace('_', ' ', $payment['payment_type'])); ?></small>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>

        <div class="text-center mt-4">
            <a href="user_portal.php" class="btn btn-secondary">
                <i class="fa fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="js/bootstrap.js"></script>
    <script>
        $(document).ready(function () {
            // Payment method selection
            $('.payment-method').click(function () {
                $('.payment-method').removeClass('selected');
                $(this).addClass('selected');
                $('#payment_type').val($(this).data('method'));
            });

            // Form validation
            $('#paymentForm').submit(function (e) {
                if (!$('#payment_type').val()) {
                    e.preventDefault();
                    alert('Please select a payment method.');
                    return false;
                }

                var amount = parseFloat($('#amount').val());
                // maxAmount in INR for client-side validation
                var maxAmount = <?php echo json_encode(floatval(number_format($remaining_inr, 2, '.', ''))); ?>;

                if (amount > maxAmount) {
                    e.preventDefault();
                    alert('Payment amount cannot exceed remaining balance.');
                    return false;
                }

                if (amount <= 0) {
                    e.preventDefault();
                    alert('Payment amount must be greater than zero.');
                    return false;
                }

                // Show confirmation
                if (!confirm('Are you sure you want to process this payment?')) {
                    e.preventDefault();
                    return false;
                }
            });

            // Amount validation
            $('#amount').on('input', function () {
                var amount = parseFloat($(this).val());
                var maxAmount = <?php echo number_format($remaining_inr, 2, '.', ''); ?>;

                if (amount > maxAmount) {
                    $(this).val(maxAmount);
                }

                if (amount <= 0) {
                    $(this).val('');
                }
            });
        });
    </script>

    <?php include("footer.php"); ?>
</body>

</html>