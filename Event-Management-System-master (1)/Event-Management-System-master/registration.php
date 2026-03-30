<?php
	include_once("header.php");
	include_once("Database/connect.php");
	@session_start();
	
	// Initialize error array
	$errors = array();
	$success = false;
	
	if(isset($_POST['submit']))
	{
		// Sanitize and validate input data
		$name = trim($_POST['nm']);
		$surnm = trim($_POST['surnm']);
		$unm = trim($_POST['unm']);
		$email = trim($_POST['email']);
		$pswd = $_POST['pswd'];
		$cpswd = $_POST['cpswd'];
		$mo = trim($_POST['mo']);
		$adrs = trim($_POST['adrs']);
		
		// Validation rules
		
		// Name validation
		if(empty($name)) {
			$errors['nm'] = "Name is required";
		} elseif(!preg_match("/^[A-Za-z\s]{2,30}$/", $name)) {
			$errors['nm'] = "Name must contain only letters and spaces (2-30 characters)";
		}
		
		// Surname validation
		if(empty($surnm)) {
			$errors['surnm'] = "Surname is required";
		} elseif(!preg_match("/^[A-Za-z\s]{2,30}$/", $surnm)) {
			$errors['surnm'] = "Surname must contain only letters and spaces (2-30 characters)";
		}
		
		// Username validation
		if(empty($unm)) {
			$errors['unm'] = "Username is required";
		} elseif(strlen($unm) < 3 || strlen($unm) > 20) {
			$errors['unm'] = "Username must be between 3 and 20 characters";
		} elseif(!preg_match("/^[A-Za-z0-9_]+$/", $unm)) {
			$errors['unm'] = "Username can only contain letters, numbers, and underscores";
		}
		
		// Email validation
		if(empty($email)) {
			$errors['email'] = "Email is required";
		} elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$errors['email'] = "Please enter a valid email address";
		}
		
		// Password validation
		if(empty($pswd)) {
			$errors['pswd'] = "Password is required";
		} elseif(strlen($pswd) < 8) {
			$errors['pswd'] = "Password must be at least 8 characters long";
		} elseif(!preg_match("/(?=.*\d)(?=.*[a-z])(?=.*[A-Z])/", $pswd)) {
			$errors['pswd'] = "Password must contain at least one uppercase letter, one lowercase letter, and one number";
		}
		
		// Confirm password validation
		if(empty($cpswd)) {
			$errors['cpswd'] = "Please confirm your password";
		} elseif($pswd !== $cpswd) {
			$errors['cpswd'] = "Passwords do not match";
		}
		
		// Mobile validation
		if(empty($mo)) {
			$errors['mo'] = "Mobile number is required";
		} elseif(!preg_match("/^[7-9][0-9]{9}$/", $mo)) {
			$errors['mo'] = "Please enter a valid 10-digit mobile number starting with 7, 8, or 9";
		}
		
		// Address validation
		if(empty($adrs)) {
			$errors['adrs'] = "Address is required";
		} elseif(strlen($adrs) < 10) {
			$errors['adrs'] = "Please provide a complete address (at least 10 characters)";
		}
		
		// Check if username already exists
		if(empty($errors['unm'])) {
			$check_query = "SELECT unm FROM registration WHERE unm = ?";
			$stmt = mysqli_prepare($con, $check_query);
			mysqli_stmt_bind_param($stmt, "s", $unm);
			mysqli_stmt_execute($stmt);
			$result = mysqli_stmt_get_result($stmt);
			
			if(mysqli_num_rows($result) > 0) {
				$errors['unm'] = "Username already exists";
			}
		}
		
		// Check if email already exists
		if(empty($errors['email'])) {
			$check_email_query = "SELECT email FROM registration WHERE email = ?";
			$stmt_email = mysqli_prepare($con, $check_email_query);
			mysqli_stmt_bind_param($stmt_email, "s", $email);
			mysqli_stmt_execute($stmt_email);
			$result_email = mysqli_stmt_get_result($stmt_email);
			
			if(mysqli_num_rows($result_email) > 0) {
				$errors['email'] = "Email address already exists";
			}
		}
		
		// If no errors, proceed with registration
		if(empty($errors)) {
			// Insert into registration table using prepared statement
			$insert_query = "INSERT INTO registration (nm, surnm, unm, email, pswd, mo, gen, adrs) VALUES (?, ?, ?, ?, ?, ?, 0, ?)";
			$stmt_insert = mysqli_prepare($con, $insert_query);
			mysqli_stmt_bind_param($stmt_insert, "sssssss", $name, $surnm, $unm, $email, $pswd, $mo, $adrs);
			
			if(mysqli_stmt_execute($stmt_insert)) {
				// Insert into login table
				$login_query = "INSERT INTO login (unm, pswd) VALUES (?, ?)";
				$stmt_login = mysqli_prepare($con, $login_query);
				mysqli_stmt_bind_param($stmt_login, "ss", $unm, $pswd);
				
				if(mysqli_stmt_execute($stmt_login)) {
					$success = true;
					echo "<script> alert('Registration successful! Please login to your account');</script>";
					echo "<script> window.location.assign('login.php')</script>";
				} else {
					$errors['general'] = "Registration failed. Please try again.";
				}
			} else {
				$errors['general'] = "Registration failed. Please try again.";
			}
		}
	}
	
?>
	
	<div class="banner about-bnr">
		<div class="container">
		</div>
	</div>
	<div class="codes">
		<div class="container"> 
		<h2 class="w3ls-hdg" align="center">Registration Form</h2>
		
		<!-- Display general error message if any -->
		<?php if(isset($errors['general'])): ?>
			<div class="alert alert-danger" style="margin: 20px 0;">
				<strong>Error:</strong> <?php echo $errors['general']; ?>
			</div>
		<?php endif; ?>
				  
	<div class="grid_3 grid_4">
				<div class="tab-content">
					<div class="tab-pane active" id="horizontal-form">
						<form class="form-horizontal" action="" method="post" name="reg" onsubmit="return validate(this)">
							<div class="form-group">
								<label for="focusedinput" class="col-sm-2 control-label">Name</label>
								<div class="col-sm-8">
									<input type="text" class="form-control1 <?php echo isset($errors['nm']) ? 'error' : ''; ?>" pattern="[A-Za-z\s]{2,30}" title="Only Letter For Name" name="nm" id="focusedinput" placeholder="Name" value="<?php echo isset($_POST['nm']) ? htmlspecialchars($_POST['nm']) : ''; ?>" required="">
									<?php if(isset($errors['nm'])): ?>
										<div class="error-message" style="color: red; font-size: 12px; margin-top: 5px;">
											<?php echo $errors['nm']; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
							<div class="form-group">
								<label for="focusedinput" class="col-sm-2 control-label">Surname</label>
								<div class="col-sm-8">
									<input type="text" class="form-control1 <?php echo isset($errors['surnm']) ? 'error' : ''; ?>" name="surnm" pattern="[A-Za-z\s]{2,30}" id="focusedinput" placeholder="Surname" value="<?php echo isset($_POST['surnm']) ? htmlspecialchars($_POST['surnm']) : ''; ?>" required="">
									<?php if(isset($errors['surnm'])): ?>
										<div class="error-message" style="color: red; font-size: 12px; margin-top: 5px;">
											<?php echo $errors['surnm']; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
							<div class="form-group">
								<label for="focusedinput" class="col-sm-2 control-label">User Name</label>
								<div class="col-sm-8">
									<input type="text" class="form-control1 <?php echo isset($errors['unm']) ? 'error' : ''; ?>" name="unm" id="focusedinput" placeholder="User Name" value="<?php echo isset($_POST['unm']) ? htmlspecialchars($_POST['unm']) : ''; ?>" required="">
									<?php if(isset($errors['unm'])): ?>
										<div class="error-message" style="color: red; font-size: 12px; margin-top: 5px;">
											<?php echo $errors['unm']; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
							<div class="form-group">
								<label for="smallinput" class="col-sm-2 control-label label-input-sm">Email</label>
								<div class="col-sm-8">
									<input type="email" class="form-control1 input-sm <?php echo isset($errors['email']) ? 'error' : ''; ?>" pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,3}$" title="Enter Proper Email Id" name="email" id="smallinput" placeholder="Email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required/>
									<?php if(isset($errors['email'])): ?>
										<div class="error-message" style="color: red; font-size: 12px; margin-top: 5px;">
											<?php echo $errors['email']; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
							<div class="form-group">
								<label for="inputPassword" class="col-sm-2 control-label">Password</label>
								<div class="col-sm-8">
									<input type="password" class="form-control1 <?php echo isset($errors['pswd']) ? 'error' : ''; ?>" name="pswd" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" title="Must Contain At Least One Number & One Uppercase & One Lowercase Letter, & At Least 8 Or More Characters" id="inputPassword" placeholder="Password" required="">
									<?php if(isset($errors['pswd'])): ?>
										<div class="error-message" style="color: red; font-size: 12px; margin-top: 5px;">
											<?php echo $errors['pswd']; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
							<div class="form-group">
								<label for="inputPassword2" class="col-sm-2 control-label">Confirm Password</label>
								<div class="col-sm-8">
									<input type="password" class="form-control1 <?php echo isset($errors['cpswd']) ? 'error' : ''; ?>" name="cpswd" id="inputPassword2" placeholder="Confirm Password" required="">
									<?php if(isset($errors['cpswd'])): ?>
										<div class="error-message" style="color: red; font-size: 12px; margin-top: 5px;">
											<?php echo $errors['cpswd']; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
							<div class="form-group">
								<label for="smallinput" class="col-sm-2 control-label label-input-sm">Mobile no</label>
								<div class="col-sm-8">
									<input type="tel" onkeydown="return onlyNumbers(event);" pattern="([7-9]{1})+([0-9]{9})" title="Only Number" class="form-control1 input-sm <?php echo isset($errors['mo']) ? 'error' : ''; ?>" name="mo" maxlength="10" id="smallinput" placeholder="Mobile no" value="<?php echo isset($_POST['mo']) ? htmlspecialchars($_POST['mo']) : ''; ?>" required=""/>
									<?php if(isset($errors['mo'])): ?>
										<div class="error-message" style="color: red; font-size: 12px; margin-top: 5px;">
											<?php echo $errors['mo']; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
							<div class="form-group">
								<label for="txtarea1" class="col-sm-2 control-label">Address</label>
								<div class="col-sm-8">
									<textarea name="adrs" id="txtarea1" cols="50" rows="4" class="form-control1 <?php echo isset($errors['adrs']) ? 'error' : ''; ?>" placeholder="Enter your complete address" required><?php echo isset($_POST['adrs']) ? htmlspecialchars($_POST['adrs']) : ''; ?></textarea>
									<?php if(isset($errors['adrs'])): ?>
										<div class="error-message" style="color: red; font-size: 12px; margin-top: 5px;">
											<?php echo $errors['adrs']; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
					<div class="contact-w3form" align="center">
					<input type="submit" name="submit" value="REGISTER">
					</div>
					</form>
					</div>
				</div>
			</div>
		</div>
	</div>
	
	<style>
		.error {
			border: 2px solid #ff4444 !important;
		}
		.error-message {
			color: #ff4444;
			font-size: 12px;
			margin-top: 5px;
		}
		.alert {
			padding: 15px;
			margin-bottom: 20px;
			border: 1px solid transparent;
			border-radius: 4px;
		}
		.alert-danger {
			color: #a94442;
			background-color: #f2dede;
			border-color: #ebccd1;
		}
	</style>
	
	<script>
		// Enhanced client-side validation
		function validate(form) {
			var isValid = true;
			var errors = [];
			
			// Clear previous error styling
			clearErrors();
			
			// Name validation
			var name = form.nm.value.trim();
			if (!name) {
				showError('nm', 'Name is required');
				isValid = false;
			} else if (!/^[A-Za-z\s]{2,30}$/.test(name)) {
				showError('nm', 'Name must contain only letters and spaces (2-30 characters)');
				isValid = false;
			}
			
			// Surname validation
			var surname = form.surnm.value.trim();
			if (!surname) {
				showError('surnm', 'Surname is required');
				isValid = false;
			} else if (!/^[A-Za-z\s]{2,30}$/.test(surname)) {
				showError('surnm', 'Surname must contain only letters and spaces (2-30 characters)');
				isValid = false;
			}
			
			// Username validation
			var username = form.unm.value.trim();
			if (!username) {
				showError('unm', 'Username is required');
				isValid = false;
			} else if (username.length < 3 || username.length > 20) {
				showError('unm', 'Username must be between 3 and 20 characters');
				isValid = false;
			} else if (!/^[A-Za-z0-9_]+$/.test(username)) {
				showError('unm', 'Username can only contain letters, numbers, and underscores');
				isValid = false;
			}
			
			// Email validation
			var email = form.email.value.trim();
			if (!email) {
				showError('email', 'Email is required');
				isValid = false;
			} else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
				showError('email', 'Please enter a valid email address');
				isValid = false;
			}
			
			// Password validation
			var password = form.pswd.value;
			if (!password) {
				showError('pswd', 'Password is required');
				isValid = false;
			} else if (password.length < 8) {
				showError('pswd', 'Password must be at least 8 characters long');
				isValid = false;
			} else if (!/(?=.*\d)(?=.*[a-z])(?=.*[A-Z])/.test(password)) {
				showError('pswd', 'Password must contain at least one uppercase letter, one lowercase letter, and one number');
				isValid = false;
			}
			
			// Confirm password validation
			var confirmPassword = form.cpswd.value;
			if (!confirmPassword) {
				showError('cpswd', 'Please confirm your password');
				isValid = false;
			} else if (password !== confirmPassword) {
				showError('cpswd', 'Passwords do not match');
				isValid = false;
			}
			
			// Mobile validation
			var mobile = form.mo.value.trim();
			if (!mobile) {
				showError('mo', 'Mobile number is required');
				isValid = false;
			} else if (!/^[7-9][0-9]{9}$/.test(mobile)) {
				showError('mo', 'Please enter a valid 10-digit mobile number starting with 7, 8, or 9');
				isValid = false;
			}
			
			// Address validation
			var address = form.adrs.value.trim();
			if (!address) {
				showError('adrs', 'Address is required');
				isValid = false;
			} else if (address.length < 10) {
				showError('adrs', 'Please provide a complete address (at least 10 characters)');
				isValid = false;
			}
			
			return isValid;
		}
		
		function showError(fieldName, message) {
			var field = document.querySelector('input[name="' + fieldName + '"], textarea[name="' + fieldName + '"]');
			if (field) {
				field.classList.add('error');
				
				// Create or update error message
				var errorDiv = field.parentNode.querySelector('.error-message');
				if (!errorDiv) {
					errorDiv = document.createElement('div');
					errorDiv.className = 'error-message';
					errorDiv.style.cssText = 'color: red; font-size: 12px; margin-top: 5px;';
					field.parentNode.appendChild(errorDiv);
				}
				errorDiv.textContent = message;
			}
		}
		
		function clearErrors() {
			// Remove error styling
			var errorFields = document.querySelectorAll('.error');
			errorFields.forEach(function(field) {
				field.classList.remove('error');
			});
			
			// Remove error messages
			var errorMessages = document.querySelectorAll('.error-message');
			errorMessages.forEach(function(message) {
				message.remove();
			});
		}
		
		// Real-time validation on input
		document.addEventListener('DOMContentLoaded', function() {
			var form = document.forms.reg;
			
			// Add event listeners for real-time validation
			['nm', 'surnm', 'unm', 'email', 'pswd', 'cpswd', 'mo', 'adrs'].forEach(function(fieldName) {
				var field = form[fieldName];
				if (field) {
					field.addEventListener('blur', function() {
						// Validate individual field on blur
						var value = this.value.trim();
						var isValid = true;
						var message = '';
						
						switch(fieldName) {
							case 'nm':
								if (!value) {
									message = 'Name is required';
									isValid = false;
								} else if (!/^[A-Za-z\s]{2,30}$/.test(value)) {
									message = 'Name must contain only letters and spaces (2-30 characters)';
									isValid = false;
								}
								break;
							case 'surnm':
								if (!value) {
									message = 'Surname is required';
									isValid = false;
								} else if (!/^[A-Za-z\s]{2,30}$/.test(value)) {
									message = 'Surname must contain only letters and spaces (2-30 characters)';
									isValid = false;
								}
								break;
							case 'unm':
								if (!value) {
									message = 'Username is required';
									isValid = false;
								} else if (value.length < 3 || value.length > 20) {
									message = 'Username must be between 3 and 20 characters';
									isValid = false;
								} else if (!/^[A-Za-z0-9_]+$/.test(value)) {
									message = 'Username can only contain letters, numbers, and underscores';
									isValid = false;
								}
								break;
							case 'email':
								if (!value) {
									message = 'Email is required';
									isValid = false;
								} else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
									message = 'Please enter a valid email address';
									isValid = false;
								}
								break;
							case 'pswd':
								if (!value) {
									message = 'Password is required';
									isValid = false;
								} else if (value.length < 8) {
									message = 'Password must be at least 8 characters long';
									isValid = false;
								} else if (!/(?=.*\d)(?=.*[a-z])(?=.*[A-Z])/.test(value)) {
									message = 'Password must contain at least one uppercase letter, one lowercase letter, and one number';
									isValid = false;
								}
								break;
							case 'cpswd':
								if (!value) {
									message = 'Please confirm your password';
									isValid = false;
								} else if (value !== form.pswd.value) {
									message = 'Passwords do not match';
									isValid = false;
								}
								break;
							case 'mo':
								if (!value) {
									message = 'Mobile number is required';
									isValid = false;
								} else if (!/^[7-9][0-9]{9}$/.test(value)) {
									message = 'Please enter a valid 10-digit mobile number starting with 7, 8, or 9';
									isValid = false;
								}
								break;
							case 'adrs':
								if (!value) {
									message = 'Address is required';
									isValid = false;
								} else if (value.length < 10) {
									message = 'Please provide a complete address (at least 10 characters)';
									isValid = false;
								}
								break;
						}
						
						if (!isValid) {
							showError(fieldName, message);
						} else {
							// Clear error if validation passes
							this.classList.remove('error');
							var errorDiv = this.parentNode.querySelector('.error-message');
							if (errorDiv) {
								errorDiv.remove();
							}
						}
					});
				}
			});
		});
		
		// Mobile number input restriction
		function onlyNumbers(event) {
			var charCode = (event.which) ? event.which : event.keyCode;
			if (charCode > 31 && (charCode < 48 || charCode > 57)) {
				return false;
			}
			return true;
		}
	</script>
	
			<?php
				include_once("footer.php");
			?>