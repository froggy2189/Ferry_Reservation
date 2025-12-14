<?php
session_start(); 
include '../database.php';

$err = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $u = $conn->real_escape_string($_POST['username']);
  $p = $_POST['password'];
  $res = $conn->query("SELECT * FROM admins WHERE username='$u' LIMIT 1");
  if ($res && $res->num_rows>0) {
    $a = $res->fetch_assoc();
    if (password_verify($p, $a['password'])) {
      $_SESSION['admin_id']=$a['id']; 
      $_SESSION['admin']=$a['username'];
      header("Location: admin_dashboard.php"); 
      exit;
    } else $err="Wrong password";
  } else $err="Admin not found";
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Admin Login</title>
  <link rel="stylesheet" href="../css/admin_style.css">
</head>
<body>
  <div class="container small-container">
    <div class="header">
      <h1>Admin Login</h1>
      <p>Administrator Access Only</p>
    </div>
    
    <div class="form-container">
      <?php if ($err): ?>
        <div class="message error"><?php echo $err; ?></div>
      <?php endif; ?>
      
      <div class="message info" style="font-size:13px;">
        <strong>Default credentials:</strong><br>
        Username: <code>admin</code><br>
        Password: <code>admin123</code><br>
        <small>Run admin_create.php first if you haven't created an admin account.</small>
      </div>
      
      <form method="POST">
        <div class="form-group">
          <label>Username</label>
          <input type="text" name="username" required placeholder="admin">
        </div>
        
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" required>
        </div>
        
        <button type="submit">Login as Admin</button>
      </form>
      
      <p class="text-center mt-20">
        <a href="../login.php">Back to user login</a>
      </p>
    </div>
  </div>
</body>
</html>