<?php 
session_start(); 
include '../database.php'; 
if (!isset($_SESSION['admin_id'])) { 
  header("Location: admin_login.php"); 
  exit; 
}

$msg = '';
$msg_type = 'success';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add'])) {
  $name=$conn->real_escape_string($_POST['name']);
  $origin=$conn->real_escape_string($_POST['origin']);
  $destination=$conn->real_escape_string($_POST['destination']);
  $date=$conn->real_escape_string($_POST['departure_date']);
  $dept_time=$conn->real_escape_string($_POST['departure_time']);
  $arr_time=$conn->real_escape_string($_POST['arrival_time']);
  $price=(float)$_POST['price'];
  $capacity=(int)$_POST['capacity'];
  
  $today = date('Y-m-d');
  
  // validate origin != destination
  if($origin == $destination) {
    $msg = 'Origin and destination cannot be the same!';
    $msg_type = 'error';
  }
  // validate date is not in the past
  elseif($date < $today) {
    $msg = 'Departure date cannot be in the past!';
    $msg_type = 'error';
  }
  // validate capacity
  elseif($capacity > 300) {
    $msg = 'Capacity cannot exceed 300!';
    $msg_type = 'error';
  } 
  elseif($capacity < 1) {
    $msg = 'Capacity must be at least 1!';
    $msg_type = 'error';
  }
  else {
    $conn->query("INSERT INTO ferries (name, origin, destination, departure_date, departure_time, arrival_time, price, capacity) VALUES ('$name','$origin','$destination','$date','$dept_time','$arr_time',$price,$capacity)");
    $msg = 'Ferry added successfully!';
    $msg_type = 'success';
  }
}

// handle edit
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['edit'])) {
  $id=(int)$_POST['ferry_id'];
  $date=$conn->real_escape_string($_POST['edit_date']);
  $dept_time=$conn->real_escape_string($_POST['edit_dept_time']);
  $arr_time=$conn->real_escape_string($_POST['edit_arr_time']);
  $price=(float)$_POST['edit_price'];
  $capacity=(int)$_POST['edit_capacity'];
  
  $today = date('Y-m-d');
  
  // validate date is not in the past
  if($date < $today) {
    $msg = 'Departure date cannot be in the past!';
    $msg_type = 'error';
  }
  elseif($capacity > 300) {
    $msg = 'Capacity cannot exceed 300!';
    $msg_type = 'error';
  }
  elseif($capacity < 1) {
    $msg = 'Capacity must be at least 1!';
    $msg_type = 'error';
  }
  else {
    $conn->query("UPDATE ferries SET departure_date='$date', departure_time='$dept_time', arrival_time='$arr_time', price=$price, capacity=$capacity WHERE id=$id");
    $msg = 'Ferry updated successfully!';
    $msg_type = 'success';
  }
}

// handle delete
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $conn->query("DELETE FROM ferries WHERE id=$id");
  $msg = 'Ferry deleted!';
  $msg_type = 'success';
}

$res = $conn->query("SELECT * FROM ferries ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
  <title>Manage Ferries</title>
  <meta charset="UTF-8">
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
        // hide all other edit forms
        var allForms = document.querySelectorAll('.edit-form');
        allForms.forEach(f => f.classList.remove('show'));
        form.classList.add('show');
      }
    }
    
    function validateForm() {
      var origin = document.querySelector('select[name="origin"]').value;
      var destination = document.querySelector('select[name="destination"]').value;
      
      if(origin === destination) {
        alert('Origin and destination cannot be the same!');
        return false;
      }
      return true;
    }
    
    // Set min date to today
    window.onload = function() {
      var today = new Date().toISOString().split('T')[0];
      document.querySelectorAll('input[type="date"]').forEach(function(input) {
        input.setAttribute('min', today);
      });
    }
  </script>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Manage Ferries</h1>
      <p>Add and manage ferry vessels</p>
    </div>
    
    <div class="nav">
      <span class="welcome-text"><?php echo $_SESSION['admin']; ?></span>
      <div class="nav-links">
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_schedules.php">Schedules</a>
        <a href="admin_reports.php">Reports</a>
        <a href="admin_logout.php">Logout</a>
      </div>
    </div>
    
    <div class="content">
      <h2>Add New Ferry</h2>
      
      <?php if($msg): ?>
        <div class="message <?php echo $msg_type; ?>"><?php echo $msg; ?></div>
      <?php endif; ?>
      
      <form method="POST" class="card" onsubmit="return validateForm()">
        <div class="grid grid-2">
          <div class="form-group">
            <label>Ferry Name</label>
            <input type="text" name="name" required placeholder="MV Pearl of the Sea">
          </div>
          
          <div class="form-group">
            <label>Departure Date</label>
            <input type="date" name="departure_date" required>
          </div>
        </div>
        
        <div class="grid grid-2">
          <div class="form-group">
            <label>Origin</label>
            <select name="origin" required>
              <option value="">Select Origin</option>
              <option value="Manila">Manila</option>
              <option value="Cebu">Cebu</option>
              <option value="Davao">Davao</option>
              <option value="Iloilo">Iloilo</option>
              <option value="Zamboanga">Zamboanga</option>
              <option value="Bacolod">Bacolod</option>
            </select>
          </div>
          
          <div class="form-group">
            <label>Destination</label>
            <select name="destination" required>
              <option value="">Select Destination</option>
              <option value="Manila">Manila</option>
              <option value="Cebu">Cebu</option>
              <option value="Davao">Davao</option>
              <option value="Iloilo">Iloilo</option>
              <option value="Zamboanga">Zamboanga</option>
              <option value="Bacolod">Bacolod</option>
            </select>
          </div>
        </div>
        
        <div class="grid grid-2">
          <div class="form-group">
            <label>Departure Time</label>
            <input type="time" name="departure_time" required>
          </div>
          
          <div class="form-group">
            <label>Arrival Time</label>
            <input type="time" name="arrival_time" required>
          </div>
        </div>
        
        <div class="grid grid-2">
          <div class="form-group">
            <label>Price (₱)</label>
            <input type="number" name="price" step="0.01" required value="1500" placeholder="1500.00" min="1">
          </div>
          
          <div class="form-group">
            <label>Capacity (Max: 300)</label>
            <input type="number" name="capacity" required value="200" min="1" max="300">
          </div>
        </div>
        
        <button type="submit" name="add">Add Ferry</button>
      </form>
      
      <h3>Existing Ferries</h3>
      
      <?php if($res->num_rows > 0): ?>
        <table>
          <tr>
            <th>ID</th>
            <th>Ferry Name</th>
            <th>Route</th>
            <th>Departure</th>
            <th>Times</th>
            <th>Price</th>
            <th>Capacity</th>
            <th>Actions</th>
          </tr>
          <?php while($f=$res->fetch_assoc()): ?>
          <tr>
            <td><?php echo $f['id']; ?></td>
            <td><strong><?php echo $f['name']; ?></strong></td>
            <td><span class="route-badge"><?php echo $f['origin']; ?> to <?php echo $f['destination']; ?></span></td>
            <td><?php echo date('M d, Y', strtotime($f['departure_date'])); ?></td>
            <td>
              <?php if($f['departure_time']): ?>
                <?php echo date('h:i A', strtotime($f['departure_time'])); ?> - <?php echo date('h:i A', strtotime($f['arrival_time'])); ?>
              <?php else: ?>
                N/A
              <?php endif; ?>
            </td>
            <td><strong>₱<?php echo number_format($f['price'], 2); ?></strong></td>
            <td><?php echo $f['capacity'] ?? 'N/A'; ?> seats</td>
            <td>
              <div class="action-btns">
                <button onclick="toggleEdit(<?php echo $f['id']; ?>)" class="btn btn-primary btn-small">Edit</button>
                <a href="?delete=<?php echo $f['id']; ?>" onclick="return confirm('Delete this ferry?')" class="btn btn-danger btn-small">Delete</a>
              </div>
            </td>
          </tr>
          <tr>
            <td colspan="8" style="padding:0;">
              <div id="edit-<?php echo $f['id']; ?>" class="edit-form">
                <h4>Edit Ferry #<?php echo $f['id']; ?></h4>
                <form method="POST">
                  <input type="hidden" name="ferry_id" value="<?php echo $f['id']; ?>">
                  <div class="grid grid-2">
                    <div class="form-group">
                      <label>Departure Date</label>
                      <input type="date" name="edit_date" value="<?php echo $f['departure_date']; ?>" required>
                    </div>
                    <div class="form-group">
                      <label>Price (₱)</label>
                      <input type="number" name="edit_price" step="0.01" value="<?php echo $f['price']; ?>" required min="1">
                    </div>
                  </div>
                  <div class="grid grid-2">
                    <div class="form-group">
                      <label>Departure Time</label>
                      <input type="time" name="edit_dept_time" value="<?php echo $f['departure_time']; ?>" required>
                    </div>
                    <div class="form-group">
                      <label>Arrival Time</label>
                      <input type="time" name="edit_arr_time" value="<?php echo $f['arrival_time']; ?>" required>
                    </div>
                  </div>
                  <div class="form-group">
                    <label>Capacity (Max: 300)</label>
                    <input type="number" name="edit_capacity" value="<?php echo $f['capacity']; ?>" min="1" max="300" required>
                  </div>
                  <button type="submit" name="edit" class="btn btn-success">Update Ferry</button>
                  <button type="button" onclick="toggleEdit(<?php echo $f['id']; ?>)" class="btn">Cancel</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        </table>
      <?php else: ?>
        <div class="message info">No ferries added yet.</div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>