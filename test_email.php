<?php
require 'email_config.php';

// ============================================
// CHANGE THIS TO YOUR EMAIL ADDRESS
// ============================================
$test_to = "kurtortega3322@gmail.com"; // PUT YOUR ACTUAL EMAIL HERE

echo "<h2>Sending test email...</h2>";
echo "<p>To: <strong>$test_to</strong></p>";
echo "<hr>";

// Test verification email
$test_body = getVerificationEmailTemplate(
    "John Doe",
    "123456",
    "http://localhost/ferryReservation/verify.php?code=123456"
);

$result = sendEmail($test_to, "Test Email - Ferry Booking System", $test_body);

if ($result) {
    echo "<div style='background:#d4edda; border-left:4px solid #28a745; padding:20px; margin:20px 0;'>";
    echo "<h3 style='color:#28a745; margin:0 0 10px;'>✅ Email Sent Successfully!</h3>";
    echo "<p>Check your inbox: <strong>$test_to</strong></p>";
    echo "<p style='font-size:14px; color:#666;'>The email might be in your spam folder. Check there if you don't see it in your inbox.</p>";
    echo "</div>";
    
    echo "<hr>";
    echo "<h3>Preview of Email Template:</h3>";
    echo "<div style='border:2px solid #ddd; padding:20px; max-width:800px; margin:20px 0; background:#f9f9f9;'>";
    echo $test_body;
    echo "</div>";
} else {
    echo "<div style='background:#f8d7da; border-left:4px solid #dc3545; padding:20px; margin:20px 0;'>";
    echo "<h3 style='color:#dc3545; margin:0 0 10px;'>❌ Email Failed to Send</h3>";
    echo "<p><strong>Possible issues:</strong></p>";
    echo "<ul>";
    echo "<li>Check that SMTP_USERNAME is your actual Gmail address</li>";
    echo "<li>Check that SMTP_PASSWORD is your Gmail App Password (16 characters)</li>";
    echo "<li>Make sure 2-Step Verification is enabled on your Google Account</li>";
    echo "<li>Check that PHPMailer folder is in the correct location</li>";
    echo "</ul>";
    echo "<p>Open <strong>email_config.php</strong> and update the settings at the top.</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Email Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            max-width: 1000px;
            margin: 0 auto;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Ferry Booking System - Email Test</h1>
        <p><a href="test_email.php">Refresh Test</a> | <a href="email_config.php">Edit Config</a></p>
    </div>
</body>
</html>