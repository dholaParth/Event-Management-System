<?php
	include('Database/connect.php');
	include('session.php');		
	include("header.php");
	$q=mysqli_query($con,"select * from temp");
	while($f=mysqli_fetch_row($q))
	{
		$id=$f[0];
		$image=$f[1];
		$name=$f[2];
		$price=$f[3];
	}
	if(isset($_POST['submit']))
	{
		$name=$_POST['nm'];
		$email=$_POST['email'];
		$mo=$_POST['mo'];
		$start_date=$_POST['start_date'];
		$end_date=$_POST['end_date'];
		
		// Server-side validation
		$errors = array();
		
		// Name validation
		if(empty($name) || !preg_match("/^[a-zA-Z\s]{2,30}$/", $name)) {
			$errors[] = "Please enter a valid name (2-30 characters, letters only)";
		}
		
		// Email validation
		if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$errors[] = "Please enter a valid email address";
		}
		
		// Mobile validation
		if(empty($mo) || !preg_match("/^[7-9][0-9]{9}$/", $mo)) {
			$errors[] = "Please enter a valid 10-digit mobile number starting with 7, 8, or 9";
		}
		
		// Date validation
		if(empty($start_date)) {
			$errors[] = "Please select an event start date";
		}
		
		if(empty($end_date)) {
			$errors[] = "Please select an event end date";
		}
		
		// Date range validation
		if(!empty($start_date) && !empty($end_date)) {
			$start = new DateTime($start_date);
			$end = new DateTime($end_date);
			$today = new DateTime();
			
			if($start < $today) {
				$errors[] = "Event start date cannot be in the past";
			}
			
			if($end < $start) {
				$errors[] = "Event end date cannot be before start date";
			}
			
			// Check if event duration is reasonable (max 30 days)
			$diff = $end->diff($start)->days;
			if($diff > 30) {
				$errors[] = "Event duration cannot exceed 30 days";
			}
		}
		
		// If no errors, proceed with booking
		if(empty($errors)) {
			$q=mysqli_query($con,"select * from temp");
			$im="";
			$nm="";
			$pri=0;
			$r=mysqli_num_rows($q);
			while($res=mysqli_fetch_array($q))
			{
					$id=$res[0];
					$im=$res[1];
					$nm=$res[2];
					$pri=$res[3];
					$q1=mysqli_query($con,"INSERT INTO booking(nm,email,mo,theme,thm_nm,price,start_date,end_date)VALUES('$name','$email','$mo','$im', '$nm', '$pri','$start_date','$end_date')");
					if($q1>0)
					{
							echo "<script>alert('Your Event is Booked Successfully!');</script>";
							echo '<script type="text/javascript">window.location="index.php";</script>';
					}
					else
					{
							echo "<script>alert('Booking failed. Please try again.');</script>";
					}
			}
		} else {
			// Display validation errors
			echo "<script>alert('" . implode('\\n', $errors) . "');</script>";
		}
	}		
	$qry=mysqli_query($con,"select * from temp where id=".$id);
	$row=mysqli_fetch_row($qry);	
?>

<script>
$(function()
{
	$("#datepicker").datepicker
	({
		changeMonth:true,
		changeYear:true
	});
});

// Client-side validation
function validateForm() {
	var name = document.getElementsByName('nm')[0].value;
	var email = document.getElementsByName('email')[0].value;
	var mobile = document.getElementsByName('mo')[0].value;
	var startDate = document.getElementsByName('start_date')[0].value;
	var endDate = document.getElementsByName('end_date')[0].value;
	
	var errors = [];
	
	// Name validation
	if(!name || !/^[a-zA-Z\s]{2,30}$/.test(name)) {
		errors.push("Please enter a valid name (2-30 characters, letters only)");
	}
	
	// Email validation
	if(!email || !/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(email)) {
		errors.push("Please enter a valid email address");
	}
	
	// Mobile validation
	if(!mobile || !/^[7-9][0-9]{9}$/.test(mobile)) {
		errors.push("Please enter a valid 10-digit mobile number starting with 7, 8, or 9");
	}
	
	// Date validation
	if(!startDate) {
		errors.push("Please select an event start date");
	}
	
	if(!endDate) {
		errors.push("Please select an event end date");
	}
	
	// Date range validation
	if(startDate && endDate) {
		var start = new Date(startDate);
		var end = new Date(endDate);
		var today = new Date();
		today.setHours(0, 0, 0, 0);
		
		if(start < today) {
			errors.push("Event start date cannot be in the past");
		}
		
		if(end < start) {
			errors.push("Event end date cannot be before start date");
		}
		
		// Check if event duration is reasonable (max 30 days)
		var diffTime = Math.abs(end - start);
		var diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
		if(diffDays > 30) {
			errors.push("Event duration cannot exceed 30 days");
		}
	}
	
	if(errors.length > 0) {
		alert(errors.join('\n'));
		return false;
	}
	
	return true;
}

// Real-time validation for better user experience
document.addEventListener('DOMContentLoaded', function() {
	// Set minimum date to today for both date fields
	var today = new Date().toISOString().split('T')[0];
	document.getElementById('start_date').setAttribute('min', today);
	document.getElementById('end_date').setAttribute('min', today);
	
	// Auto-update end date minimum when start date changes
	document.getElementById('start_date').addEventListener('change', function() {
		var startDate = this.value;
		if(startDate) {
			document.getElementById('end_date').setAttribute('min', startDate);
		}
	});
	
	// Real-time email validation
	document.getElementsByName('email')[0].addEventListener('blur', function() {
		var email = this.value;
		var emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
		if(email && !emailPattern.test(email)) {
			this.style.borderColor = 'red';
			this.title = 'Please enter a valid email address';
		} else {
			this.style.borderColor = '';
			this.title = '';
		}
	});
	
	// Real-time mobile validation
	document.getElementsByName('mo')[0].addEventListener('input', function() {
		var mobile = this.value;
		var mobilePattern = /^[7-9][0-9]{0,9}$/;
		if(mobile && !mobilePattern.test(mobile)) {
			this.style.borderColor = 'red';
			this.title = 'Please enter a valid 10-digit mobile number starting with 7, 8, or 9';
		} else {
			this.style.borderColor = '';
			this.title = '';
		}
	});
	
	// Real-time name validation
	document.getElementsByName('nm')[0].addEventListener('input', function() {
		var name = this.value;
		var namePattern = /^[a-zA-Z\s]{0,30}$/;
		if(name && !namePattern.test(name)) {
			this.style.borderColor = 'red';
			this.title = 'Name should only contain letters and spaces (max 30 characters)';
		} else {
			this.style.borderColor = '';
			this.title = '';
		}
	});
});
</script>

<div class="codes">
<div class="container"> 
<h3 class='w3ls-hdg' align="center">BOOKING</h3>
<div class="grid_3 grid_4">
				<div class="tab-content">
					<div class="tab-pane active" id="horizontal-form">
						<form class="form-horizontal" action="" method="post" enctype="multipart/form-data" onsubmit="return validateForm()">
						<div class="form-group">
								<label for="focusedinput" class="col-sm-2 control-label">Name *</label>
								<div class="col-sm-8">
									<input type="text" class="form-control1" name="nm" pattern="[A-Za-z\s]{2,30}" title="Please enter a valid name (2-30 characters, letters only)" id="focusedinput" placeholder="Enter your full name" required>
								</div>
							</div>
							<div class="form-group">
								<label for="smallinput" class="col-sm-2 control-label label-input-sm">Email *</label>
								<div class="col-sm-8">
									<input type="email" class="form-control1 input-sm" name="email" pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$" title="Please enter a valid email address" id="smallinput" placeholder="Enter your email address" required>
								</div>
							</div>
							<div class="form-group">
								<label for="smallinput" class="col-sm-2 control-label label-input-sm">Mobile No *</label>
								<div class="col-sm-8">
									<input type="tel" class="form-control1 input-sm" name="mo" id="smallinput" pattern="[7-9][0-9]{9}" title="Please enter a valid 10-digit mobile number starting with 7, 8, or 9" maxlength="10" placeholder="Enter your mobile number" required>
								</div>
							</div>
							<div class="form-group">
								<label for="focusedinput" class="col-sm-2 control-label">Your Theme :</label>
								<div class="col-sm-8">
								<img src="./images/<?php echo $row[1]; ?>" height="200"  width="300"/></div>		
							</div>
							<div class="form-group">
								<label for="disabledinput" class="col-sm-2 control-label">Theme Name :</label>
								<div class="col-sm-8">
									<input disabled="" type="text" class="form-control1" value="<?php echo $row[2]; ?>" name="price" id="focusedinput" placeholder="Theme Price" >
								</div>
							</div>
							<div class="form-group">
								<label for="disabledinput" class="col-sm-2 control-label">Theme Price :</label>
								<div class="col-sm-8">
								<input disabled="" type="text" class="form-control1" value="<?php echo $row[3]; ?>" name="price" id="focusedinput" placeholder="Theme Price" >
								</div>
							</div>
							<div class="form-group">
								<label for="start_date" class="col-sm-2 control-label label-input-sm">Event Start Date *</label>
								<div class="col-sm-8">
									<input type="date" class="form-control1 input-sm" name="start_date" id="start_date" title="Select the start date for your event" required>
								</div>
							</div>
							<div class="form-group">
								<label for="end_date" class="col-sm-2 control-label label-input-sm">Event End Date *</label>
								<div class="col-sm-8">
									<input type="date" class="form-control1 input-sm" name="end_date" id="end_date" title="Select the end date for your event" required>
								</div>
							</div>
					<div class="contact-w3form" align="center">
					<a href="book.php">
					<input type="submit" name="submit" class="btn"  value="BOOK"></a>
					</div>
					</form>
					</div>
				</div>
			</div>
		</div>
	</div>
	</div>
<?php 
	include_once("footer.php");
?>