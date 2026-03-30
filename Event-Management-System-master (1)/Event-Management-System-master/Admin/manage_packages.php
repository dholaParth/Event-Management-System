<?php
include('../Database/connect.php');
include('session.php');

$message = '';
$message_type = '';

// Handle form submission
if (isset($_POST['submit'])) {
    $name = mysqli_real_escape_string($con, $_POST['name']);
    $description = mysqli_real_escape_string($con, $_POST['description']);
    $base_price = mysqli_real_escape_string($con, $_POST['base_price']);
    $includes = mysqli_real_escape_string($con, $_POST['includes']);
    $services_included = isset($_POST['services_included']) ? json_encode($_POST['services_included']) : '[]';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    $query = "INSERT INTO packages (name, description, base_price, includes, services_included, is_active) VALUES ('$name', '$description', '$base_price', '$includes', '$services_included', '$is_active')";

    if (mysqli_query($con, $query)) {
        $message = "Package added successfully!";
        $message_type = "success";
    } else {
        $message = "Error adding package: " . mysqli_error($con);
        $message_type = "error";
    }
}

// Handle package update
if (isset($_POST['update'])) {
    $id = mysqli_real_escape_string($con, $_POST['package_id']);
    $name = mysqli_real_escape_string($con, $_POST['name']);
    $description = mysqli_real_escape_string($con, $_POST['description']);
    $base_price = mysqli_real_escape_string($con, $_POST['base_price']);
    $includes = mysqli_real_escape_string($con, $_POST['includes']);
    $services_included = isset($_POST['services_included']) ? json_encode($_POST['services_included']) : '[]';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    $query = "UPDATE packages SET name = '$name', description = '$description', base_price = '$base_price', includes = '$includes', services_included = '$services_included', is_active = '$is_active' WHERE id = '$id'";

    if (mysqli_query($con, $query)) {
        $message = "Package updated successfully!";
        $message_type = "success";
    } else {
        $message = "Error updating package: " . mysqli_error($con);
        $message_type = "error";
    }
}

// Handle package deletion
if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($con, $_GET['delete']);
    $query = "UPDATE packages SET is_active = 0 WHERE id = '$id'";

    if (mysqli_query($con, $query)) {
        $message = "Package deactivated successfully!";
        $message_type = "success";
    } else {
        $message = "Error deactivating package: " . mysqli_error($con);
        $message_type = "error";
    }
}

// Handle package activation
if (isset($_GET['activate'])) {
    $id = mysqli_real_escape_string($con, $_GET['activate']);
    $query = "UPDATE packages SET is_active = 1 WHERE id = '$id'";

    if (mysqli_query($con, $query)) {
        $message = "Package activated successfully!";
        $message_type = "success";
    } else {
        $message = "Error activating package: " . mysqli_error($con);
        $message_type = "error";
    }
}

// Get package for editing
$edit_package = null;
if (isset($_GET['edit'])) {
    $id = mysqli_real_escape_string($con, $_GET['edit']);
    $query = "SELECT * FROM packages WHERE id = '$id'";
    $result = mysqli_query($con, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $edit_package = mysqli_fetch_assoc($result);
    }
}

// Get all packages
$packages_query = "SELECT * FROM packages ORDER BY created_at DESC";
$packages_result = mysqli_query($con, $packages_query);

// Get all services for checkbox list
$services_query = "SELECT * FROM services WHERE is_active = 1 ORDER BY category, name";
$services_result = mysqli_query($con, $services_query);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Manage Packages - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/admin_modern.css" rel="stylesheet">
    <style>
        .layout-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
        }

        @media (max-width: 1024px) {
            .layout-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--heading-color);
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-family: inherit;
        }
    </style>
</head>

<body>
    <div class="admin-wrapper">
        <?php include('sidebar.php'); ?>

        <div class="main-content">
            <div class="top-bar">
                <h1 class="page-title">Manage Packages</h1>
                <div class="user-profile">
                    <span>Admin User</span>
                    <div class="user-avatar">A</div>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="card"
                    style="background: <?php echo $message_type == 'success' ? '#dcfce7' : '#fee2e2'; ?>; border-color: <?php echo $message_type == 'success' ? '#86efac' : '#fca5a5'; ?>; color: <?php echo $message_type == 'success' ? '#166534' : '#991b1b'; ?>; padding: 1rem;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="layout-grid">
                <!-- Form Section -->
                <div>
                    <div class="card">
                        <h3 style="margin-bottom: 1.5rem;">
                            <?php echo $edit_package ? 'Edit Package' : 'Add New Package'; ?></h3>
                        <form method="post">
                            <?php if ($edit_package): ?>
                                <input type="hidden" name="package_id" value="<?php echo $edit_package['id']; ?>">
                            <?php endif; ?>

                            <div class="form-group">
                                <label>Package Name</label>
                                <input type="text" name="name" class="form-control" required
                                    value="<?php echo $edit_package ? htmlspecialchars($edit_package['name']) : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Base Price</label>
                                <input type="number" name="base_price" class="form-control" required
                                    value="<?php echo $edit_package ? $edit_package['base_price'] : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="description" class="form-control"
                                    rows="3"><?php echo $edit_package ? htmlspecialchars($edit_package['description']) : ''; ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>Includes</label>
                                <textarea name="includes" class="form-control" rows="3"
                                    required><?php echo $edit_package ? htmlspecialchars($edit_package['includes']) : ''; ?></textarea>
                            </div>

                            <div class="form-group">
                                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                    <input type="checkbox" name="is_active" value="1" <?php echo ($edit_package && $edit_package['is_active']) || !$edit_package ? 'checked' : ''; ?>>
                                    Active
                                </label>
                            </div>

                            <button type="submit" name="<?php echo $edit_package ? 'update' : 'submit'; ?>"
                                class="btn btn-primary" style="width: 100%;">
                                <?php echo $edit_package ? 'Update Package' : 'Add Package'; ?>
                            </button>
                            <?php if ($edit_package): ?>
                                <a href="manage_packages.php" class="btn"
                                    style="width: 100%; margin-top: 0.5rem; background: #f1f5f9; color: var(--text-color);">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- List Section -->
                <div>
                    <div class="card">
                        <h3 style="margin-bottom: 1.5rem;">Existing Packages</h3>
                        <div class="table-container">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Price</th>
                                        <th>Includes</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($package = mysqli_fetch_assoc($packages_result)): ?>
                                        <tr>
                                            <td style="font-weight: 500;"><?php echo htmlspecialchars($package['name']); ?>
                                            </td>
                                            <td>₹<?php echo number_format($package['base_price']); ?></td>
                                            <td><small
                                                    style="color: var(--secondary-color);"><?php echo htmlspecialchars($package['includes']); ?></small>
                                            </td>
                                            <td>
                                                <?php if ($package['is_active']): ?>
                                                    <span
                                                        style="background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">Active</span>
                                                <?php else: ?>
                                                    <span
                                                        style="background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="flex gap-2">
                                                    <a href="manage_packages.php?edit=<?php echo $package['id']; ?>"
                                                        class="btn btn-icon"
                                                        style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">
                                                        <i class="fa-solid fa-pencil"></i>
                                                    </a>
                                                    <?php if ($package['is_active']): ?>
                                                        <a href="manage_packages.php?delete=<?php echo $package['id']; ?>"
                                                            class="btn btn-icon"
                                                            style="background: rgba(239, 68, 68, 0.1); color: #ef4444;"
                                                            onclick="return confirm('Deactivate?')">
                                                            <i class="fa-solid fa-ban"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="manage_packages.php?activate=<?php echo $package['id']; ?>"
                                                            class="btn btn-icon"
                                                            style="background: rgba(16, 185, 129, 0.1); color: #10b981;"
                                                            onclick="return confirm('Activate?')">
                                                            <i class="fa-solid fa-check"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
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