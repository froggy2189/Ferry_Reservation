<?php
include 'database.php';
session_start();
include 'session_handler.php';

$err = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $email = isset($_POST['email']) ? $conn->real_escape_string(trim($_POST['email'])) : '';
  $password = isset($_POST['password']) ? trim($_POST['password']) : '';
  
  if (empty($email) || empty($password)) {
    $err = "Please enter both email and password.";
  } else {
    $r = $conn->query("SELECT * FROM users WHERE email='$email' LIMIT 1");
    
    if ($r && $r->num_rows === 1) {
      $u = $r->fetch_assoc();
      
      if (isset($u['is_verified']) && $u['is_verified'] == 0) {
        $err = "Please verify your email address before logging in. <a href='verify.php' style='color:#1e88e5;font-weight:bold;'>Verify now</a>";
      } elseif (password_verify($password, $u['password'])) {
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['username'] = $u['username'];
        $_SESSION['email'] = $u['email'];
        
        session_write_close(); // Force session save
        
        header("Location: index.php");
        exit();
      } else {
        $err = "Wrong password. Please try again.";
      }
    } else {
      $err = "Email address not found. Please check your email or <a href='register.php' style='color:#1e88e5;font-weight:bold;'>create an account</a>.";
    }
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Login - Ferry Booking</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .forgot-link {
      text-align: right;
      margin-top: -10px;
      margin-bottom: 15px;
      font-size: 13px;
    }
    .admin-link {
      text-align: center;
      margin-top: 20px;
      padding-top: 20px;
      border-top: 1px solid #ddd;
      font-size: 13px;
      color: #666;
    }
    .verification-reminder {
      background: #d9edf7;
      border-left: 4px solid #31708f;
      padding: 12px;
      margin-bottom: 20px;
      border-radius: 5px;
      font-size: 13px;
    }
  </style>
</head>
<body>
  <div class="container small-container">
    <div class="header">
      <h1>Ferry Booking System</h1>
      <p>Please login to continue</p>
    </div>
    
    <div class="form-container">
      <?php if ($err): ?>
        <div class="message error"><?php echo $err; ?></div>
      <?php endif; ?>
      
      <?php if (isset($_GET['registered'])): ?>
        <div class="verification-reminder">
          <strong>✓ Registration successful!</strong><br>
          Please check your email and verify your account before logging in.
        </div>
      <?php endif; ?>
      
      <form method="POST">
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" name="email" required placeholder="your.email@example.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>
        
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" required placeholder="Enter your password">
        </div>      
        <button type="submit">Login</button>
      </form>
      
      <p class="text-center mt-20">
        Don't have an account? <a href="register.php">Sign up here</a>
      </p>
      
      <div class="admin-link">
        Are you an administrator? <a href="admin/admin_login.php">Admin Login</a>
      </div>
    </div>
  </div>
</body>
</html>