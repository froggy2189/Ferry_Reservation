<?php
include 'database.php';
include 'notification_functions.php';
include 'email_config.php';

session_start();

// SET UTF-8 ENCODING
header('Content-Type: text/html; charset=utf-8');
mysqli_set_charset($conn, "utf8mb4");

// Initialize tables
initVerificationTable($conn);

$msg = '';
$msg_type = '';
$show_verification = false;
$temp_email = '';

// Handle verification code submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_code'])) {
  $code = $conn->real_escape_string(trim($_POST['code']));
  $result = verifyUserCode($conn, $code);
  
  if ($result) {
    $msg = "Email verified successfully! You can now <a href='login.php' style='color:#1e88e5;font-weight:bold;'>login to your account</a>.";
    $msg_type = 'success';
  } else {
    $msg = "Invalid or expired verification code. Please check the code and try again.";
    $msg_type = 'error';
    $show_verification = true;
  }
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
  $first_name = $conn->real_escape_string(trim($_POST['first_name']));
  $last_name = $conn->real_escape_string(trim($_POST['last_name']));
  $username = $first_name . ' ' . $last_name; // Combine first and last name
  $email = $conn->real_escape_string(trim($_POST['email'] ?? ''));
  $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);

  // Validate email
  if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $msg = "Please provide a valid email address.";
    $msg_type = 'error';
  } else {
    // Check if email already exists
    $email_exists = $conn->query("SELECT id FROM users WHERE email='$email' LIMIT 1");
    if ($email_exists && $email_exists->num_rows > 0) {
      $msg = "Email address already registered.";
      $msg_type = 'error';
    } else {
      // Create user account (unverified)
      $conn->query("INSERT INTO users (username, password, email, is_verified) VALUES ('$username','$password','$email', 0)");
      $user_id = $conn->insert_id;
      
      // Generate verification code
      $verification_code = createUserVerification($conn, $user_id);
      
      if ($verification_code) {
        // Create verification link
        $verification_link = "http://localhost/ferryReservation/verify.php?code=" . $verification_code;
        
        // Send verification email
        $email_body = getVerificationEmailTemplate($username, $verification_code, $verification_link);
        $email_sent = sendEmail($email, "Verify Your Ferry Booking Account", $email_body);
        
        if ($email_sent) {
          $msg = "Account created successfully! A 6-digit verification code has been sent to <strong>$email</strong>. Please enter it below to verify your account.";
          $msg_type = 'success';
          $show_verification = true;
          $temp_email = $email;
        } else {
          $msg = "Account created but we couldn't send the verification email. Your verification code is: <strong>$verification_code</strong>. Please enter it below.";
          $msg_type = 'warning';
          $show_verification = true;
        }
      } else {
        $msg = "Account created but verification setup failed. Please contact support.";
        $msg_type = 'warning';
      }
    }
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register - Ferry Booking</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .verification-note {
      background: #fff3cd;
      border-left: 4px solid #ffc107;
      padding: 15px;
      margin-bottom: 20px;
      border-radius: 5px;
      font-size: 14px;
    }
    .verification-note strong {
      color: #856404;
    }
    .verification-section {
      background: #e3f2fd;
      border-left: 4px solid #1e88e5;
      padding: 20px;
      margin: 20px 0;
      border-radius: 5px;
    }
    .verification-section h3 {
      margin: 0 0 15px;
      color: #1565c0;
    }
    .code-input {
      text-align: center;
      font-size: 24px;
      letter-spacing: 8px;
      font-family: monospace;
      font-weight: bold;
      padding: 15px;
      text-transform: uppercase;
    }
    .form-divider {
      margin: 30px 0;
      text-align: center;
      position: relative;
    }
    .form-divider::before {
      content: '';
      position: absolute;
      left: 0;
      top: 50%;
      width: 100%;
      height: 1px;
      background: #ddd;
    }
    .form-divider span {
      background: white;
      padding: 0 15px;
      position: relative;
      color: #666;
      font-size: 14px;
    }
  </style>
</head>
<body>
  <div class="container small-container">
    <div class="header">
      <h1>Create Account</h1>
      <p>Sign up to start booking</p>
    </div>
    
    <div class="form-container">
      <?php if ($msg): ?>
        <div class="message <?php echo $msg_type; ?>">
          <?php echo $msg; ?>
        </div>
      <?php endif; ?>
      
      <?php if ($show_verification): ?>
        <!-- Verification Section -->
        <div class="verification-section">
          <h3>Verify Your Email</h3>
          <p style="margin-bottom: 15px;">Enter the 6-digit code sent to your email:</p>
          
          <form method="POST">
            <div class="form-group">
              <input type="text" name="code" class="code-input" required maxlength="6" pattern="[0-9]{6}" placeholder="000000" autofocus>
              <small style="display:block; margin-top:8px; color:#666; text-align:center;">Check your email for the verification code</small>
            </div>
            <button type="submit" name="verify_code" class="btn btn-success">Verify Email</button>
          </form>
          
          <p class="text-center" style="margin-top:15px; font-size:13px; color:#666;">
            Didn't receive the code? <a href="resend_verification.php">Resend verification email</a>
          </p>
        </div>
        
        <div class="form-divider">
          <span>OR</span>
        </div>
        
        <p class="text-center" style="font-size:14px; color:#666;">
          Want to create a different account? Refresh the page.
        </p>
      <?php else: ?>
        <!-- Registration Form -->
        <div class="verification-note">
          <strong>Email Verification Required</strong><br>
          After registration, you'll receive a verification code. Enter it on this page to activate your account.
        </div>
        
        <form method="POST">
          <div class="form-group">
            <label>First Name *</label>
            <input type="text" name="first_name" required placeholder="Enter your first name">
          </div>
          
          <div class="form-group">
            <label>Last Name *</label>
            <input type="text" name="last_name" required placeholder="Enter your last name">
          </div>
          
          <div class="form-group">
            <label>Email Address *</label>
            <input type="email" name="email" required placeholder="your.email@example.com">
          </div>
          
          <div class="form-group">
            <label>Password *</label>
            <input type="password" name="password" required placeholder="At least 6 characters" minlength="6">
          </div>
          
          <button type="submit" name="register">Create Account</button>
        </form>
        
        <p class="text-center mt-20">
          Already have an account? <a href="login.php">Login here</a>
        </p>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>