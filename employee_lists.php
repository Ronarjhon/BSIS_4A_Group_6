<?php
// ==================== BACKEND LOGIC ====================

// Show all errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include 'config.php';

// Handle status toggle
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['toggle_status'])) {
    $employee_id = $_POST['employee_id'];
    $current_status = $_POST['current_status'];
    $new_status = ($current_status === 'Active') ? 'Inactive' : 'Active';

    $stmt = $conn->prepare("UPDATE employees SET status = ? WHERE employee_id = ?");
    $stmt->bind_param("ss", $new_status, $employee_id);
    if ($stmt->execute()) {
        $successMessage = "Status updated successfully!";
    } else {
        $errorMessage = "Error updating status: " . $stmt->error;
    }
    $stmt->close();
}

// ==================== FILTER / SEARCH ====================
$statusFilter = $_GET['status_filter'] ?? 'All';
$searchTerm   = trim($_GET['search_term'] ?? '');

// Build query dynamically
$sql = "SELECT employee_id, full_name, position, email, phone, status FROM employees WHERE 1";

if ($statusFilter === 'Active' || $statusFilter === 'Inactive') {
    $sql .= " AND status = '" . $conn->real_escape_string($statusFilter) . "'";
}

if (!empty($searchTerm)) {
    $searchTermEscaped = $conn->real_escape_string($searchTerm);
    $sql .= " AND (employee_id LIKE '%$searchTermEscaped%' OR full_name LIKE '%$searchTermEscaped%')";
}

$sql .= " ORDER BY employee_id";

$result = $conn->query($sql);

// Variables for messages
$successMessage = isset($successMessage) ? $successMessage : "";
$errorMessage   = isset($errorMessage) ? $errorMessage : "";
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Employee List | Admin Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    /* GENERAL */
    body { min-height: 100vh; font-family: "Segoe UI", sans-serif; background: linear-gradient(135deg,#e9eef5,#dce3ee); }

    /* SIDEBAR */
    .sidebar { width:240px; min-height:100vh; background:linear-gradient(180deg,#1b2330,#141a22); padding:25px 20px; position:fixed; box-shadow:3px 0 12px rgba(0,0,0,0.25); border-right:1px solid rgba(255,255,255,0.08); }
    .sidebar h4 { color:#fff; font-weight:700; margin-bottom:30px; }
    .sidebar a { color:#cbd3df; display:block; padding:10px 14px; margin-bottom:10px; text-decoration:none; border-radius:6px; font-size:15px; transition: all 0.25s ease; }
    .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.12); color:#fff; transform: translateX(5px); }
    .submenu { padding-left: 15px; }

    /* MAIN */
    main { margin-left: 260px; padding: 35px; }
    .page-title { font-size: 27px; font-weight: 700; margin-bottom: 25px; }

    /* CARD */
    .card { background: rgba(255,255,255,0.65); backdrop-filter: blur(10px); padding: 25px; border-radius: 15px; box-shadow: 0 6px 15px rgba(0,0,0,0.09); border:1px solid rgba(255,255,255,0.5); margin-bottom:25px; }

    /* TABLE */
    .table thead { background: #212529; color: white; }
    table tbody tr:nth-child(even) { background: #f7f9fc; }
    table tbody tr:hover { background: #edf1f6; transition:0.2s ease; }

    /* BUTTONS */
    .btn-dark { background-color:#1f2a36 !important; border-color:#1f2a36 !important; }
    .btn-dark:hover { background-color:#273544 !important; }
    .btn-primary { background:#345d9d !important; border-color:#345d9d !important; }
    .btn-primary:hover { background:#2b4e83 !important; }
  </style>
</head>
<body>

<!-- SIDEBAR -->
<nav class="sidebar">
    <h4>Admin Panel</h4>
    <a href="admin_dashboard.php" class="<?= ($current_page=='admin_dashboard.php')?'active':'' ?>">🏠 Dashboard</a>

    <a data-bs-toggle="collapse" href="#reportsMenu">📑 Reports</a>
    <div class="collapse submenu" id="reportsMenu">
        <a href="payroll_view.php" class="<?= $current_page=='payroll_view.php'?'active':'' ?>">💵 Payroll Report</a>
        <a href="view_advance_requests_admin.php" class="<?= $current_page=='view_advance_requests.php'?'active':'' ?>">💸 Advance Requests</a>
         <a href="employee_lists.php" class="<?= $current_page=='payroll_view.php'?'active':'' ?>">💵 Employee List</a>
         <a href="create_user.php" class="<?= $current_page=='payroll_view.php'?'active':'' ?>">💵 Create Accounts</a>
    </div>
    <hr class="text-secondary" />
   <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">
    🚪 Logout
</a>
</nav>

<!-- MAIN -->
<main>
  <div class="page-title">👀 Employee List</div>

  <!-- Success/Error Messages -->
  <?php if ($successMessage): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($successMessage) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  <?php if ($errorMessage): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($errorMessage) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Filter/Search Form -->
  <div class="card">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label mb-1">Filter by Status:</label>
        <select name="status_filter" class="form-select">
          <option value="All" <?= ($statusFilter==='All')?'selected':'' ?>>All</option>
          <option value="Active" <?= ($statusFilter==='Active')?'selected':'' ?>>Active</option>
          <option value="Inactive" <?= ($statusFilter==='Inactive')?'selected':'' ?>>Inactive</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label mb-1">Search Employee:</label>
        <input type="text" name="search_term" class="form-control" placeholder="Enter ID or Name..." value="<?= htmlspecialchars($searchTerm) ?>">
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-dark w-100">🔍 Search</button>
      </div>
    </form>
  </div>

  <!-- Employee Table -->
  <div class="card">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>#</th>
            <th>Employee ID</th>
            <th>Name</th>
            <th>Position</th>
            <th>Email</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php
          if ($result->num_rows > 0) {
            $count = 1;
            while ($row = $result->fetch_assoc()) {
              $status = $row['status'] ?? 'Active';
              $statusClass = ($status === 'Active') ? 'btn-success' : 'btn-danger';
              echo "<tr>
                      <td>{$count}</td>
                      <td>{$row['employee_id']}</td>
                      <td>{$row['full_name']}</td>
                      <td>{$row['position']}</td>
                      <td>{$row['email']}</td>
                      <td>
                        <form method='POST' style='display:inline;' onsubmit='return confirmToggle(\"{$status}\")'>
                          <input type='hidden' name='employee_id' value='{$row['employee_id']}'>
                          <input type='hidden' name='current_status' value='{$status}'>
                          <button type='submit' name='toggle_status' class='btn {$statusClass} btn-sm'>{$status}</button>
                        </form>
                      </td>
                      <td>
                        <a href='edit_employees.php?id={$row['employee_id']}' class='btn btn-warning btn-sm'>✏️ Edit</a>
                      </td>
                    </tr>";
              $count++;
            }
          } else {
            echo "<tr><td colspan='7' class='text-center'>No employees found.</td></tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Confirmation for status toggle
  function confirmToggle(currentStatus) {
    if (currentStatus === 'Active') {
      return confirm('Are you sure you want to inactivate this employee?');
    }
    return true; // No confirmation for activating
  }

  // View button placeholder
  document.querySelectorAll('.btn-info').forEach(btn => {
    btn.addEventListener('click', function() {
      alert('Action: ' + this.textContent + ' (In a real app, this would open a modal or redirect.)');
    });
  });
</script>
</body>
</html>

<?php
$conn->close();
?>
