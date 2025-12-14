<?php
// Email configuration using PHPMailer
require_once 'PHPMailer/Exception.php';
require_once 'PHPMailer/PHPMailer.php';
require_once 'PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

define('SMTP_HOST', 'smtp.gmail.com');                    // Gmail SMTP server
define('SMTP_PORT', 587);                                  // Gmail SMTP port
define('SMTP_USERNAME', 'kurtortega3322@gmail.com');          
define('SMTP_PASSWORD', 'jzdvzzbtwsckdcsg');     
define('SYSTEM_EMAIL', 'kurtortega3322@gmail.com');           
define('SYSTEM_NAME', 'Ferry Booking System');             // System name in emails
define('ADMIN_EMAIL', 'admin@ferrybooking.com');          // Admin email for notifications

/**
 * Send email using PHPMailer
 * 
 * @param string $to - Recipient email address
 * @param string $subject - Email subject
 * @param string $body - Email body (HTML)
 * @param bool $isHTML - Send as HTML email (default: true)
 * @return bool - True if sent successfully, false otherwise
 */
function sendEmail($to, $subject, $body, $isHTML = true) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        
        // Disable SSL verification (for local development only)
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Recipients
        $mail->setFrom(SYSTEM_EMAIL, SYSTEM_NAME);
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML($isHTML);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->CharSet = 'UTF-8';
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log error
        error_log("Email sending failed: {$mail->ErrorInfo}");
        return false;
    }
}

function getVerificationEmailTemplate($username, $verification_code, $verification_link) {
    $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(to right, #1e88e5, #1565c0); color: white; padding: 40px 30px; text-align: center; }
        .header h1 { margin: 0; font-size: 28px; }
        .content { padding: 40px 30px; }
        .content p { color: #333; line-height: 1.6; margin-bottom: 20px; }
        .code-box { background: #f0f7ff; border-left: 4px solid #1e88e5; padding: 20px; margin: 30px 0; text-align: center; }
        .code { font-size: 32px; font-weight: bold; color: #1e88e5; letter-spacing: 5px; font-family: monospace; }
        .btn { display: inline-block; background: #1e88e5; color: white; padding: 15px 40px; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 20px 0; }
        .footer { background: #f9f9f9; padding: 20px 30px; text-align: center; color: #666; font-size: 14px; border-top: 1px solid #ddd; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Ferry Booking System</h1>
            <p style="margin:10px 0 0;">Verify Your Account</p>
        </div>
        
        <div class="content">
            <p>Hello <strong>' . htmlspecialchars($username) . '</strong>,</p>
            
            <p>Thank you for registering with Ferry Booking System! To complete your registration and start booking ferry tickets, please verify your email address.</p>
            
            <div class="code-box">
                <p style="margin:0 0 10px; color:#666; font-size:14px;">Your Verification Code:</p>
                <div class="code">' . $verification_code . '</div>
            </div>
            
            <p style="text-align:center;">Or click the button below to verify automatically:</p>
            
            <div style="text-align:center;">
                <a href="' . $verification_link . '" class="btn">Verify Email Address</a>
            </div>
            
            <p style="margin-top:30px; color:#666; font-size:14px;">This verification code will expire in 24 hours. If you did not create an account, please ignore this email.</p>
        </div>
        
        <div class="footer">
            <p><strong>Ferry Booking System</strong></p>
            <p>Need help? Contact us at support@ferrybooking.com</p>
            <p style="margin-top:15px; font-size:12px;">2025 Ferry Booking System. All rights reserved.</p>
        </div>
    </div>
</body>
</html>';
    return $html;
}

function getBookingConfirmationEmail($username, $ticket_code, $ferry_name, $route, $departure_date, $price) {
    $formatted_price = number_format($price, 2);
    $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(to right, #28a745, #218838); color: white; padding: 40px 30px; text-align: center; }
        .content { padding: 40px 30px; }
        .ticket-box { background: #f8f9fa; border: 2px dashed #28a745; border-radius: 10px; padding: 25px; margin: 20px 0; }
        .ticket-code { font-size: 24px; font-weight: bold; color: #28a745; text-align: center; margin: 15px 0; font-family: monospace; letter-spacing: 2px; }
        .detail-row { margin: 10px 0; padding: 10px 0; border-bottom: 1px solid #eee; }
        .detail-label { color: #666; font-size: 14px; }
        .detail-value { color: #333; font-weight: bold; font-size: 16px; margin-top: 5px; }
        .footer { background: #f9f9f9; padding: 20px 30px; text-align: center; color: #666; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Booking Confirmed!</h1>
            <p>Your ferry ticket is ready</p>
        </div>
        
        <div class="content">
            <p>Hello <strong>' . htmlspecialchars($username) . '</strong>,</p>
            <p>Your ferry booking has been confirmed. Here are your ticket details:</p>
            
            <div class="ticket-box">
                <div style="text-align:center; color:#666; margin-bottom:10px;">TICKET CODE</div>
                <div class="ticket-code">' . $ticket_code . '</div>
                
                <div class="detail-row">
                    <div class="detail-label">Ferry</div>
                    <div class="detail-value">' . htmlspecialchars($ferry_name) . '</div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Route</div>
                    <div class="detail-value">' . htmlspecialchars($route) . '</div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Departure Date</div>
                    <div class="detail-value">' . $departure_date . '</div>
                </div>
                
                <div class="detail-row" style="border:none;">
                    <div class="detail-label">Total Amount</div>
                    <div class="detail-value" style="color:#28a745; font-size:24px;">PHP ' . $formatted_price . '</div>
                </div>
            </div>
            
            <div style="background:#fff3cd; border-left:4px solid #ffc107; padding:15px; margin:20px 0; border-radius:5px;">
                <strong>Important Reminders:</strong>
                <ul style="margin:10px 0; padding-left:20px;">
                    <li>Arrive at the port at least 30 minutes before departure</li>
                    <li>Bring a valid ID for verification</li>
                    <li>Keep this ticket code until you reach your destination</li>
                </ul>
            </div>
        </div>
        
        <div class="footer">
            <p><strong>Thank you for choosing Ferry Booking System!</strong></p>
            <p>Safe travels!</p>
        </div>
    </div>
</body>
</html>';
    return $html;
}

function getAdminNotificationEmail($username, $ticket_code, $ferry_name, $route, $payment_method, $price) {
    $formatted_price = number_format($price, 2);
    $current_time = date('F d, Y h:i A');
    $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 10px; overflow: hidden; }
        .header { background: linear-gradient(to right, #1e88e5, #1565c0); color: white; padding: 30px; text-align: center; }
        .content { padding: 30px; }
        .booking-info { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .info-row { display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0; border-bottom: 1px solid #ddd; }
        .label { color: #666; }
        .value { font-weight: bold; color: #333; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>New Booking Alert</h1>
            <p>A new ferry ticket has been booked</p>
        </div>
        
        <div class="content">
            <p><strong>New booking details:</strong></p>
            
            <div class="booking-info">
                <div class="info-row">
                    <span class="label">Customer:</span>
                    <span class="value">' . htmlspecialchars($username) . '</span>
                </div>
                <div class="info-row">
                    <span class="label">Ticket Code:</span>
                    <span class="value">' . $ticket_code . '</span>
                </div>
                <div class="info-row">
                    <span class="label">Ferry:</span>
                    <span class="value">' . htmlspecialchars($ferry_name) . '</span>
                </div>
                <div class="info-row">
                    <span class="label">Route:</span>
                    <span class="value">' . htmlspecialchars($route) . '</span>
                </div>
                <div class="info-row">
                    <span class="label">Payment Method:</span>
                    <span class="value">' . htmlspecialchars($payment_method) . '</span>
                </div>
                <div class="info-row" style="border:none;">
                    <span class="label">Amount:</span>
                    <span class="value" style="color:#28a745; font-size:20px;">PHP ' . $formatted_price . '</span>
                </div>
            </div>
            
            <p style="color:#666; font-size:14px; margin-top:20px;">Time: ' . $current_time . '</p>
        </div>
    </div>
</body>
</html>';
    return $html;
}
?>