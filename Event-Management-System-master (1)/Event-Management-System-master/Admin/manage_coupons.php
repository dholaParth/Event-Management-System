<?php
	include_once("header.php");
	include('../Database/connect.php');
	include('session.php');
	
	$message = '';
	$message_type = '';
	
	// Handle form submission
	if(isset($_POST['submit'])) {
		$code = strtoupper(mysqli_real_escape_string($con, $_POST['code']));
		$discount_type = mysqli_real_escape_string($con, $_POST['discount_type']);
		$discount_value = mysqli_real_escape_string($con, $_POST['discount_value']);
		$min_amount = mysqli_real_escape_string($con, $_POST['min_amount']);
		$max_discount = !empty($_POST['max_discount']) ? mysqli_real_escape_string($con, $_POST['max_discount']) : NULL;
		$expiry_date = mysqli_real_escape_string($con, $_POST['expiry_date']);
		$usage_limit = !empty($_POST['usage_limit']) ? mysqli_real_escape_string($con, $_POST['usage_limit']) : NULL;
		$is_active = isset($_POST['is_active']) ? 1 : 0;
		
		// Check if coupon code already exists
		$check_query = "SELECT id FROM coupons WHERE code = '$code'";
		$check_result = mysqli_query($con, $check_query);
		
		if(mysqli_num_rows($check_result) > 0) {
			$message = "Coupon code already exists!";
			$message_type = "error";
		} else {
			$query = "INSERT INTO coupons (code, discount_type, discount_value, min_amount, max_discount, expiry_date, usage_limit, is_active) VALUES ('$code', '$discount_type', '$discount_value', '$min_amount', '$max_discount', '$expiry_date', '$usage_limit', '$is_active')";
			
			if(mysqli_query($con, $query)) {
				$message = "Coupon added successfully!";
				$message_type = "success";
			} else {
				$message = "Error adding coupon: " . mysqli_error($con);
				$message_type = "error";
			}
		}
	}
	
	// Handle coupon update
	if(isset($_POST['update'])) {
		$id = mysqli_real_escape_string($con, $_POST['coupon_id']);
		$code = strtoupper(mysqli_real_escape_string($con, $_POST['code']));
		$discount_type = mysqli_real_escape_string($con, $_POST['discount_type']);
		$discount_value = mysqli_real_escape_string($con, $_POST['discount_value']);
		$min_amount = mysqli_real_escape_string($con, $_POST['min_amount']);
		$max_discount = !empty($_POST['max_discount']) ? mysqli_real_escape_string($con, $_POST['max_discount']) : NULL;
		$expiry_date = mysqli_real_escape_string($con, $_POST['expiry_date']);
		$usage_limit = !empty($_POST['usage_limit']) ? mysqli_real_escape_string($con, $_POST['usage_limit']) : NULL;
		$is_active = isset($_POST['is_active']) ? 1 : 0;
		
		// Check if coupon code already exists (excluding current coupon)
		$check_query = "SELECT id FROM coupons WHERE code = '$code' AND id != '$id'";
		$check_result = mysqli_query($con, $check_query);
		
		if(mysqli_num_rows($check_result) > 0) {
			$message = "Coupon code already exists!";
			$message_type = "error";
		} else {
			$query = "UPDATE coupons SET code = '$code', discount_type = '$discount_type', discount_value = '$discount_value', min_amount = '$min_amount', max_discount = '$max_discount', expiry_date = '$expiry_date', usage_limit = '$usage_limit', is_active = '$is_active' WHERE id = '$id'";
			
			if(mysqli_query($con, $query)) {
				$message = "Coupon updated successfully!";
				$message_type = "success";
			} else {
				$message = "Error updating coupon: " . mysqli_error($con);
				$message_type = "error";
			}
		}
	}
	
	// Handle coupon deletion
	if(isset($_GET['delete'])) {
		$id = mysqli_real_escape_string($con, $_GET['delete']);
		$query = "UPDATE coupons SET is_active = 0 WHERE id = '$id'";
		
		if(mysqli_query($con, $query)) {
			$message = "Coupon deactivated successfully!";
			$message_type = "success";
		} else {
			$message = "Error deactivating coupon: " . mysqli_error($con);
			$message_type = "error";
		}
	}
	
	// Handle coupon activation
	if(isset($_GET['activate'])) {
		$id = mysqli_real_escape_string($con, $_GET['activate']);
		$query = "UPDATE coupons SET is_active = 1 WHERE id = '$id'";
		
		if(mysqli_query($con, $query)) {
			$message = "Coupon activated successfully!";
			$message_type = "success";
		} else {
			$message = "Error activating coupon: " . mysqli_error($con);
			$message_type = "error";
		}
	}
	
	// Get coupon for editing
	$edit_coupon = null;
	if(isset($_GET['edit'])) {
		$id = mysqli_real_escape_string($con, $_GET['edit']);
		$query = "SELECT * FROM coupons WHERE id = '$id'";
		$result = mysqli_query($con, $query);
		if($result && mysqli_num_rows($result) > 0) {
			$edit_coupon = mysqli_fetch_assoc($result);
		}
	}
	
	// Get all coupons
	$coupons_query = "SELECT * FROM coupons ORDER BY created_at DESC";
	$coupons_result = mysqli_query($con, $coupons_query);
?>

<style>
.coupon-form {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.coupon-card {
    background: white;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-left: 4px solid #28a745;
}

.coupon-card.inactive {
    border-left-color: #dc3545;
    opacity: 0.7;
}

.coupon-card.expired {
    border-left-color: #ffc107;
    background: #fff3cd;
}

.status-active {
    color: #28a745;
    font-weight: bold;
}

.status-inactive {
    color: #dc3545;
    font-weight: bold;
}

.status-expired {
    color: #856404;
    font-weight: bold;
}

.message {
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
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

.coupon-code {
    background: #007bff;
    color: white;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 1.1em;
    font-weight: bold;
    font-family: monospace;
}

.discount-badge {
    background: #28a745;
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.9em;
    font-weight: bold;
}

.usage-progress {
    height: 8px;
    background: #e9ecef;
    border-radius: 4px;
    overflow: hidden;
    margin-top: 5px;
}

.usage-bar {
    height: 100%;
    background: #007bff;
    transition: width 0.3s ease;
}

.expiry-warning {
    background: #fff3cd;
    color: #856404;
    padding: 5px 10px;
    border-radius: 5px;
    font-size: 0.9em;
    margin-top: 10px;
}
</style>

<div class="codes">
    <div class="container">
        <h3 class="w3ls-hdg" align="center">Coupon Management</h3>
        
        <?php if($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Add/Edit Coupon Form -->
        <div class="coupon-form">
            <h4><?php echo $edit_coupon ? 'Edit Coupon' : 'Add New Coupon'; ?></h4>
            <form method="post">
                <?php if($edit_coupon): ?>
                    <input type="hidden" name="coupon_id" value="<?php echo $edit_coupon['id']; ?>">
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Coupon Code *</label>
                            <input type="text" name="code" class="form-control" required 
                                   style="text-transform: uppercase; font-family: monospace;"
                                   value="<?php echo $edit_coupon ? htmlspecialchars($edit_coupon['code']) : ''; ?>">
                            <small class="text-muted">Will be automatically converted to uppercase</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Discount Type *</label>
                            <select name="discount_type" class="form-control" required>
                                <option value="">Select Type</option>
                                <option value="percentage" <?php echo ($edit_coupon && $edit_coupon['discount_type'] == 'percentage') ? 'selected' : ''; ?>>Percentage (%)</option>
                                <option value="fixed" <?php echo ($edit_coupon && $edit_coupon['discount_type'] == 'fixed') ? 'selected' : ''; ?>>Fixed Amount ($)</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Discount Value *</label>
                            <input type="number" name="discount_value" class="form-control" required min="0" step="0.01" 
                                   value="<?php echo $edit_coupon ? $edit_coupon['discount_value'] : ''; ?>">
                            <small class="text-muted">Enter percentage (e.g., 15) or fixed amount (e.g., 50)</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Minimum Amount *</label>
                            <input type="number" name="min_amount" class="form-control" required min="0" step="0.01" 
                                   value="<?php echo $edit_coupon ? $edit_coupon['min_amount'] : ''; ?>">
                            <small class="text-muted">Minimum order amount to use this coupon</small>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Maximum Discount (Optional)</label>
                            <input type="number" name="max_discount" class="form-control" min="0" step="0.01" 
                                   value="<?php echo $edit_coupon ? $edit_coupon['max_discount'] : ''; ?>">
                            <small class="text-muted">Maximum discount amount (for percentage coupons)</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Usage Limit (Optional)</label>
                            <input type="number" name="usage_limit" class="form-control" min="1" 
                                   value="<?php echo $edit_coupon ? $edit_coupon['usage_limit'] : ''; ?>">
                            <small class="text-muted">Maximum number of times this coupon can be used</small>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Expiry Date *</label>
                            <input type="date" name="expiry_date" class="form-control" required 
                                   value="<?php echo $edit_coupon ? $edit_coupon['expiry_date'] : ''; ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="mt-4">
                                <input type="checkbox" name="is_active" value="1" 
                                       <?php echo ($edit_coupon && $edit_coupon['is_active']) || !$edit_coupon ? 'checked' : ''; ?>>
                                Active
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <?php if($edit_coupon): ?>
                        <button type="submit" name="update" class="btn btn-primary">Update Coupon</button>
                        <a href="manage_coupons.php" class="btn btn-secondary">Cancel</a>
                    <?php else: ?>
                        <button type="submit" name="submit" class="btn btn-primary">Add Coupon</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Coupons List -->
        <h4>Existing Coupons</h4>
        <div class="row">
            <?php while($coupon = mysqli_fetch_assoc($coupons_result)): 
                $is_expired = strtotime($coupon['expiry_date']) < time();
                $usage_percentage = $coupon['usage_limit'] ? ($coupon['used_count'] / $coupon['usage_limit']) * 100 : 0;
            ?>
                <div class="col-md-6">
                    <div class="coupon-card <?php echo !$coupon['is_active'] ? 'inactive' : ($is_expired ? 'expired' : ''); ?>">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="coupon-code"><?php echo htmlspecialchars($coupon['code']); ?></span>
                            <span class="discount-badge">
                                <?php if($coupon['discount_type'] == 'percentage'): ?>
                                    <?php echo $coupon['discount_value']; ?>% OFF
                                <?php else: ?>
                                    <?php echo format_inr($coupon['discount_value'], 2); ?> OFF
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <p><strong>Type:</strong> <?php echo ucfirst($coupon['discount_type']); ?></p>
                        <p><strong>Minimum Amount:</strong> <?php echo format_inr($coupon['min_amount'], 2); ?></p>
                        
                        <?php if($coupon['max_discount']): ?>
                            <p><strong>Max Discount:</strong> <?php echo format_inr($coupon['max_discount'], 2); ?></p>
                        <?php endif; ?>
                        
                        <p><strong>Expiry Date:</strong> <?php echo date('M d, Y', strtotime($coupon['expiry_date'])); ?></p>
                        
                        <?php if($coupon['usage_limit']): ?>
                            <p><strong>Usage:</strong> <?php echo $coupon['used_count']; ?> / <?php echo $coupon['usage_limit']; ?></p>
                            <div class="usage-progress">
                                <div class="usage-bar" style="width: <?php echo min($usage_percentage, 100); ?>%"></div>
                            </div>
                        <?php else: ?>
                            <p><strong>Usage:</strong> <?php echo $coupon['used_count']; ?> times (unlimited)</p>
                        <?php endif; ?>
                        
                        <p><strong>Status:</strong> 
                            <span class="<?php echo $is_expired ? 'status-expired' : ($coupon['is_active'] ? 'status-active' : 'status-inactive'); ?>">
                                <?php echo $is_expired ? 'Expired' : ($coupon['is_active'] ? 'Active' : 'Inactive'); ?>
                            </span>
                        </p>
                        
                        <?php if($is_expired): ?>
                            <div class="expiry-warning">
                                <i class="fa fa-exclamation-triangle"></i> This coupon has expired
                            </div>
                        <?php endif; ?>
                        
                        <div class="mt-3">
                            <a href="manage_coupons.php?edit=<?php echo $coupon['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                            <?php if($coupon['is_active']): ?>
                                <a href="manage_coupons.php?delete=<?php echo $coupon['id']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   onclick="return confirm('Are you sure you want to deactivate this coupon?')">Deactivate</a>
                            <?php else: ?>
                                <a href="manage_coupons.php?activate=<?php echo $coupon['id']; ?>" 
                                   class="btn btn-sm btn-success" 
                                   onclick="return confirm('Are you sure you want to activate this coupon?')">Activate</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<?php include_once("footer.php"); ?>
