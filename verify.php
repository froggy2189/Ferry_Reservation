<?php
include 'database.php';
include 'notification_functions.php';
session_start();

initVerificationTable($conn);

$msg = '';
$msg_type = '';
$verified = false;

// Check if code is in URL
if (isset($_GET['code'])) {
  $code = $_GET['code'];
  $result = verifyUserCode($conn, $code);
  
  if ($result) {
    $msg = "Email verified successfully! You can now login to your account.";
    $msg_type = 'success';
    $verified = true;
  } else {
    $msg = "Invalid or expired verification code. Please try again or request a new code.";
    $msg_type = 'error';
  }
}

// Manual verification
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $code = $conn->real_escape_string(trim($_POST['code']));
  $result = verifyUserCode($conn, $code);
  
  if ($result) {
    $msg = "Email verified successfully! Welcome, " . htmlspecialchars($result['username']) . "! You can now login.";
    $msg_type = 'success';
    $verified = true;
  } else {
    $msg = "Invalid or expired verification code. Please check the code and try again.";
    $msg_type = 'error';
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verify Email - Ferry Booking</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .verify-box {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 30px;
      border-radius: 10px;
      text-align: center;
      margin-bottom: 30px;
    }
    .verify-box h2 {
      margin: 0 0 10px;
      font-size: 32px;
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
    .success-icon {
      font-size: 64px;
      margin: 20px 0;
    }
  </style>
</head>
<body>
  <div class="container small-container">
    <div class="header">
      <h1>Email Verification</h1>
      <p>Verify your account</p>
    </div>
    
    <div class="form-container">
      <?php if ($verified): ?>
        <div class="verify-box">
          <div class="success-icon">Success</div>
          <h2>Verified!</h2>
          <p>Your email has been successfully verified</p>
        </div>
      <?php else: ?>
        <div class="verify-box">
          <h2>Verification</h2>
          <p>Enter the 6-digit code sent to your email</p>
        </div>
      <?php endif; ?>
      
      <?php if ($msg): ?>
        <div class="message <?php echo $msg_type; ?>">
          <?php echo $msg; ?>
        </div>
      <?php endif; ?>
      
      <?php if (!$verified): ?>
        <form method="POST">
          <div class="form-group">
            <label>Verification Code</label>
            <input type="text" name="code" class="code-input" required maxlength="6" pattern="[0-9]{6}" placeholder="000000" autofocus>
            <small style="display:block; margin-top:8px; color:#666;">Check your email for the 6-digit code</small>
          </div>
          
          <button type="submit">Verify Email</button>
        </form>
        
        <p class="text-center mt-20" style="font-size:14px; color:#666;">
          Didn't receive the code? <a href="resend_verification.php">Resend verification email</a>
        </p>
      <?php else: ?>
        <div class="text-center mt-20">
          <a href="login.php" class="btn btn-primary">Go to Login</a>
        </div>
      <?php endif; ?>
      
      <p class="text-center mt-20">
        <a href="register.php">Back to registration</a>
      </p>
    </div>
  </div>
</body>
</html>