<?php 
session_start(); 
include '../database.php';
include '../notification_functions.php';

if (!isset($_SESSION['admin_id'])) { 
  header("Location: admin_login.php"); 
  exit; 
}

// Initialize notifications
initNotificationsTable($conn);

// Mark notification as read if requested
if (isset($_GET['read_notification'])) {
  $notif_id = (int)$_GET['read_notification'];
  markNotificationAsRead($conn, $notif_id);
  header("Location: admin_dashboard.php");
  exit;
}

// Mark all as read
if (isset($_GET['mark_all_read'])) {
  markAllNotificationsAsRead($conn);
  header("Location: admin_dashboard.php");
  exit;
}

// Get unread count and recent notifications
$unread_count = getUnreadNotificationCount($conn);
$notifications = getRecentNotifications($conn, 5);

// Get KPIs
$today = date('Y-m-d');
$this_month = date('Y-m');

// Total bookings today
$bookings_today = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE DATE(booking_date) = '$today'")->fetch_assoc()['count'];

// Total revenue today
$revenue_today = $conn->query("SELECT SUM(f.price) as total FROM bookings b JOIN ferries f ON b.ferry_id=f.id WHERE DATE(b.booking_date) = '$today'")->fetch_assoc()['total'] ?? 0;

// Total bookings this month
$bookings_month = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE DATE_FORMAT(booking_date, '%Y-%m') = '$this_month'")->fetch_assoc()['count'];

// Total revenue this month
$revenue_month = $conn->query("SELECT SUM(f.price) as total FROM bookings b JOIN ferries f ON b.ferry_id=f.id WHERE DATE_FORMAT(b.booking_date, '%Y-%m') = '$this_month'")->fetch_assoc()['total'] ?? 0;

// Active ferries (future dates)
$active_ferries = $conn->query("SELECT COUNT(*) as count FROM ferries WHERE departure_date >= '$today'")->fetch_assoc()['count'];

// Total users
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];

// Recent bookings
$recent_bookings = $conn->query("SELECT b.ticket_code, u.username, f.name, f.price, b.booking_date FROM bookings b JOIN users u ON b.user_id=u.id JOIN ferries f ON b.ferry_id=f.id ORDER BY b.id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html>
<head>
  <title>Admin Dashboard</title>
  <meta charset="UTF-8">
  <link rel="stylesheet" href="../css/admin_style.css">
  <style>
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 20px;
      margin: 30px 0;
    }
    .kpi-card {
      background: linear-gradient(135deg, #1e88e5 0%, #1565c0 100%);
      color: white;
      padding: 25px;
      border-radius: 10px;
      text-align: center;
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    .kpi-card.green {
      background: linear-gradient(135deg, #28a745 0%, #218838 100%);
    }
    .kpi-card.purple {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    .kpi-card.orange {
      background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
    }
    .kpi-value {
      font-size: 36px;
      font-weight: bold;
      margin: 10px 0;
    }
    .kpi-label {
      font-size: 14px;
      opacity: 0.9;
    }
    .recent-table {
      margin-top: 30px;
    }
    
    /* Notification Bell Styles */
    .notification-bell {
      position: relative;
      display: inline-block;
      cursor: pointer;
      margin-left: 15px;
    }
    .bell-icon {
      font-size: 24px;
      color: #1e88e5;
      position: relative;
    }
    .notification-badge {
      position: absolute;
      top: -8px;
      right: -8px;
      background: #dc3545;
      color: white;
      border-radius: 50%;
      width: 22px;
      height: 22px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 11px;
      font-weight: bold;
      animation: pulse 2s infinite;
    }
    @keyframes pulse {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.1); }
    }
    .notification-dropdown {
      position: absolute;
      top: 40px;
      right: 0;
      background: white;
      border: 1px solid #ddd;
      border-radius: 8px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.15);
      width: 400px;
      max-height: 500px;
      overflow-y: auto;
      display: none;
      z-index: 1000;
    }
    .notification-dropdown.show {
      display: block;
    }
    .notification-header {
      padding: 15px;
      border-bottom: 1px solid #ddd;
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #f8f9fa;
      border-radius: 8px 8px 0 0;
    }
    .notification-header h3 {
      margin: 0;
      font-size: 16px;
      color: #333;
    }
    .mark-all-read {
      font-size: 12px;
      color: #1e88e5;
      cursor: pointer;
      text-decoration: none;
    }
    .mark-all-read:hover {
      text-decoration: underline;
    }
    .notification-item {
      padding: 15px;
      border-bottom: 1px solid #eee;
      cursor: pointer;
      transition: background 0.2s;
    }
    .notification-item:hover {
      background: #f8f9fa;
    }
    .notification-item.unread {
      background: #e3f2fd;
    }
    .notification-icon {
      font-size: 20px;
      margin-right: 10px;
      display: inline-block;
    }
    .notification-content {
      display: inline-block;
      vertical-align: top;
      width: calc(100% - 40px);
    }
    .notification-title {
      font-weight: bold;
      color: #333;
      margin-bottom: 5px;
    }
    .notification-message {
      font-size: 13px;
      color: #666;
      margin-bottom: 5px;
    }
    .notification-time {
      font-size: 11px;
      color: #999;
    }
    .no-notifications {
      padding: 40px;
      text-align: center;
      color: #999;
    }
  </style>
  <script>
    function toggleNotifications() {
      document.getElementById('notificationDropdown').classList.toggle('show');
    }
    
    // Close dropdown when clicking outside
    window.onclick = function(event) {
      if (!event.target.closest('.notification-bell')) {
        var dropdown = document.getElementById('notificationDropdown');
        if (dropdown && dropdown.classList.contains('show')) {
          dropdown.classList.remove('show');
        }
      }
    }
    
    function timeAgo(dateString) {
      const date = new Date(dateString);
      const now = new Date();
      const seconds = Math.floor((now - date) / 1000);
      
      if (seconds < 60) return 'Just now';
      const minutes = Math.floor(seconds / 60);
      if (minutes < 60) return minutes + ' min ago';
      const hours = Math.floor(minutes / 60);
      if (hours < 24) return hours + ' hour' + (hours > 1 ? 's' : '') + ' ago';
      const days = Math.floor(hours / 24);
      if (days < 7) return days + ' day' + (days > 1 ? 's' : '') + ' ago';
      return date.toLocaleDateString();
    }
  </script>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Admin Dashboard</h1>
      <p>Manage ferry system</p>
    </div>
    
    <div class="nav">
      <span class="welcome-text"><?php echo $_SESSION['admin']; ?></span>
      <div class="nav-links">
        <a href="admin_ferries.php">Ferries</a>
        <a href="admin_schedules.php">Schedules</a>
        <a href="admin_reports.php">Reports</a>
        
        <!-- Notification Bell -->
        <div class="notification-bell" onclick="toggleNotifications()">
          <span class="bell-icon">🔔</span>
          <?php if ($unread_count > 0): ?>
            <span class="notification-badge"><?php echo $unread_count; ?></span>
          <?php endif; ?>
          
          <div class="notification-dropdown" id="notificationDropdown">
            <div class="notification-header">
              <h3>Notifications</h3>
              <?php if ($unread_count > 0): ?>
                <a href="?mark_all_read=1" class="mark-all-read">Mark all as read</a>
              <?php endif; ?>
            </div>
            
            <?php if ($notifications && $notifications->num_rows > 0): ?>
              <?php while($notif = $notifications->fetch_assoc()): ?>
                <div class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>" 
                     onclick="window.location='?read_notification=<?php echo $notif['id']; ?>'">
                  <span class="notification-icon" style="color:<?php echo getNotificationColor($notif['type']); ?>">
                    <?php echo getNotificationIcon($notif['type']); ?>
                  </span>
                  <div class="notification-content">
                    <div class="notification-title"><?php echo htmlspecialchars($notif['title']); ?></div>
                    <div class="notification-message"><?php echo htmlspecialchars($notif['message']); ?></div>
                    <div class="notification-time">
                      <script>document.write(timeAgo('<?php echo $notif['created_at']; ?>'));</script>
                    </div>
                  </div>
                </div>
              <?php endwhile; ?>
            <?php else: ?>
              <div class="no-notifications">
                No notifications yet
              </div>
            <?php endif; ?>
          </div>
        </div>
        
        <a href="admin_logout.php">Logout</a>
      </div>
    </div>
    
    <div class="content">
      <h2>Key Performance Indicators</h2>
      
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-label">Bookings Today</div>
          <div class="kpi-value"><?php echo $bookings_today; ?></div>
        </div>
        
        <div class="kpi-card green">
          <div class="kpi-label">Revenue Today</div>
          <div class="kpi-value">₱<?php echo number_format($revenue_today, 0); ?></div>
        </div>
        
        <div class="kpi-card purple">
          <div class="kpi-label">Bookings This Month</div>
          <div class="kpi-value"><?php echo $bookings_month; ?></div>
        </div>
        
        <div class="kpi-card green">
          <div class="kpi-label">Revenue This Month</div>
          <div class="kpi-value">₱<?php echo number_format($revenue_month, 0); ?></div>
        </div>
        
        <div class="kpi-card orange">
          <div class="kpi-label">Active Ferries</div>
          <div class="kpi-value"><?php echo $active_ferries; ?></div>
        </div>
        
        <div class="kpi-card purple">
          <div class="kpi-label">Total Users</div>
          <div class="kpi-value"><?php echo $total_users; ?></div>
        </div>
      </div>
      
      <h2>Quick Actions</h2>
      <div class="grid grid-3">
        <div class="card">
          <div class="card-header">Manage Ferries</div>
          <div class="card-body">
            <p>Add, edit, or remove ferry vessels</p>
            <a href="admin_ferries.php" class="btn btn-primary mt-20">Manage</a>
          </div>
        </div>
        
        <div class="card">
          <div class="card-header">Schedules</div>
          <div class="card-body">
            <p>Set departure times and prices</p>
            <a href="admin_schedules.php" class="btn btn-primary mt-20">Manage</a>
          </div>
        </div>
        
        <div class="card">
          <div class="card-header">Reports</div>
          <div class="card-body">
            <p>View sales and passenger manifest</p>
            <a href="admin_reports.php" class="btn btn-primary mt-20">View Reports</a>
          </div>
        </div>
      </div>
      
      <div class="recent-table">
        <h3>Recent Bookings</h3>
        <?php if($recent_bookings->num_rows > 0): ?>
          <table>
            <tr>
              <th>Ticket Code</th>
              <th>Customer</th>
              <th>Ferry</th>
              <th>Price</th>
              <th>Date</th>
            </tr>
            <?php while($b = $recent_bookings->fetch_assoc()): ?>
            <tr>
              <td><strong><?php echo $b['ticket_code']; ?></strong></td>
              <td><?php echo $b['username']; ?></td>
              <td><?php echo $b['name']; ?></td>
              <td>₱<?php echo number_format($b['price'], 2); ?></td>
              <td><?php echo date('M d, Y', strtotime($b['booking_date'])); ?></td>
            </tr>
            <?php endwhile; ?>
          </table>
        <?php else: ?>
          <div class="message info">No recent bookings.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>