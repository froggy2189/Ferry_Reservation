<?php
include 'database.php';
session_start();
include 'session_handler.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}

$user_id = (int)$_SESSION['user_id'];

// Check if cancellation reason is provided
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['cancel_reason'])) {
  $booking_id = (int)$_POST['id'];
  $cancel_reason = $conn->real_escape_string($_POST['cancel_reason']);
  
  // Verify the booking belongs to the user
  $verify = $conn->query("SELECT id FROM bookings WHERE id = $booking_id AND user_id = $user_id AND status = 'Booked'");
  
  if ($verify->num_rows > 0) {
    // Update booking with cancellation reason
    $update = $conn->query("UPDATE bookings SET status = 'Cancelled', cancellation_reason = '$cancel_reason' WHERE id = $booking_id");
    
    if ($update) {
      $_SESSION['message'] = "Booking cancelled successfully.";
      $_SESSION['message_type'] = "success";
    } else {
      $_SESSION['message'] = "Error cancelling booking.";
      $_SESSION['message_type'] = "error";
    }
  } else {
    $_SESSION['message'] = "Invalid booking or already cancelled.";
    $_SESSION['message_type'] = "error";
  }
} else {
  $_SESSION['message'] = "Invalid cancellation request.";
  $_SESSION['message_type'] = "error";
}

header("Location: view_tickets.php");
exit();
?>