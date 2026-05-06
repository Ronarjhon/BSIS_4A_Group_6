<?php
session_start();
include 'config.php';

// Fetch leave requests approved by HR
$leave_requests = $conn->query("
    SELECT lr.*, e.full_name AS employee_name 
    FROM leave_requests lr 
    JOIN employees e ON lr.employee_id = e.employee_id 
    WHERE lr.hr_approval_status = 'approved' 
    ORDER BY lr.date_filed DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Approved Leave Requests | HR Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
  />
  <style>
    /* GENERAL */
    body {
      background: linear-gradient(135deg, #e9eef5, #dce3ee);
      font-family: "Segoe UI", sans-serif;
      min-height: 100vh;
      color: #2c2c2c;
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

    .sidebar h4 {
      color: #ffffff;
      font-weight: 700;
      margin-bottom: 30px;
    }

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

    .sidebar a:hover, .sidebar a.active {
      background: rgba(255,255,255,0.12);
      color: #ffffff;
      transform: translateX(5px);
    }

    .submenu {
      padding-left: 10px;
    }

    /* MAIN CONTENT */
    main {
      margin-left: 260px;
      padding: 35px;
    }

    .page-title {
      font-size: 27px;
      font-weight: 700;
      margin-bottom: 25px;
    }

    /* CARD */
    .card {
      background: rgba(255,255,255,0.65);
      backdrop-filter: blur(10px);
      padding: 22px;
      border-radius: 15px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.07);
      border: 1px solid rgba(255,255,255,0.6);
    }

    /* TABLE */
    table thead {
      background: #212529;
      color: white;
    }

    table tbody tr:nth-child(even) {
      background: #f7f9fc;
    }

    table tbody tr:hover {
      background: #edf1f6;
      transition: 0.2s ease;
    }

    /* BADGES */
    .badge {
      padding: 8px 13px;
      border-radius: 8px;
      font-size: 12px;
    }

    .badge.bg-success {
      background: #4CAF50 !important;
    }
    .badge.bg-danger {
      background: #e53935 !important;
    }
    .badge.bg-secondary {
      background: #9e9e9e !important;
    }
  </style>
</head>
<body>

  <!-- SIDEBAR -->
  <nav class="sidebar">
    <h4>HR Panel</h4>
    <a href="hr_dashboard.php">🏠 Dashboard</a>

    <a data-bs-toggle="collapse" href="#leaveMenu">📄 Leave Management</a>
    <div class="collapse" id="leaveMenu">
      <a href="view_leave_requests.php">📋 View Leave Requests</a>
      <a href="verify_leave.php" class="active">✅ Verify / Forward</a>
    </div>

    <a data-bs-toggle="collapse" href="#payrollMenu">💰 Payroll</a>
    <div class="collapse" id="payrollMenu">
      <a href="compute_rates.php">🧮 Compute Daily Rates</a>
      <a href="review_deductions.php">⚖️ Review Deductions</a>
      <a href="submit_payroll.php">📤 Submit Payroll to Admin</a>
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
    <div class="page-title">✅ Approved Leave Requests</div>

    <div class="card">
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>Employee ID</th>
              <th>Name</th>
              <th>Leave Type</th>
              <th>Start Date</th>
              <th>End Date</th>
              <th>Reason</th>
              <th>Status</th>
              <th>HR Approved Date</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $count = 1;
            if ($leave_requests->num_rows > 0):
              while ($row = $leave_requests->fetch_assoc()):
            ?>
              <tr>
                <td><?= $count++; ?></td>
                <td><?= htmlspecialchars($row['employee_id']); ?></td>
                <td><?= htmlspecialchars($row['employee_name']); ?></td>
                <td><?= htmlspecialchars($row['leave_type']); ?></td>
                <td><?= htmlspecialchars($row['start_date']); ?></td>
                <td><?= htmlspecialchars($row['end_date']); ?></td>
                <td><?= htmlspecialchars($row['reason']); ?></td>
                <td>
                  <?php
                    $status = strtolower($row['status']);
                    if ($status === 'rejected') {
                      $badge = 'bg-danger';
                    } elseif ($status === 'approved' || $status === 'forwarded to admin') {
                      $badge = 'bg-success';
                    } else {
                      $badge = 'bg-secondary';
                    }
                  ?>
                  <span class="badge <?= $badge; ?> fw-bold">
                    <?= htmlspecialchars($row['status']); ?>
                  </span>
                </td>
                <td><?= htmlspecialchars($row['hr_approved_date']); ?></td>
              </tr>
            <?php
              endwhile;
            else:
            ?>
              <tr>
                <td colspan="9" class="text-center">No approved leave requests found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
$leave_requests->close();
$conn->close();
?>
