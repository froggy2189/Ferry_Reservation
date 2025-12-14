<?php
include 'database.php';
session_start();
include 'session_handler.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Home - Ferry Booking</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Ferry Booking System</h1>
      <p>Book your ferry tickets</p>
    </div>
    
    <div class="nav">
      <span class="welcome-text"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
      <div class="nav-links">
        <a href="reservation.php">Book Ferry</a>
        <a href="view_tickets.php">My Tickets</a>
        <a href="logout.php">Logout</a>
      </div>
    </div>
    
    <div class="content">
      <h2>Welcome!</h2>
      
      <div class="grid grid-2">
        <div class="card">
          <div class="card-header">Book a Ferry</div>
          <div class="card-body">
            <p>Search for available ferries and book your tickets.</p>
            <a href="reservation.php" class="btn btn-primary mt-20">Start Booking</a>
          </div>
        </div>
        
        <div class="card">
          <div class="card-header">My Tickets</div>
          <div class="card-body">
            <p>View your booked tickets and manage reservations.</p>
            <a href="view_tickets.php" class="btn btn-primary mt-20">View Tickets</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>