<?php
session_start();
include 'config.php';

// Handle Approve / Reject via AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Single Approve
    if (isset($_POST['approve_id'])) {
        $leave_id = $_POST['approve_id'];
        $stmt = $conn->prepare("UPDATE leave_requests 
            SET status='Approved', hr_approved_by='HR', hr_approved_date=NOW(), 
                approved_by='HR', approved_date=NOW() 
            WHERE leave_id=?");
        $stmt->bind_param("i", $leave_id);
        $stmt->execute();
        $stmt->close();
        echo "success";
        exit;
    }

// Single Reject with reason
if (isset($_POST['reject_id'])) {
    $leave_id = $_POST['reject_id'];
    $reason = $_POST['reason'] ?? ''; // new field
    $stmt = $conn->prepare("UPDATE leave_requests 
        SET status='Rejected', hr_approved_by='HR', hr_approved_date=NOW(), 
            approved_by='HR', approved_date=NOW(), hr_reject_reason=?
        WHERE leave_id=?");
    $stmt->bind_param("si", $reason, $leave_id);
    $stmt->execute();
    $stmt->close();
    echo "success";
    exit;
}

// Multiple Reject with reason
if (isset($_POST['reject_selected'])) {
    $ids = $_POST['ids'];
    $reason = $_POST['reason'] ?? '';
    $in = implode(',', array_map('intval', $ids));
    $conn->query("UPDATE leave_requests 
        SET status='Rejected', hr_approved_by='HR', hr_approved_date=NOW(), 
            approved_by='HR', approved_date=NOW(), hr_reject_reason='" . $conn->real_escape_string($reason) . "' 
        WHERE leave_id IN ($in)");
    echo "success";
    exit;
}

    // Multiple Reject
    if (isset($_POST['reject_selected'])) {
        $ids = $_POST['ids'];
        $in = implode(',', array_map('intval', $ids));
        $conn->query("UPDATE leave_requests 
            SET status='Rejected', hr_approved_by='HR', hr_approved_date=NOW(), 
                approved_by='Rejected by HR', approved_date=NOW() 
            WHERE leave_id IN ($in)");
        echo "success";
        exit;
    }
}

// Fetch leave requests
$leave_requests = $conn->query("
    SELECT lr.*, e.full_name as employee_name 
    FROM leave_requests lr 
    JOIN employees e ON lr.employee_id = e.employee_id 
    ORDER BY lr.date_filed DESC
");
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>HR Dashboard - Leave Requests</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
/* GENERAL */
body {
    min-height: 100vh;
    font-family: "Segoe UI", sans-serif;
    background: linear-gradient(135deg, #e9eef5, #dce3ee);
}

/* SIDEBAR */
.sidebar {
    width: 240px;
    min-height: 100vh;
    background: linear-gradient(180deg, #1b2330, #141a22);
    padding: 25px 20px;
    position: fixed;
    box-shadow: 3px 0 12px rgba(0,0,0,0.25);
    border-right: 1px solid rgba(255,255,255,0.08);
}
.sidebar h4 { color: #ffffff; font-weight: 700; margin-bottom: 30px; }
.sidebar a {
    color: #cbd3df;
    display: block;
    padding: 10px 14px;
    margin-bottom: 10px;
    text-decoration: none;
    border-radius: 6px;
    font-size: 15px;
    transition: all 0.25s ease;
}
.sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.12); color: #ffffff; transform: translateX(5px); }

/* MAIN */
main { margin-left: 260px; padding: 35px; }
.page-title { font-size: 27px; font-weight: 700; margin-bottom: 25px; }

/* CARD */
.card-glass {
    background: rgba(255,255,255,0.65);
    backdrop-filter: blur(10px);
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 6px 15px rgba(0,0,0,0.09);
    border: 1px solid rgba(255,255,255,0.5);
    margin-bottom: 25px;
}

/* TABLE */
.table thead { background: #212529; color: white; }
table tbody tr:nth-child(even) { background: #f7f9fc; }
table tbody tr:hover { background: #edf1f6; transition: 0.2s ease; }

/* BUTTONS */
.btn-dark { background-color: #1f2a36 !important; border-color: #1f2a36 !important; }
.btn-dark:hover { background-color: #273544 !important; }
.btn-primary { background: #345d9d !important; border-color: #345d9d !important; }
.btn-primary:hover { background: #2b4e83 !important; }

/* BADGES */
.badge { padding: 8px 13px; border-radius: 8px; font-size: 12px; }
.badge.bg-success { background: #4CAF50 !important; }
.badge.bg-warning { background: #ffca28 !important; color: #212529 !important; }
.badge.bg-danger { background: #e53935 !important; }
.badge.bg-secondary { background: #9e9e9e !important; }
</style>
</head>
<body>

<!-- SIDEBAR -->
<nav class="sidebar">
  <h4>HR Panel</h4>
  <a href="hr_dashboard.php">🏠 Dashboard</a>

  <a data-bs-toggle="collapse" href="#leaveMenu">📄 Leave Management</a>
  <div class="collapse" id="leaveMenu">
    <a href="view_leave_requests.php" class="active">📋 View Leave Requests</a>
  </div>


  <a data-bs-toggle="collapse" href="#employeesMenu">👥 Employees</a>
  <div class="collapse" id="employeesMenu">
    <a href="employee_list.php">👀 Employee List</a>
    <a href="add_employee.php">➕ Add Employee</a>
     <a href="image_capture.php">📸 View Images</a> 
  </div>

  <hr class="text-secondary" />
   <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">
    🚪 Logout
</a>
</nav>

<!-- MAIN -->
<main>
  <div class="page-title">📋 Leave Requests</div>

  <div class="card-glass">
    <form id="leaveForm">
      <div class="table-responsive">
        <table class="table table-striped align-middle">
         <thead>
  <tr>
    <th><input type="checkbox" id="selectAll"></th>
    <th>#</th>
    <th>Employee ID</th>
    <th>Name</th>
    <th>Leave Type</th>
    <th>Start Date</th>
    <th>End Date</th>
    <th>Reason</th>
    <th>Attachment</th>
    <th>Status</th>
    <th>Decision(Reason)</th>
    <th>Approved Date</th>
    <th>Actions</th>
  </tr>
</thead>

          <tbody>
<?php $count=1; while($row = $leave_requests->fetch_assoc()): ?>
<tr>
  <td><input type="checkbox" class="requestCheckbox" value="<?= $row['leave_id']; ?>"></td>
  <td><?= $count++; ?></td>
  <td><?= $row['employee_id']; ?></td>
  <td><?= htmlspecialchars($row['employee_name']); ?></td>
  <td><?= htmlspecialchars($row['leave_type']); ?></td>
  <td><?= $row['start_date']; ?></td>
  <td><?= $row['end_date']; ?></td>
  <td><?= htmlspecialchars($row['reason']); ?></td>
  <td>
<?php if (!empty($row['attachment'])): ?>
    <img 
        src="uploads/leave_attachments/<?= htmlspecialchars($row['attachment']); ?>"
        width="60"
        class="img-thumbnail"
        style="cursor:pointer"
        data-bs-toggle="modal"
        data-bs-target="#imgModal<?= $row['leave_id']; ?>"
    >

    <!-- MODAL -->
<div class="modal fade" id="imgModal<?= $row['leave_id']; ?>" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content position-relative">
      <!-- CLOSE BUTTON -->
<button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>


      <div class="modal-body text-center p-3">
        <img 
            src="uploads/leave_attachments/<?= htmlspecialchars($row['attachment']); ?>" 
            class="img-fluid rounded"
        >
      </div>
    </div>
  </div>
</div>

<?php else: ?>
    <span class="text-muted">None</span>
<?php endif; ?>
</td>

  <td>
    <?php
      $status = strtolower($row['status']);
      $badge = 'bg-secondary';
      if($status == 'pending') $badge = 'bg-warning';
      elseif($status == 'approved') $badge = 'bg-success';
      elseif($status == 'rejected') $badge = 'bg-danger';
    ?>
    <span class="badge <?= $badge ?>"><?= ucfirst($row['status']); ?></span>
  </td>
<td>
<?php 
if($status == 'rejected' && !empty($row['hr_reject_reason'])) {
    echo htmlspecialchars($row['hr_reject_reason']); // show rejection reason
} elseif($status == 'approved') {
    echo '✅ Checked';
} else {
    echo '';
}
?>
</td>
<td><?= $row['approved_date'] ?? ''; ?></td>
  <td>
    <?php if($status == 'pending'): ?>
      <button type="button" class="btn btn-success btn-sm approveBtn" data-id="<?= $row['leave_id']; ?>">Approve</button>
      <button type="button" class="btn btn-danger btn-sm rejectBtn" data-id="<?= $row['leave_id']; ?>">Reject</button>
    <?php elseif($status == 'approved'): ?>
      Approved by HR
    <?php elseif($status == 'rejected'): ?>
      Rejected by HR
    <?php endif; ?>
  </td>
</tr>
<?php endwhile; ?>
          </tbody>
        </table>
      </div>

      <div class="mt-3">
        <button type="button" class="btn btn-primary" id="approveSelected">✅ Approve Selected</button>
        <button type="button" class="btn btn-danger" id="rejectSelected">❌ Reject Selected</button>
      </div>
    </form>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
  $('#selectAll').on('change', function() { $('.requestCheckbox').prop('checked', this.checked); });

  $('.approveBtn').click(function() {
    var leave_id = $(this).data('id');
    var row = $(this).closest('tr');
    $.post('', {approve_id: leave_id}, function(){
      row.find('td:nth-child(9) span').removeClass().addClass('badge bg-success').text('Approved');
      row.find('td:nth-child(10)').text('HR');
      row.find('td:nth-child(11)').text(new Date().toLocaleDateString());
      row.find('td:nth-child(12)').text('Approved by HR');
      alert('Request approved!');
    });
  });

$('.rejectBtn').click(function() {
    var leave_id = $(this).data('id');
    var row = $(this).closest('tr');

    // Ask for reason
    var reason = prompt("Please enter the reason for rejecting this leave request:");
    if(reason === null || reason.trim() === "") {
        alert("Rejection cancelled. Reason is required.");
        return;
    }

    $.post('', {reject_id: leave_id, reason: reason}, function(){
        row.find('td:nth-child(9) span').removeClass().addClass('badge bg-danger').text('Rejected');
        row.find('td:nth-child(10)').text('HR');
        row.find('td:nth-child(11)').text(new Date().toLocaleDateString());
        row.find('td:nth-child(12)').text(reason); // show reason in Approved By column
        alert('Request rejected with reason!');
    });
});

  $('#approveSelected').click(function(){
    var ids = $('.requestCheckbox:checked').map(function(){ return $(this).val(); }).get();
    $.post('', {approve_selected:true, ids:ids}, function(){
      $('.requestCheckbox:checked').each(function(){
        var row = $(this).closest('tr');
        row.find('td:nth-child(9) span').removeClass().addClass('badge bg-success').text('Approved');
        row.find('td:nth-child(10)').text('HR');
        row.find('td:nth-child(11)').text(new Date().toLocaleDateString());
        row.find('td:nth-child(12)').text('Approved by HR');
      });
      alert(ids.length + ' request(s) approved!');
    });
  });

  $('#rejectSelected').click(function(){
    var ids = $('.requestCheckbox:checked').map(function(){ return $(this).val(); }).get();
    $.post('', {reject_selected:true, ids:ids}, function(){
      $('.requestCheckbox:checked').each(function(){
        var row = $(this).closest('tr');
        row.find('td:nth-child(9) span').removeClass().addClass('badge bg-danger').text('Rejected');
        row.find('td:nth-child(10)').text('Rejected by HR');
        row.find('td:nth-child(11)').text(new Date().toLocaleDateString());
        row.find('td:nth-child(12)').text('Rejected by HR');
      });
      alert(ids.length + ' request(s) rejected!');
    });
  });
</script>
</body>
</html>