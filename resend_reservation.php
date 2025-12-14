<?php
include 'database.php';
include 'notification_functions.php';
include 'email_config.php';

session_start();
initVerificationTable($conn);

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $email = $conn->real_escape_string(trim($_POST['email']));
  
  // Find user by email
  $result = $conn->query("SELECT * FROM users WHERE email='$email' LIMIT 1");
  
  if ($result && $result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    // Check if already verified
    if ($user['is_verified'] == 1) {
      $msg = "This account is already verified. You can <a href='login.php'>login now</a>.";
      $msg_type = 'info';
    } else {
      // Delete old verification codes for this user
      $user_id = $user['id'];
      $conn->query("DELETE FROM user_verifications WHERE user_id = $user_id");
      
      // Create new verification code
      $verification_code = createUserVerification($conn, $user_id);
      
      if ($verification_code) {
        // Send new verification email
        $verification_link = "http://localhost/verify.php?code=" . $verification_code;
        $email_body = getVerificationEmailTemplate($user['username'], $verification_code, $verification_link);
        $email_sent = sendEmail($email, "Verify Your Ferry Booking Account", $email_body);
        
        if ($email_sent) {
          $msg = "A new verification code has been sent to your email: <strong>$email</strong>. Please check your inbox.";
          $msg_type = 'success';
        } else {
          $msg = "Failed to send email. Your verification code is: <strong>$verification_code</strong>. <a href='verify.php'>Enter it here</a>";
          $msg_type = 'warning';
        }
      } else {
        $msg = "Failed to generate verification code. Please try again.";
        $msg_type = 'error';
      }
    }
  } else {
    $msg = "No account found with this email address.";
    $msg_type = 'error';
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Resend Verification - Ferry Booking</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="container small-container">
    <div class="header">
      <h1>Resend Verification</h1>
      <p>Get a new verification code</p>
    </div>
    
    <div class="form-container">
      <?php if ($msg): ?>
        <div class="message <?php echo $msg_type; ?>">
          <?php echo $msg; ?>
        </div>
      <?php endif; ?>
      
      <p style="margin-bottom:20px; color:#666; font-size:14px;">
        Enter the email address you used to register and we'll send you a new verification code.
      </p>
      
      <form method="POST">
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" name="email" required placeholder="your.email@example.com">
        </div>
        
        <button type="submit">Resend Verification Code</button>
      </form>
      
      <p class="text-center mt-20">
        Already have a code? <a href="verify.php">Verify now</a>
      </p>
      
      <p class="text-center mt-20">
        <a href="login.php">Back to login</a>
      </p>
    </div>
  </div>
</body>
</html>