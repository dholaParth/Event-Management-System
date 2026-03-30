<?php
include('../Database/connect.php');
include('session.php');

$list = mysqli_query($con, "select * from otherevent");
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<title>Other Event Themes - Admin</title>
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
	<link href="css/admin_modern.css" rel="stylesheet">
</head>

<body>
	<div class="admin-wrapper">
		<?php include('sidebar.php'); ?>

		<div class="main-content">
			<div class="top-bar">
				<h1 class="page-title">Other Event Themes</h1>
				<div class="user-profile">
					<span>Admin User</span>
					<div class="user-avatar">A</div>
				</div>
			</div>

			<div class="card">
				<div class="flex justify-between items-center mb-4">
					<h3>Theme List</h3>
					<a href="add_other.php" class="btn btn-primary">Add New</a>
				</div>
				<div class="table-container">
					<table class="modern-table">
						<thead>
							<tr>
								<th>ID</th>
								<th>Image</th>
								<th>Name</th>
								<th>Price</th>
								<th>Action</th>
							</tr>
						</thead>
						<tbody>
							<?php while ($q = mysqli_fetch_row($list)): ?>
								<tr>
									<td>#<?php echo $q[0]; ?></td>
									<td><img src="../images/<?php echo $q[1]; ?>"
											style="height: 60px; width: 80px; object-fit: cover; border-radius: 4px;"></td>
									<td><?php echo $q[2]; ?></td>
									<td>₹<?php echo $q[3]; ?></td>
									<td>
										<div class="flex gap-2">
											<a href="other_edit.php?id=<?php echo $q[0]; ?>" class="btn btn-icon"
												style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;"><i
													class="fa-solid fa-pencil"></i></a>
											<a href="other_delete.php?id=<?php echo $q[0]; ?>" class="btn btn-icon"
												style="background: rgba(239, 68, 68, 0.1); color: #ef4444;"
												onClick="return confirm('Do you want to Delete Y/N')"><i
													class="fa-solid fa-trash"></i></a>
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
</body>

</html>