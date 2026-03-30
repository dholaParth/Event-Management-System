<?php
include('../Database/connect.php');
include('session.php');

$message = '';
$message_type = '';

// Handle form submission
if (isset($_POST['submit'])) {
    $name = mysqli_real_escape_string($con, $_POST['name']);
    $capacity = mysqli_real_escape_string($con, $_POST['capacity']);
    $location = mysqli_real_escape_string($con, $_POST['location']);
    $rental_cost = mysqli_real_escape_string($con, $_POST['rental_cost']);
    $description = mysqli_real_escape_string($con, $_POST['description']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Handle image upload
    $image_name = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image_name = time() . '_' . $_FILES['image']['name'];
        move_uploaded_file($_FILES['image']['tmp_name'], "../images/venues/" . $image_name);
    }

    $query = "INSERT INTO venues (name, capacity, location, rental_cost, description, image, is_active) VALUES ('$name', '$capacity', '$location', '$rental_cost', '$description', '$image_name', '$is_active')";

    if (mysqli_query($con, $query)) {
        $message = "Venue added successfully!";
        $message_type = "success";
    } else {
        $message = "Error adding venue: " . mysqli_error($con);
        $message_type = "error";
    }
}

// Handle venue update
if (isset($_POST['update'])) {
    $id = mysqli_real_escape_string($con, $_POST['venue_id']);
    $name = mysqli_real_escape_string($con, $_POST['name']);
    $capacity = mysqli_real_escape_string($con, $_POST['capacity']);
    $location = mysqli_real_escape_string($con, $_POST['location']);
    $rental_cost = mysqli_real_escape_string($con, $_POST['rental_cost']);
    $description = mysqli_real_escape_string($con, $_POST['description']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Handle image update
    $image_query = "";
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image_name = time() . '_' . $_FILES['image']['name'];
        move_uploaded_file($_FILES['image']['tmp_name'], "../images/venues/" . $image_name);
        $image_query = ", image = '$image_name'";
    }

    $query = "UPDATE venues SET name = '$name', capacity = '$capacity', location = '$location', rental_cost = '$rental_cost', description = '$description', is_active = '$is_active' $image_query WHERE id = '$id'";

    if (mysqli_query($con, $query)) {
        $message = "Venue updated successfully!";
        $message_type = "success";
    } else {
        $message = "Error updating venue: " . mysqli_error($con);
        $message_type = "error";
    }
}

// Handle Status Toggle (Deactivate/Activate)
if (isset($_GET['toggle_status'])) {
    $id = mysqli_real_escape_string($con, $_GET['toggle_status']);
    $current_status = mysqli_query($con, "SELECT is_active FROM venues WHERE id='$id'");
    $status_row = mysqli_fetch_assoc($current_status);
    $new_status = $status_row['is_active'] ? 0 : 1;
    $status_msg = $new_status ? "activated" : "deactivated";

    $query = "UPDATE venues SET is_active = $new_status WHERE id = '$id'";

    if (mysqli_query($con, $query)) {
        // Redirect to avoid resubmission
        echo "<script>window.location='manage_venues.php?msg=Venue $status_msg successfully&type=success';</script>";
        exit;
    } else {
        $message = "Error changing status: " . mysqli_error($con);
        $message_type = "error";
    }
}

// Handle Permanent Deletion
if (isset($_GET['delete_permanent'])) {
    $id = mysqli_real_escape_string($con, $_GET['delete_permanent']);

    // First get image to delete file
    $img_q = mysqli_query($con, "SELECT image FROM venues WHERE id='$id'");
    $img_r = mysqli_fetch_assoc($img_q);
    if ($img_r && $img_r['image'] && file_exists("../images/venues/" . $img_r['image'])) {
        unlink("../images/venues/" . $img_r['image']);
    }

    $query = "DELETE FROM venues WHERE id = '$id'";

    if (mysqli_query($con, $query)) {
        echo "<script>window.location='manage_venues.php?msg=Venue deleted permanently&type=success';</script>";
        exit;
    } else {
        $message = "Error deleting venue: " . mysqli_error($con);
        $message_type = "error";
    }
}

// Get message from URL
if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
    $message_type = htmlspecialchars($_GET['type']);
}

// Get venue for editing
$edit_venue = null;
if (isset($_GET['edit'])) {
    $id = mysqli_real_escape_string($con, $_GET['edit']);
    $query = "SELECT * FROM venues WHERE id = '$id'";
    $result = mysqli_query($con, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $edit_venue = mysqli_fetch_assoc($result);
    }
}

// Get all venues
$venues_query = "SELECT * FROM venues ORDER BY created_at DESC";
$venues_result = mysqli_query($con, $venues_query);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Manage Venues - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/admin_modern.css" rel="stylesheet">
    <style>
        /* Global Box Sizing Reset for this page */
        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        .layout-grid {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 2rem;
            align-items: start;
        }

        @media (max-width: 1024px) {
            .layout-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--heading-color);
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-family: inherit;
            transition: all 0.2s;
            box-sizing: border-box;
            /* Explicitly ensure border-box */
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .venue-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-active {
            background-color: #dcfce7;
            color: #166534;
        }

        .status-inactive {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
        }

        .btn-edit {
            background: rgba(59, 130, 246, 0.1);
            color: #2563eb;
        }

        .btn-edit:hover {
            background: #2563eb;
            color: #fff;
        }

        .btn-toggle-on {
            background: rgba(22, 163, 74, 0.1);
            color: #16a34a;
        }

        .btn-toggle-on:hover {
            background: #16a34a;
            color: #fff;
        }

        .btn-toggle-off {
            background: rgba(234, 179, 8, 0.1);
            color: #ca8a04;
        }

        .btn-toggle-off:hover {
            background: #ca8a04;
            color: #fff;
        }

        .btn-delete {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
        }

        .btn-delete:hover {
            background: #dc2626;
            color: #fff;
        }

        /* Modern Table Adjustments */
        .modern-table th {
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            color: var(--secondary-color);
            background: #f8fafc;
            padding: 1rem;
        }

        .modern-table td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .modern-table tr:last-child td {
            border-bottom: none;
        }

        /* Toggle Switch Style */
        .switch {
            position: relative;
            display: inline-block;
            width: 36px;
            height: 20px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            -webkit-transition: .4s;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 14px;
            width: 14px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            -webkit-transition: .4s;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked+.slider {
            background-color: #2563eb;
        }

        input:focus+.slider {
            box-shadow: 0 0 1px #2563eb;
        }

        input:checked+.slider:before {
            -webkit-transform: translateX(16px);
            -ms-transform: translateX(16px);
            transform: translateX(16px);
        }

        /* NEW FORM STYLES */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--heading-color);
            font-size: 0.9rem;
        }

        .custom-file-upload {
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            background: #f8fafc;
            position: relative;
        }

        .custom-file-upload:hover {
            border-color: var(--primary-color);
            background: #fff;
        }

        .custom-file-upload input[type="file"] {
            display: none;
        }

        .custom-file-upload label {
            cursor: pointer;
            display: block;
            width: 100%;
            height: 100%;
            margin: 0;
            color: var(--secondary-color);
            font-weight: 500;
        }

        .status-toggle-container {
            background: #f8fafc;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .status-icon-wrapper {
            width: 40px;
            height: 40px;
            background: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .submit-btn {
            width: 100%;
            padding: 1rem;
            font-weight: 600;
            border-radius: 12px;
            font-size: 1rem;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            border: none;
            box-shadow: 0 4px 6px rgba(37, 99, 235, 0.2);
        }

        .submit-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 12px rgba(37, 99, 235, 0.25);
        }
    </style>
</head>

<body>
    <div class="admin-wrapper">
        <?php include('sidebar.php'); ?>

        <div class="main-content">
            <div class="top-bar">
                <h1 class="page-title">Manage Venues</h1>
                <div class="user-profile">
                    <span>Admin User</span>
                    <div class="user-avatar">A</div>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="card mb-4"
                    style="border-left: 4px solid <?php echo $message_type == 'success' ? '#22c55e' : '#ef4444'; ?>; background: white;">
                    <div class="d-flex align-items-center"
                        style="color: <?php echo $message_type == 'success' ? '#15803d' : '#b91c1c'; ?>; font-weight: 500;">
                        <i
                            class="fa-solid <?php echo $message_type == 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?> me-2"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="layout-grid">
                <!-- Form Section -->
                <div>
                    <div class="card shadow-sm border-0">
                        <div style="border-bottom: 1px solid #f1f5f9; margin: -1.5rem -1.5rem 1.5rem; padding: 1.5rem;">
                            <h3 class="m-0" style="font-size: 1.1rem;">
                                <?php echo $edit_venue ? 'Edit Venue' : 'Add New Venue'; ?>
                            </h3>
                        </div>

                        <form method="post" enctype="multipart/form-data">
                            <?php if ($edit_venue): ?>
                                <input type="hidden" name="venue_id" value="<?php echo $edit_venue['id']; ?>">
                            <?php endif; ?>

                            <div class="form-grid">
                                <div class="form-group full-width">
                                    <label class="form-label">Venue Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" required
                                        value="<?php echo $edit_venue ? htmlspecialchars($edit_venue['name']) : ''; ?>"
                                        placeholder="e.g. Grand Ballroom">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Capacity <span class="text-danger">*</span></label>
                                    <input type="number" name="capacity" class="form-control" required
                                        value="<?php echo $edit_venue ? $edit_venue['capacity'] : ''; ?>"
                                        placeholder="0">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Rental Cost (₹) <span class="text-danger">*</span></label>
                                    <input type="number" name="rental_cost" class="form-control" required
                                        value="<?php echo $edit_venue ? $edit_venue['rental_cost'] : ''; ?>"
                                        placeholder="0">
                                </div>

                                <div class="form-group full-width">
                                    <label class="form-label">Location</label>
                                    <input type="text" name="location" class="form-control" required
                                        value="<?php echo $edit_venue ? htmlspecialchars($edit_venue['location']) : ''; ?>"
                                        placeholder="e.g. City Center">
                                </div>

                                <div class="form-group full-width">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control" style="resize: none;" rows="3"
                                        placeholder="Brief details about the venue..."><?php echo $edit_venue ? htmlspecialchars($edit_venue['description']) : ''; ?></textarea>
                                </div>

                                <div class="form-group full-width">
                                    <label class="form-label">Venue Image</label>
                                    <div class="custom-file-upload">
                                        <input type="file" name="image" id="venueImage">
                                        <label for="venueImage">
                                            <i class="fa-solid fa-cloud-arrow-up me-2"></i> Choose Image...
                                        </label>
                                    </div>
                                    <?php if ($edit_venue && $edit_venue['image']): ?>
                                        <small class="text-muted mt-2 d-block">Current:
                                            <?php echo htmlspecialchars($edit_venue['image']); ?></small>
                                    <?php endif; ?>
                                </div>

                                <div class="form-group full-width">
                                    <div class="status-toggle-container">
                                        <div class="d-flex align-items-center">
                                            <div class="status-icon-wrapper me-3">
                                                <i class="fa-solid fa-power-off"></i>
                                            </div>
                                            <div>
                                                <h6 class="m-0 fw-bold" style="color: var(--heading-color);">Venue
                                                    Status</h6>
                                                <small class="text-muted">Enable to make this venue available for
                                                    booking</small>
                                            </div>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" name="is_active" value="1" <?php echo ($edit_venue && $edit_venue['is_active']) || !$edit_venue ? 'checked' : ''; ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" name="<?php echo $edit_venue ? 'update' : 'submit'; ?>"
                                class="btn btn-primary submit-btn">
                                <i class="fa-solid fa-floppy-disk me-2"></i>
                                <?php echo $edit_venue ? 'Update Venue' : 'Add Venue'; ?>
                            </button>

                            <?php if ($edit_venue): ?>
                                <a href="manage_venues.php" class="btn"
                                    style="width: 100%; margin-top: 0.75rem; background: #fff; border: 1px solid var(--border-color); color: var(--text-color); border-radius: 8px; text-align: center; display: block; text-decoration: none;">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- List Section -->
                <div>
                    <div class="card shadow-sm border-0">
                        <div
                            style="border-bottom: 1px solid #f1f5f9; margin: -1.5rem -1.5rem 1.5rem; padding: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                            <h3 class="m-0" style="font-size: 1.1rem;">Existing Venues</h3>
                            <span
                                style="font-size: 0.85rem; color: var(--secondary-color);"><?php echo mysqli_num_rows($venues_result); ?>
                                Venues</span>
                        </div>

                        <div class="table-container">
                            <table class="modern-table"
                                style="width: 100%; border-collapse: separate; border-spacing: 0;">
                                <thead>
                                    <tr>
                                        <th style="width: 80px;">Image</th>
                                        <th>Details</th>
                                        <th style="text-align: center;">Status</th>
                                        <th style="text-align: right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($venues_result) > 0): ?>
                                        <?php
                                        // Reset pointer if needed, but here we run query fresh
                                        mysqli_data_seek($venues_result, 0);
                                        while ($venue = mysqli_fetch_assoc($venues_result)):
                                            ?>
                                            <tr>
                                                <td>
                                                    <?php if ($venue['image']): ?>
                                                        <img src="../images/venues/<?php echo $venue['image']; ?>"
                                                            class="venue-image">
                                                    <?php else: ?>
                                                        <div class="venue-image"
                                                            style="background: #f1f5f9; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                                                            <i class="fa-regular fa-image text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div
                                                        style="font-weight: 600; color: var(--heading-color);  margin-bottom: 2px;">
                                                        <?php echo htmlspecialchars($venue['name']); ?>
                                                    </div>
                                                    <div style="font-size: 0.85rem; color: var(--secondary-color);">
                                                        <i class="fa-solid fa-users me-1" style="font-size: 0.7rem;"></i>
                                                        <?php echo $venue['capacity']; ?> |
                                                        <i class="fa-solid fa-indian-rupee-sign me-1"
                                                            style="font-size: 0.7rem;"></i>
                                                        <?php echo number_format($venue['rental_cost']); ?>
                                                    </div>
                                                </td>
                                                <td style="text-align: center;">
                                                    <?php if ($venue['is_active']): ?>
                                                        <span class="status-badge status-active">Active</span>
                                                    <?php else: ?>
                                                        <span class="status-badge status-inactive">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="text-align: right;">
                                                    <div style="display: inline-flex; gap: 8px;">
                                                        <!-- Edit -->
                                                        <a href="manage_venues.php?edit=<?php echo $venue['id']; ?>"
                                                            class="action-btn btn-edit" title="Edit">
                                                            <i class="fa-solid fa-pencil"></i>
                                                        </a>

                                                        <!-- Toggle Status -->
                                                        <a href="manage_venues.php?toggle_status=<?php echo $venue['id']; ?>"
                                                            class="action-btn <?php echo $venue['is_active'] ? 'btn-toggle-off' : 'btn-toggle-on'; ?>"
                                                            title="<?php echo $venue['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                            <i
                                                                class="fa-solid <?php echo $venue['is_active'] ? 'fa-eye-slash' : 'fa-eye'; ?>"></i>
                                                        </a>

                                                        <!-- Delete Permanent -->
                                                        <a href="manage_venues.php?delete_permanent=<?php echo $venue['id']; ?>"
                                                            class="action-btn btn-delete"
                                                            onclick="return confirm('Are you sure you want to permanently delete this venue? This cannot be undone.')"
                                                            title="Delete Permanently">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4"
                                                style="text-align: center; padding: 2rem; color: var(--secondary-color);">
                                                No venues found. Add your first venue on the left.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>