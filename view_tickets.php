<?php
include 'database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}

// Use user_id directly from session - NO QUERY NEEDED!
$user_id = (int)$_SESSION['user_id'];

// add columns if they dont exist
$check = $conn->query("SHOW COLUMNS FROM bookings LIKE 'status'");
if ($check->num_rows == 0) {
  $conn->query("ALTER TABLE bookings ADD COLUMN status VARCHAR(20) DEFAULT 'Booked'");
}

$check2 = $conn->query("SHOW COLUMNS FROM bookings LIKE 'ticket_code'");
if ($check2->num_rows == 0) {
  $conn->query("ALTER TABLE bookings ADD COLUMN ticket_code VARCHAR(50)");
}

// Add cancellation_reason column if it doesn't exist
$check3 = $conn->query("SHOW COLUMNS FROM bookings LIKE 'cancellation_reason'");
if ($check3->num_rows == 0) {
  $conn->query("ALTER TABLE bookings ADD COLUMN cancellation_reason VARCHAR(100)");
}

$query = "SELECT b.id, b.status, b.ticket_code, b.booking_date, f.name, f.origin, f.destination, f.departure_date, f.departure_time, f.arrival_time, f.price, b.payment_method 
          FROM bookings b 
          JOIN ferries f ON b.ferry_id = f.id 
          WHERE b.user_id = $user_id
          ORDER BY b.id DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html>
<head>
  <title>My Tickets</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    @media print {
      .no-print {
        display: none !important;
      }
      body {
        background: white;
      }
      .container {
        box-shadow: none;
      }
    }
    
    /* Modal styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0,0,0,0.5);
    }
    
    .modal-content {
      background-color: white;
      margin: 10% auto;
      padding: 30px;
      border-radius: 8px;
      width: 90%;
      max-width: 500px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .modal-header {
      margin-bottom: 20px;
    }
    
    .modal-header h3 {
      margin: 0;
      color: #333;
    }
    
    .cancel-reason {
      margin: 15px 0;
    }
    
    .cancel-reason label {
      display: block;
      padding: 12px;
      border: 2px solid #e0e0e0;
      border-radius: 6px;
      cursor: pointer;
      transition: all 0.3s;
      margin-bottom: 10px;
    }
    
    .cancel-reason label:hover {
      border-color: #007bff;
      background-color: #f8f9fa;
    }
    
    .cancel-reason input[type="radio"] {
      display: none;
    }
    
    .cancel-reason input[type="radio"]:checked + label {
      border-color: #007bff;
      background-color: #e7f3ff;
    }
    
    .modal-buttons {
      margin-top: 25px;
      text-align: right;
    }
    
    .modal-buttons button {
      margin-left: 10px;
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
    }
    
    .btn-cancel-modal {
      background-color: #6c757d;
      color: white;
    }
    
    .btn-confirm-cancel {
      background-color: #dc3545;
      color: white;
    }
    
    .btn-confirm-cancel:disabled {
      background-color: #ccc;
      cursor: not-allowed;
    }
  </style>
  <script>
    function printTicket(id) {
      var printWindow = window.open('print_ticket.php?id=' + id, '_blank');
      printWindow.focus();
    }
    
    function showCancelModal(bookingId) {
      document.getElementById('cancelModal').style.display = 'block';
      document.getElementById('booking_id').value = bookingId;
      // Reset radio buttons
      var radios = document.getElementsByName('cancel_reason');
      for(var i = 0; i < radios.length; i++) {
        radios[i].checked = false;
      }
      document.getElementById('confirmCancelBtn').disabled = true;
    }
    
    function closeCancelModal() {
      document.getElementById('cancelModal').style.display = 'none';
    }
    
    function enableConfirmButton() {
      document.getElementById('confirmCancelBtn').disabled = false;
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
      var modal = document.getElementById('cancelModal');
      if (event.target == modal) {
        closeCancelModal();
      }
    }
  </script>
</head>
<body>
  <div class="container">
    <div class="header no-print">
      <h1>My Tickets</h1>
      <p>Your bookings</p>
    </div>
    
    <div class="nav no-print">
      <span class="welcome-text"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
      <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="reservation.php">Book Ferry</a>
        <a href="logout.php">Logout</a>
      </div>
    </div>
    
    <div class="content">
      <h2>My Bookings</h2>
      
      <?php if ($result->num_rows == 0): ?>
        <div class="message info">
          No tickets yet. <a href="reservation.php">Book your first ferry!</a>
        </div>
      <?php else: ?>
        <table>
          <tr>
            <th>Ticket Code</th>
            <th>Ferry</th>
            <th>Route</th>
            <th>Departure</th>
            <th>Payment</th>
            <th>Price</th>
            <th>Status</th>
            <th class="no-print">Actions</th>
          </tr>
          <?php while($row = $result->fetch_assoc()): 
            $status = $row['status'] ?? 'Booked';
            $class = ($status == 'Cancelled') ? 'status-cancelled' : 'status-booked';
          ?>
          <tr class="<?php echo $class; ?>">
            <td><strong><?php echo htmlspecialchars($row['ticket_code'] ?? 'N/A'); ?></strong></td>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <td><span class="route-badge"><?php echo htmlspecialchars($row['origin']); ?> to <?php echo htmlspecialchars($row['destination']); ?></span></td>
            <td>
              <?php echo date('M d, Y', strtotime($row['departure_date'])); ?>
              <?php if($row['departure_time']): ?>
                <br><small><?php echo date('h:i A', strtotime($row['departure_time'])); ?></small>
              <?php endif; ?>
            </td>
            <td><span class="payment-badge"><?php echo htmlspecialchars($row['payment_method']); ?></span></td>
            <td><strong>₱<?php echo number_format($row['price'], 2); ?></strong></td>
            <td>
              <?php if($status == 'Booked'): ?>
                <span class="status-badge status-active">Booked</span>
              <?php else: ?>
                <span class="status-badge status-inactive">Cancelled</span>
              <?php endif; ?>
            </td>
            <td class="no-print">
              <?php if($status == 'Booked'): ?>
                <button onclick="printTicket(<?php echo $row['id']; ?>)" class="btn btn-primary btn-small">Print</button>
                <button onclick="showCancelModal(<?php echo $row['id']; ?>)" class="btn btn-danger btn-small">Cancel</button>
              <?php else: ?>
                <span style="color:#999;">-</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endwhile; ?>
        </table>
      <?php endif; ?>
    </div>
  </div>
  
  <!-- Cancellation Modal -->
  <div id="cancelModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Cancel Booking</h3>
        <p>Please select a reason for cancellation:</p>
      </div>
      
      <form action="cancel_booking.php" method="POST">
        <input type="hidden" name="id" id="booking_id">
        
        <div class="cancel-reason">
          <input type="radio" name="cancel_reason" value="Change of plans" id="reason1" onclick="enableConfirmButton()">
          <label for="reason1">Change of plans</label>
          
          <input type="radio" name="cancel_reason" value="Found a better option" id="reason2" onclick="enableConfirmButton()">
          <label for="reason2">Found a better option</label>
          
          <input type="radio" name="cancel_reason" value="Weather concerns" id="reason3" onclick="enableConfirmButton()">
          <label for="reason3">Weather concerns</label>
          
          <input type="radio" name="cancel_reason" value="Schedule conflict" id="reason4" onclick="enableConfirmButton()">
          <label for="reason4">Schedule conflict</label>
          
          <input type="radio" name="cancel_reason" value="Personal reasons" id="reason5" onclick="enableConfirmButton()">
          <label for="reason5">Personal reasons</label>
          
          <input type="radio" name="cancel_reason" value="Other" id="reason6" onclick="enableConfirmButton()">
          <label for="reason6">Other</label>
        </div>
        
        <div class="modal-buttons">
          <button type="button" onclick="closeCancelModal()" class="btn-cancel-modal">Close</button>
          <button type="submit" id="confirmCancelBtn" class="btn-confirm-cancel" disabled>Confirm Cancellation</button>
        </div>
      </form>
    </div>
  </div>
</body>
</html>