<?php
include 'database.php';
session_start();

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
  die("Invalid request");
}

$booking_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

$query = "SELECT b.*, f.name, f.origin, f.destination, f.departure_date, f.departure_time, f.arrival_time, f.price, u.username, u.email
          FROM bookings b
          JOIN ferries f ON b.ferry_id = f.id
          JOIN users u ON b.user_id = u.id
          WHERE b.id = $booking_id AND b.user_id = $user_id";
$result = $conn->query($query);

if ($result->num_rows == 0) {
  die("Ticket not found");
}

$ticket = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
  <title>Ferry Ticket - <?php echo $ticket['ticket_code']; ?></title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    body {
      font-family: Arial, sans-serif;
      padding: 20px;
      background: white;
    }
    .ticket-container {
      max-width: 800px;
      margin: 0 auto;
      border: 3px solid #1e88e5;
      border-radius: 10px;
      overflow: hidden;
    }
    .ticket-header {
      background: linear-gradient(to right, #1e88e5, #1565c0);
      color: white;
      padding: 30px;
      text-align: center;
    }
    .ticket-header h1 {
      font-size: 32px;
      margin-bottom: 10px;
    }
    .ticket-code {
      font-size: 24px;
      font-weight: bold;
      background: white;
      color: #1e88e5;
      padding: 10px 20px;
      border-radius: 5px;
      display: inline-block;
      margin-top: 15px;
    }
    .ticket-body {
      padding: 40px;
    }
    .info-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 30px;
      margin: 30px 0;
    }
    .info-item {
      padding: 15px;
      background: #f5f5f5;
      border-radius: 5px;
    }
    .info-label {
      font-size: 12px;
      color: #666;
      text-transform: uppercase;
      margin-bottom: 5px;
    }
    .info-value {
      font-size: 18px;
      font-weight: bold;
      color: #333;
    }
    .route-display {
      text-align: center;
      font-size: 28px;
      font-weight: bold;
      color: #1e88e5;
      margin: 30px 0;
      padding: 20px;
      background: #e3f2fd;
      border-radius: 10px;
    }
    .price-display {
      text-align: center;
      font-size: 36px;
      font-weight: bold;
      color: #28a745;
      margin: 30px 0;
    }
    .ticket-footer {
      border-top: 2px dashed #ccc;
      padding: 20px 40px;
      background: #f9f9f9;
      text-align: center;
      font-size: 12px;
      color: #666;
    }
    .status-badge {
      display: inline-block;
      padding: 8px 15px;
      border-radius: 20px;
      font-weight: bold;
      <?php if($ticket['status'] == 'Cancelled'): ?>
      background: #f44336;
      color: white;
      <?php else: ?>
      background: #28a745;
      color: white;
      <?php endif; ?>
    }
    @media print {
      body {
        padding: 0;
      }
      .no-print {
        display: none;
      }
    }
    .print-btn {
      text-align: center;
      margin: 20px 0;
    }
    .print-btn button {
      padding: 12px 30px;
      background: #1e88e5;
      color: white;
      border: none;
      border-radius: 5px;
      font-size: 16px;
      cursor: pointer;
    }
  </style>
</head>
<body>
  <div class="print-btn no-print">
    <button onclick="window.print()">Print Ticket</button>
    <button onclick="window.close()" style="background:#666;">Close</button>
  </div>

  <div class="ticket-container">
    <div class="ticket-header">
      <h1>FERRY TICKET</h1>
      <p>Ferry Booking System</p>
      <div class="ticket-code"><?php echo $ticket['ticket_code']; ?></div>
    </div>
    
    <div class="ticket-body">
      <div class="route-display">
        <?php echo $ticket['origin']; ?> → <?php echo $ticket['destination']; ?>
      </div>
      
      <div class="info-grid">
        <div class="info-item">
          <div class="info-label">Passenger Name</div>
          <div class="info-value"><?php echo strtoupper($ticket['username']); ?></div>
        </div>
        
        <div class="info-item">
          <div class="info-label">Ferry</div>
          <div class="info-value"><?php echo $ticket['name']; ?></div>
        </div>
        
        <div class="info-item">
          <div class="info-label">Departure Date</div>
          <div class="info-value"><?php echo date('F d, Y', strtotime($ticket['departure_date'])); ?></div>
        </div>
        
        <div class="info-item">
          <div class="info-label">Departure Time</div>
          <div class="info-value">
            <?php echo $ticket['departure_time'] ? date('h:i A', strtotime($ticket['departure_time'])) : 'TBA'; ?>
          </div>
        </div>
        
        <div class="info-item">
          <div class="info-label">Arrival Time</div>
          <div class="info-value">
            <?php echo $ticket['arrival_time'] ? date('h:i A', strtotime($ticket['arrival_time'])) : 'TBA'; ?>
          </div>
        </div>
        
        <div class="info-item">
          <div class="info-label">Payment Method</div>
          <div class="info-value"><?php echo $ticket['payment_method']; ?></div>
        </div>
        
        <div class="info-item">
          <div class="info-label">Booking Date</div>
          <div class="info-value"><?php echo date('F d, Y', strtotime($ticket['booking_date'])); ?></div>
        </div>
        
        <div class="info-item">
          <div class="info-label">Status</div>
          <div class="info-value">
            <span class="status-badge"><?php echo $ticket['status']; ?></span>
          </div>
        </div>
      </div>
      
      <div class="price-display">
        FARE: ₱<?php echo number_format($ticket['price'], 2); ?>
      </div>
    </div>
    
    <div class="ticket-footer">
      <p><strong>IMPORTANT REMINDERS:</strong></p>
      <p>• Please arrive at the port at least 30 minutes before departure</p>
      <p>• Bring a valid ID for verification</p>
      <p>• This ticket is non-transferable</p>
      <p>• Keep this ticket until you reach your destination</p>
      <br>
      <p>Printed on: <?php echo date('F d, Y h:i A'); ?></p>
    </div>
  </div>
</body>
</html>