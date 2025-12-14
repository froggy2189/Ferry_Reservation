<?php
include 'database.php';
include 'notification_functions.php';
include 'email_config.php';

session_start();

// Initialize notifications table
initNotificationsTable($conn);

if (!isset($_SESSION['username'])) {
  header("Location: login.php");
  exit();
}

$username = $_SESSION['username'];
$user_query = "SELECT id, email FROM users WHERE username='$username'";
$user_result = $conn->query($user_query);
$user = $user_result->fetch_assoc();

if (!$user) {
  die("Error: User not found.");
}

$user_id = $user['id'];
$user_email = $user['email'];

if (!isset($_POST['ferry_id']) || !isset($_POST['payment_method'])) {
  die("Error: Missing info. <a href='reservation.php'>Go back</a>");
}

$ferry_id = $_POST['ferry_id'];
$payment_method = $_POST['payment_method'];

$ferry_query = "SELECT name, origin, destination, departure_date, price FROM ferries WHERE id='$ferry_id'";
$ferry_result = $conn->query($ferry_query);
$ferry = $ferry_result->fetch_assoc();

if (!$ferry) {
  die("Error: Ferry not found.");
}

$ticket_code = 'TKT-' . strtoupper(substr(md5(uniqid()), 0, 8));

$sql = "INSERT INTO bookings (user_id, ferry_id, payment_method, ticket_code) 
        VALUES ('$user_id', '$ferry_id', '$payment_method', '$ticket_code')";

if ($conn->query($sql) === TRUE) {
  $booking_id = $conn->insert_id;
  $amount = $ferry['price'];
  $route = $ferry['origin'] . ' → ' . $ferry['destination'];
  $departure = date('F d, Y', strtotime($ferry['departure_date']));
  
  // Send confirmation email to user
  if ($user_email) {
    $email_body = getBookingConfirmationEmail(
      $username,
      $ticket_code,
      $ferry['name'],
      $route,
      $departure,
      $amount
    );
    sendEmail($user_email, "Ferry Booking Confirmation - " . $ticket_code, $email_body);
  }
  
  // Add notification for admin
  $notification_title = "New Booking: " . $ticket_code;
  $notification_message = "$username booked {$ferry['name']} from {$ferry['origin']} to {$ferry['destination']} for ₱" . number_format($amount, 2) . " via $payment_method";
  addAdminNotification($conn, $notification_title, $notification_message, 'booking', $booking_id);
  
  // Send email notification to admin (optional - can be configured in admin settings)
  $admin_email = "admin@ferrybooking.com";
  $admin_email_body = getAdminNotificationEmail(
    $username,
    $ticket_code,
    $ferry['name'],
    $route,
    $payment_method,
    $amount
  );
  // Uncomment to enable admin email notifications:
  // sendEmail($admin_email, "New Booking Alert - " . $ticket_code, $admin_email_body);
  
  $qr_url = "";
  
  if($payment_method == 'GCash') {
    $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=GCash:09123456789:Amount:" . $amount . ":Ref:" . $ticket_code;
  } elseif($payment_method == 'PayPal') {
    $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=paypal.me/FerryBooking/" . $amount . "?note=" . $ticket_code;
  } elseif($payment_method == 'Credit Card') {
    $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=Payment:Card:Amt:" . $amount . ":Ref:" . $ticket_code;
  } else {
    $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=Ticket:" . $ticket_code . ":Amt:PHP" . $amount;
  }
?>
<!DOCTYPE html>
<html>
<head>
  <title>Booking Confirmed</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .qr-box {
      background: #f5f5f5;
      border-radius: 10px;
      padding: 20px;
      text-align: center;
      margin: 20px 0;
      border: 2px dashed #667eea;
    }
    .qr-box h3 {
      margin-bottom: 15px;
    }
    .qr-code {
      background: white;
      padding: 15px;
      border-radius: 8px;
      display: inline-block;
      margin: 10px 0;
    }
    .payment-info {
      background: #d9edf7;
      padding: 15px;
      border-radius: 8px;
      margin-top: 15px;
      text-align: left;
    }
    .payment-info ul {
      margin-left: 20px;
      margin-top: 10px;
    }
    .email-sent {
      background: #d4edda;
      border-left: 4px solid #28a745;
      padding: 12px;
      margin-top: 15px;
      border-radius: 5px;
      font-size: 14px;
    }
  </style>
</head>
<body>
  <div class="container small-container" style="max-width:600px;">
    <div class="header">
      <h1>Booking Confirmed!</h1>
      <p>Your ticket is ready</p>
    </div>
    
    <div class="content">
      <?php if ($user_email): ?>
      <div class="email-sent">
        ✓ A confirmation email has been sent to <strong><?php echo htmlspecialchars($user_email); ?></strong>
      </div>
      <?php endif; ?>
      
      <div class="card">
        <div class="card-header">Booking Details</div>
        <div class="card-body">
          <p><strong>Ticket Code:</strong> <span style="color:#667eea;font-size:18px;font-weight:bold;"><?php echo $ticket_code; ?></span></p>
          <hr style="margin:15px 0;border:0;border-top:1px solid #ddd;">
          <p><strong>Ferry:</strong> <?php echo $ferry['name']; ?></p>
          <p><strong>Route:</strong> <?php echo $ferry['origin']; ?> → <?php echo $ferry['destination']; ?></p>
          <p><strong>Departure:</strong> <?php echo date('M d, Y', strtotime($ferry['departure_date'])); ?></p>
          <p><strong>Payment:</strong> <?php echo $payment_method; ?></p>
          <p><strong>Amount:</strong> <span style="color:#28a745;font-size:20px;font-weight:bold;">₱<?php echo number_format($ferry['price'], 2); ?></span></p>
        </div>
      </div>
      
      <?php if ($payment_method !== 'Cash on Site'): ?>
      <div class="qr-box">
        <h3>Scan to Pay - <?php echo $payment_method; ?></h3>
        <div class="qr-code">
          <img src="<?php echo $qr_url; ?>" alt="Payment QR">
        </div>
        
        <div class="payment-info">
          <strong>How to pay:</strong>
          <ul>
            <?php if ($payment_method === 'GCash'): ?>
              <li>Open GCash app</li>
              <li>Scan QR code</li>
              <li>Check amount: ₱<?php echo number_format($amount, 2); ?></li>
              <li>Complete payment</li>
            <?php elseif ($payment_method === 'PayPal'): ?>
              <li>Open PayPal app</li>
              <li>Scan QR code</li>
              <li>Confirm payment</li>
            <?php else: ?>
              <li>Use banking app</li>
              <li>Scan QR code</li>
              <li>Verify details</li>
              <li>Complete payment</li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
      <?php else: ?>
      <div class="qr-box">
        <h3>Your Ticket QR</h3>
        <div class="qr-code">
          <img src="<?php echo $qr_url; ?>" alt="Ticket QR">
        </div>
        
        <div class="payment-info">
          <strong>Cash Payment:</strong>
          <ul>
            <li>Show this QR at ferry counter</li>
            <li>Pay: ₱<?php echo number_format($amount, 2); ?></li>
            <li>Code: <?php echo $ticket_code; ?></li>
          </ul>
        </div>
      </div>
      <?php endif; ?>
      
      <div class="message success">
        Save your code: <strong><?php echo $ticket_code; ?></strong>
      </div>
      
      <div class="text-center">
        <a href="view_tickets.php" class="btn btn-primary">My Tickets</a>
        <a href="reservation.php" class="btn btn-success">Book Another</a>
      </div>
    </div>
  </div>
</body>
</html>
<?php
} else {
  echo "Error: " . $conn->error;
}
?>