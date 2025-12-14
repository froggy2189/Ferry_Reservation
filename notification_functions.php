<?php
// Notification helper functions

// Create notifications table if not exists
function initNotificationsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT DEFAULT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(50) DEFAULT 'info',
        is_read TINYINT DEFAULT 0,
        related_booking_id INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(admin_id),
        INDEX(is_read),
        INDEX(created_at)
    )";
    return $conn->query($sql);
}

// Add notification for admin
function addAdminNotification($conn, $title, $message, $type = 'info', $booking_id = null) {
    $title = $conn->real_escape_string($title);
    $message = $conn->real_escape_string($message);
    $type = $conn->real_escape_string($type);
    $booking_id = $booking_id ? (int)$booking_id : 'NULL';
    
    $sql = "INSERT INTO notifications (title, message, type, related_booking_id) 
            VALUES ('$title', '$message', '$type', $booking_id)";
    return $conn->query($sql);
}

// Get unread notification count
function getUnreadNotificationCount($conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0");
    if ($result) {
        $row = $result->fetch_assoc();
        return (int)$row['count'];
    }
    return 0;
}

// Get recent notifications
function getRecentNotifications($conn, $limit = 10) {
    $limit = (int)$limit;
    $sql = "SELECT * FROM notifications ORDER BY created_at DESC LIMIT $limit";
    return $conn->query($sql);
}

// Mark notification as read
function markNotificationAsRead($conn, $notification_id) {
    $notification_id = (int)$notification_id;
    return $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $notification_id");
}

// Mark all notifications as read
function markAllNotificationsAsRead($conn) {
    return $conn->query("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
}

// Delete old notifications (older than 30 days)
function cleanOldNotifications($conn) {
    return $conn->query("DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
}

// Get notification icon based on type
function getNotificationIcon($type) {
    switch($type) {
        case 'success': return '✓';
        case 'warning': return '⚠';
        case 'error': return '✗';
        case 'booking': return '🎫';
        default: return 'ℹ';
    }
}

// Get notification color based on type
function getNotificationColor($type) {
    switch($type) {
        case 'success': return '#28a745';
        case 'warning': return '#ffc107';
        case 'error': return '#dc3545';
        case 'booking': return '#1e88e5';
        default: return '#17a2b8';
    }
}

// Initialize verification codes table
function initVerificationTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS user_verifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        verification_code VARCHAR(6) NOT NULL,
        is_verified TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NULL DEFAULT NULL,
        INDEX(verification_code),
        INDEX(user_id)
    )";
    $conn->query($sql);
    
    // Check if is_verified column exists before adding
    $check = $conn->query("SHOW COLUMNS FROM users LIKE 'is_verified'");
    if ($check && $check->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN is_verified TINYINT DEFAULT 0");
    }
}

// Generate verification code
function generateVerificationCode() {
    return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

// Create verification for user
function createUserVerification($conn, $user_id) {
    $user_id = (int)$user_id;
    $code = generateVerificationCode();
    $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    $sql = "INSERT INTO user_verifications (user_id, verification_code, expires_at) 
            VALUES ($user_id, '$code', '$expires')";
    
    if ($conn->query($sql)) {
        return $code;
    }
    return false;
}

// Verify user code
function verifyUserCode($conn, $code) {
    $code = $conn->real_escape_string($code);
    
    $sql = "SELECT uv.*, u.username, u.email 
            FROM user_verifications uv 
            JOIN users u ON uv.user_id = u.id 
            WHERE uv.verification_code = '$code' 
            AND uv.is_verified = 0 
            AND uv.expires_at > NOW() 
            LIMIT 1";
    
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $verification = $result->fetch_assoc();
        
        // Mark as verified
        $user_id = $verification['user_id'];
        $conn->query("UPDATE user_verifications SET is_verified = 1 WHERE user_id = $user_id");
        $conn->query("UPDATE users SET is_verified = 1 WHERE id = $user_id");
        
        return $verification;
    }
    return false;
}
?>