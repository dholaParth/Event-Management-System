<?php 
	include("header.php");
	
	// Validate and sanitize the ID parameter
	if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
		echo "<script> alert('Invalid wedding package ID'); window.location.assign('gallery.php');</script>";
		exit;
	}
	
	$id = intval($_GET['id']); // Ensure it's an integer
	include('Database/connect.php');
	if(isset($_POST['submit']))
	{
		// Use prepared statement to prevent SQL injection
		$stmt = mysqli_prepare($con, "SELECT * FROM wedding WHERE id = ?");
		mysqli_stmt_bind_param($stmt, "i", $id);
		mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		
		if($q = mysqli_fetch_row($result)) {
			$wedding_id = $q[0];
			$image = $q[1];
			$name = $q[2];
			$price = $q[3];
			
			// Clear temp table and booking table
			mysqli_query($con, "TRUNCATE TABLE temp");
			mysqli_query($con, "DELETE FROM booking");
			
			// Insert into temp table using prepared statement
			$insert_stmt = mysqli_prepare($con, "INSERT INTO temp VALUES (?, ?, ?, ?)");
			mysqli_stmt_bind_param($insert_stmt, "issd", $wedding_id, $image, $name, $price);
			
			if(mysqli_stmt_execute($insert_stmt)) {
				echo "<script> window.location.assign('cart_enhanced.php');</script>";	
			} else {
				echo "<script> alert('Not added to cart');</script>";	
			}
		} else {
			echo "<script> alert('Wedding package not found');</script>";	
		}
	}
	?>

<?php
			// Use the already validated $id variable
			// Use prepared statement to prevent SQL injection
			$display_stmt = mysqli_prepare($con, "SELECT * FROM wedding WHERE id = ?");
			mysqli_stmt_bind_param($display_stmt, "i", $id);
			mysqli_stmt_execute($display_stmt);
			$display_result = mysqli_stmt_get_result($display_stmt);
			
			while($q = mysqli_fetch_row($display_result)) {
			?>
			
<!-- modal -->
	<div role="dialog">
		<div class="modal-dialog" role="document">
			<div class="modal-content">
				<div class="modal-header">	
				<a href="gallery.php">BACK TO WEDDING</a>					
				</div> <form method="post">
				<div class="modal-body">
					<img src="images/<?php echo $q[1]; ?>" alt="img" height="300" width="545"> 
					<p>
					<br/><?php echo "Name : ".$q[2]; ?><br/>
					<?php echo "Price : ".$q[3].""; ?><br/>
					<input type='submit' name='submit' value='BOOK NOW' class='btn my'/>
					</p><?php } ?>
					</form>
		</div> 
			</div>
		</div>
	</div><br/><br><br>
	<!-- //modal -->  
	<?php include("footer.php");
	?>