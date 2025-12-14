<?php 
session_start(); 
include '../database.php'; 
if (!isset($_SESSION['admin_id'])) { 
  header("Location: admin_login.php"); 
  exit; 
}

$msg = '';

// handle edit
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['edit'])) {
  $id=(int)$_POST['schedule_id'];
  $date=$conn->real_escape_string($_POST['edit_date']);
  $dept_time=$conn->real_escape_string($_POST['edit_dept_time']);
  $arr_time=$conn->real_escape_string($_POST['edit_arr_time']);
  $price=(float)$_POST['edit_price'];
  
  $conn->query("UPDATE ferries SET departure_date='$date', departure_time='$dept_time', arrival_time='$arr_time', price=$price WHERE id=$id");
  $msg = 'Schedule updated!';
}

// handle delete
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $conn->query("DELETE FROM ferries WHERE id=$id");
  $msg = 'Schedule deleted!';
}

$all_schedules=$conn->query("SELECT * FROM ferries ORDER BY departure_date DESC LIMIT 50");
?>
<!DOCTYPE html>
<html>
<head>
  <title>Manage Schedules</title>
  <link rel="stylesheet" href="../css/admin_style.css">
  <style>
    .edit-form {
      background: #f0f0f0;
      padding: 15px;
      margin: 10px 0;
      border-radius: 5px;
      display: none;
    }
    .edit-form.show {
      display: block;
    }
    .action-btns {
      display: flex;
      gap: 5px;
    }
  </style>
  <script>
    function toggleEdit(id) {
      var form = document.getElementById('edit-' + id);
      if(form.classList.contains('show')) {
        form.classList.remove('show');
      } else {
        var allForms = document.querySelectorAll('.edit-form');
        allForms.forEach(f => f.classList.remove('show'));
        form.classList.add('show');
      }
    }
  </script>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Manage Schedules</h1>
      <p>View and manage ferry schedules</p>
    </div>
    
    <div class="nav">
      <span class="welcome-text"><?php echo $_SESSION['admin']; ?></span>
      <div class="nav-links">
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_ferries.php">Ferries</a>
        <a href="admin_reports.php">Reports</a>
        <a href="admin_logout.php">Logout</a>
      </div>
    </div>
    
    <div class="content">
      <?php if($msg): ?>
        <div class="message success"><?php echo $msg; ?></div>
      <?php endif; ?>
      
      <div class="message info">
        <strong>Note:</strong> To add new schedules, go to <a href="admin_ferries.php">Manage Ferries</a> and add departure/arrival times when creating a ferry.
      </div>
      
      <h2>Ferry Schedules</h2>
      
      <?php if($all_schedules->num_rows > 0): ?>
        <table>
          <tr>
            <th>Ferry</th>
            <th>Route</th>
            <th>Date</th>
            <th>Departure Time</th>
            <th>Arrival Time</th>
            <th>Price</th>
            <th>Actions</th>
          </tr>
          <?php while($s=$all_schedules->fetch_assoc()): ?>
          <tr>
            <td><strong><?php echo $s['name']; ?></strong></td>
            <td><span class="route-badge"><?php echo $s['origin']; ?> → <?php echo $s['destination']; ?></span></td>
            <td><?php echo date('M d, Y', strtotime($s['departure_date'])); ?></td>
            <td>
              <?php if($s['departure_time']): ?>
                <strong style="color:#1e88e5;"><?php echo date('h:i A', strtotime($s['departure_time'])); ?></strong>
              <?php else: ?>
                <span style="color:#999;">N/A</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if($s['arrival_time']): ?>
                <strong style="color:#28a745;"><?php echo date('h:i A', strtotime($s['arrival_time'])); ?></strong>
              <?php else: ?>
                <span style="color:#999;">N/A</span>
              <?php endif; ?>
            </td>
            <td><strong>₱<?php echo number_format($s['price'], 2); ?></strong></td>
            <td>
              <div class="action-btns">
                <button onclick="toggleEdit(<?php echo $s['id']; ?>)" class="btn btn-primary btn-small">Edit</button>
                <a href="?delete=<?php echo $s['id']; ?>" onclick="return confirm('Delete this schedule?')" class="btn btn-danger btn-small">Delete</a>
              </div>
            </td>
          </tr>
          <tr>
            <td colspan="7" style="padding:0;">
              <div id="edit-<?php echo $s['id']; ?>" class="edit-form">
                <h4>Edit Schedule - <?php echo $s['name']; ?> (<?php echo $s['origin']; ?> → <?php echo $s['destination']; ?>)</h4>
                <form method="POST">
                  <input type="hidden" name="schedule_id" value="<?php echo $s['id']; ?>">
                  <div class="grid grid-3">
                    <div class="form-group">
                      <label>Date</label>
                      <input type="date" name="edit_date" value="<?php echo $s['departure_date']; ?>" required>
                    </div>
                    <div class="form-group">
                      <label>Departure Time</label>
                      <input type="time" name="edit_dept_time" value="<?php echo $s['departure_time']; ?>" required>
                    </div>
                    <div class="form-group">
                      <label>Arrival Time</label>
                      <input type="time" name="edit_arr_time" value="<?php echo $s['arrival_time']; ?>" required>
                    </div>
                  </div>
                  <div class="form-group">
                    <label>Price (₱)</label>
                    <input type="number" name="edit_price" step="0.01" value="<?php echo $s['price']; ?>" required style="max-width:200px;">
                  </div>
                  <button type="submit" name="edit" class="btn btn-success">Update Schedule</button>
                  <button type="button" onclick="toggleEdit(<?php echo $s['id']; ?>)" class="btn">Cancel</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        </table>
      <?php else: ?>
        <div class="message info">No schedules yet. Add ferries with departure times in <a href="admin_ferries.php">Manage Ferries</a>.</div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>