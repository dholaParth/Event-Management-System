<?php
	include_once("header.php");
	include('../Database/connect.php');
	include('session.php');
	
	$message = '';
	$message_type = '';
	
	// Handle form submission
	if(isset($_POST['submit'])) {
		$name = mysqli_real_escape_string($con, $_POST['name']);
		$description = mysqli_real_escape_string($con, $_POST['description']);
		$min_price = mysqli_real_escape_string($con, $_POST['min_price']);
		$max_price = mysqli_real_escape_string($con, $_POST['max_price']);
		$category = mysqli_real_escape_string($con, $_POST['category']);
		$is_active = isset($_POST['is_active']) ? 1 : 0;
		
		$query = "INSERT INTO services (name, description, min_price, max_price, category, is_active) VALUES ('$name', '$description', '$min_price', '$max_price', '$category', '$is_active')";
		
		if(mysqli_query($con, $query)) {
			$message = "Service added successfully!";
			$message_type = "success";
		} else {
			$message = "Error adding service: " . mysqli_error($con);
			$message_type = "error";
		}
	}
	
	// Handle service update
	if(isset($_POST['update'])) {
		$id = mysqli_real_escape_string($con, $_POST['service_id']);
		$name = mysqli_real_escape_string($con, $_POST['name']);
		$description = mysqli_real_escape_string($con, $_POST['description']);
		$min_price = mysqli_real_escape_string($con, $_POST['min_price']);
		$max_price = mysqli_real_escape_string($con, $_POST['max_price']);
		$category = mysqli_real_escape_string($con, $_POST['category']);
		$is_active = isset($_POST['is_active']) ? 1 : 0;
		
		$query = "UPDATE services SET name = '$name', description = '$description', min_price = '$min_price', max_price = '$max_price', category = '$category', is_active = '$is_active' WHERE id = '$id'";
		
		if(mysqli_query($con, $query)) {
			$message = "Service updated successfully!";
			$message_type = "success";
		} else {
			$message = "Error updating service: " . mysqli_error($con);
			$message_type = "error";
		}
	}
	
	// Handle service deletion
	if(isset($_GET['delete'])) {
		$id = mysqli_real_escape_string($con, $_GET['delete']);
		$query = "UPDATE services SET is_active = 0 WHERE id = '$id'";
		
		if(mysqli_query($con, $query)) {
			$message = "Service deactivated successfully!";
			$message_type = "success";
		} else {
			$message = "Error deactivating service: " . mysqli_error($con);
			$message_type = "error";
		}
	}
	
	// Handle service activation
	if(isset($_GET['activate'])) {
		$id = mysqli_real_escape_string($con, $_GET['activate']);
		$query = "UPDATE services SET is_active = 1 WHERE id = '$id'";
		
		if(mysqli_query($con, $query)) {
			$message = "Service activated successfully!";
			$message_type = "success";
		} else {
			$message = "Error activating service: " . mysqli_error($con);
			$message_type = "error";
		}
	}
	
	// Get service for editing
	$edit_service = null;
	if(isset($_GET['edit'])) {
		$id = mysqli_real_escape_string($con, $_GET['edit']);
		$query = "SELECT * FROM services WHERE id = '$id'";
		$result = mysqli_query($con, $query);
		if($result && mysqli_num_rows($result) > 0) {
			$edit_service = mysqli_fetch_assoc($result);
		}
	}
	
	// Get all services
	$services_query = "SELECT * FROM services ORDER BY category, name";
	$services_result = mysqli_query($con, $services_query);
	
	// Get unique categories
	$categories_query = "SELECT DISTINCT category FROM services WHERE category IS NOT NULL ORDER BY category";
	$categories_result = mysqli_query($con, $categories_query);
?>

<style>
.service-form {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.service-card {
    background: white;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-left: 4px solid #007bff;
}

.service-card.inactive {
    border-left-color: #dc3545;
    opacity: 0.7;
}

.status-active {
    color: #28a745;
    font-weight: bold;
}

.status-inactive {
    color: #dc3545;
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

.category-badge {
    background: #17a2b8;
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.8em;
    font-weight: bold;
}

.price-range {
    background: #e9ecef;
    padding: 8px 12px;
    border-radius: 5px;
    font-weight: bold;
    color: #007bff;
}

.category-section {
    margin-bottom: 30px;
}

.category-title {
    background: #007bff;
    color: white;
    padding: 10px 15px;
    border-radius: 5px;
    margin-bottom: 15px;
    font-weight: bold;
}
</style>

<div class="codes">
    <div class="container">
        <h3 class="w3ls-hdg" align="center">Services Management</h3>
        
        <?php if($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Add/Edit Service Form -->
        <div class="service-form">
            <h4><?php echo $edit_service ? 'Edit Service' : 'Add New Service'; ?></h4>
            <form method="post">
                <?php if($edit_service): ?>
                    <input type="hidden" name="service_id" value="<?php echo $edit_service['id']; ?>">
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Service Name *</label>
                            <input type="text" name="name" class="form-control" required 
                                   value="<?php echo $edit_service ? htmlspecialchars($edit_service['name']) : ''; ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category" class="form-control" required>
                                <option value="">Select Category</option>
                                <option value="Food & Beverage" <?php echo ($edit_service && $edit_service['category'] == 'Food & Beverage') ? 'selected' : ''; ?>>Food & Beverage</option>
                                <option value="Media" <?php echo ($edit_service && $edit_service['category'] == 'Media') ? 'selected' : ''; ?>>Media</option>
                                <option value="Design" <?php echo ($edit_service && $edit_service['category'] == 'Design') ? 'selected' : ''; ?>>Design</option>
                                <option value="Entertainment" <?php echo ($edit_service && $edit_service['category'] == 'Entertainment') ? 'selected' : ''; ?>>Entertainment</option>
                                <option value="Stationery" <?php echo ($edit_service && $edit_service['category'] == 'Stationery') ? 'selected' : ''; ?>>Stationery</option>
                                <option value="Logistics" <?php echo ($edit_service && $edit_service['category'] == 'Logistics') ? 'selected' : ''; ?>>Logistics</option>
                                <option value="Gifts" <?php echo ($edit_service && $edit_service['category'] == 'Gifts') ? 'selected' : ''; ?>>Gifts</option>
                                <option value="Other" <?php echo ($edit_service && $edit_service['category'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"><?php echo $edit_service ? htmlspecialchars($edit_service['description']) : ''; ?></textarea>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Minimum Price *</label>
                            <input type="number" name="min_price" class="form-control" required min="0" step="0.01" 
                                   value="<?php echo $edit_service ? $edit_service['min_price'] : ''; ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Maximum Price *</label>
                            <input type="number" name="max_price" class="form-control" required min="0" step="0.01" 
                                   value="<?php echo $edit_service ? $edit_service['max_price'] : ''; ?>">
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_active" value="1" 
                               <?php echo ($edit_service && $edit_service['is_active']) || !$edit_service ? 'checked' : ''; ?>>
                        Active
                    </label>
                </div>
                
                <div class="form-group">
                    <?php if($edit_service): ?>
                        <button type="submit" name="update" class="btn btn-primary">Update Service</button>
                        <a href="manage_services.php" class="btn btn-secondary">Cancel</a>
                    <?php else: ?>
                        <button type="submit" name="submit" class="btn btn-primary">Add Service</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Services List -->
        <h4>Existing Services</h4>
        
        <?php
        $current_category = '';
        $services_by_category = [];
        
        // Group services by category
        while($service = mysqli_fetch_assoc($services_result)) {
            $services_by_category[$service['category']][] = $service;
        }
        
        foreach($services_by_category as $category => $services):
        ?>
            <div class="category-section">
                <div class="category-title">
                    <i class="fa fa-tag"></i> <?php echo htmlspecialchars($category); ?> 
                    <span class="badge badge-light ml-2"><?php echo count($services); ?> services</span>
                </div>
                
                <div class="row">
                    <?php foreach($services as $service): ?>
                        <div class="col-md-6">
                            <div class="service-card <?php echo !$service['is_active'] ? 'inactive' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5><?php echo htmlspecialchars($service['name']); ?></h5>
                                    <span class="category-badge"><?php echo htmlspecialchars($service['category']); ?></span>
                                </div>
                                
                                <?php if($service['description']): ?>
                                    <p><?php echo htmlspecialchars($service['description']); ?></p>
                                <?php endif; ?>
                                
                                <div class="price-range mb-3">
                                    <i class="fa fa-money-bill-wave"></i> 
                                    <?php echo format_inr($service['min_price'], 2); ?> - 
                                    <?php echo format_inr($service['max_price'], 2); ?>
                                </div>
                                
                                <p><strong>Status:</strong> 
                                    <span class="<?php echo $service['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $service['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </p>
                                
                                <div class="mt-3">
                                    <a href="manage_services.php?edit=<?php echo $service['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <?php if($service['is_active']): ?>
                                        <a href="manage_services.php?delete=<?php echo $service['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Are you sure you want to deactivate this service?')">Deactivate</a>
                                    <?php else: ?>
                                        <a href="manage_services.php?activate=<?php echo $service['id']; ?>" 
                                           class="btn btn-sm btn-success" 
                                           onclick="return confirm('Are you sure you want to activate this service?')">Activate</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include_once("footer.php"); ?>
