<?php
include('../Database/connect.php');
include('session.php');

if (isset($_REQUEST['submit'])) {
	$fnm = $_FILES["image"]["name"];
	$nm = $_REQUEST['nm'];
	$pr = $_REQUEST['price'];

	move_uploaded_file($_FILES["image"]["tmp_name"], "../images/" . $_FILES["image"]["name"]);

	$qry1 = mysqli_query($con, "INSERT INTO otherevent(img,nm,price)VALUES('$fnm','$nm',$pr)");
	if ($qry1) {
		echo "<script> alert('Added');</script>";
		echo '<script type="text/javascript">window.location="other_disp.php";</script>';
	} else {
		echo "<script> alert('Not added');</script>";
	}
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<title>Add Other Event Theme - Admin</title>
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
	<link href="css/admin_modern.css" rel="stylesheet">
	<style>
		.form-group {
			margin-bottom: 1.5rem;
		}

		.form-label {
			display: block;
			margin-bottom: 0.5rem;
			font-weight: 500;
		}

		.form-control {
			width: 100%;
			padding: 0.75rem;
			border: 1px solid var(--border-color);
			border-radius: var(--radius-md);
		}
	</style>
</head>

<body>
	<div class="admin-wrapper">
		<?php include('sidebar.php'); ?>

		<div class="main-content">
			<div class="top-bar">
				<h1 class="page-title">Add Other Event Theme</h1>
				<div class="user-profile">
					<span>Admin User</span>
					<div class="user-avatar">A</div>
				</div>
			</div>

			<div class="card" style="max-width: 600px; margin: 0 auto;">
				<form action="" method="post" enctype="multipart/form-data">
					<div class="form-group">
						<label class="form-label">Enter Image</label>
						<input type="file" name="image" class="form-control" required>
					</div>
					<div class="form-group">
						<label class="form-label">Enter Price</label>
						<input type="text" class="form-control" name="price" placeholder="Theme Price" required>
					</div>
					<div class="form-group">
						<label class="form-label">Enter Name</label>
						<input type="text" class="form-control" name="nm" placeholder="Theme Name" required>
					</div>

					<div style="display: flex; gap: 1rem;">
						<input type="submit" name="submit" class="btn btn-primary" value="SEND">
						<input type="button" value="DISPLAY" class="btn"
							style="background: #f1f5f9; color: var(--text-color);"
							onClick="javascript:location.href='other_disp.php'" />
					</div>
				</form>
			</div>
		</div>
	</div>
</body>

</html>