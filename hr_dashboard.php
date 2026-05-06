<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'config.php';

// Filters
$filterDate = $_GET['filter_date'] ?? date('Y-m-d'); // Default to today if no date selected
$searchTerm = trim($_GET['search_term'] ?? '');
$filterStatus = $_GET['status'] ?? ''; // New filter for status

// If filtering by absent, mark absents for the selected date first
if ($filterStatus === 'absent') {
    // Get all active employees
    $employeesQuery = "SELECT employee_id, full_name FROM employees WHERE status = 'Active'";
    $employeesResult = $conn->query($employeesQuery);

    if ($employeesResult->num_rows > 0) {
        while ($employee = $employeesResult->fetch_assoc()) {
            $employeeId = $employee['employee_id'];
            $employeeName = $employee['full_name'];

            // Check if employee has any attendance record for the selected date
            $attendanceCheck = $conn->prepare("SELECT id FROM attendance WHERE name = ? AND date = ?");
            $attendanceCheck->bind_param("ss", $employeeName, $filterDate);
            $attendanceCheck->execute();
            $attendanceResultCheck = $attendanceCheck->get_result();

            if ($attendanceResultCheck->num_rows == 0) {
                // No record, mark as absent
                $insertAbsent = $conn->prepare("INSERT INTO attendance (name, date, status) VALUES (?, ?, 'Absent')");
                $insertAbsent->bind_param("ss", $employeeName, $filterDate);
                $insertAbsent->execute();
                $insertAbsent->close();
            }

            $attendanceCheck->close();
        }
    }

    $employeesResult->close();
}

// Dashboard counts query (based on selected date or today)
// Dashboard counts query (based on selected date or today)
$dashboardDate = $filterDate;
$dashboardQuery = "SELECT 
    SUM(CASE 
        WHEN LOWER(status) LIKE '%present%' 
          OR LOWER(status) LIKE '%late%' 
        THEN 1 ELSE 0 END) AS present_count,

    SUM(CASE WHEN LOWER(status) LIKE '%absent%' THEN 1 ELSE 0 END) AS absent_count,

    SUM(CASE WHEN LOWER(status) LIKE '%on leave%' THEN 1 ELSE 0 END) AS on_leave_count,

    -- 🔥 UNDERTIME = HALFday
    SUM(CASE 
        WHEN LOWER(status) LIKE '%halfday%' 
        THEN 1 ELSE 0 END) AS undertime_count

FROM attendance 
WHERE date = ?";


$stmtDashboard = $conn->prepare($dashboardQuery);
$stmtDashboard->bind_param('s', $dashboardDate);
$stmtDashboard->execute();
$resultDashboard = $stmtDashboard->get_result();
$dashboardData = $resultDashboard->fetch_assoc();
$presentCount = $dashboardData['present_count'] ?? 0;
$absentCount = $dashboardData['absent_count'] ?? 0;
$onLeaveCount = $dashboardData['on_leave_count'] ?? 0;
$undertimeCount = $dashboardData['undertime_count'] ?? 0;
$stmtDashboard->close();

// Attendance records query (only if not filtering by 'on leave')
$attendanceResult = null;
if ($filterStatus !== 'on leave') {
    $query = "SELECT id, name, date, check_in_time, check_out_time, status, created_at FROM attendance WHERE 1=1";
    $params = [];
    $types = '';

    if (!empty($filterDate)) {
        $query .= " AND date = ?";
        $params[] = $filterDate;
        $types .= 's';
    }

    if (!empty($searchTerm)) {
        $query .= " AND name LIKE ?";
        $params[] = '%' . $searchTerm . '%';
        $types .= 's';
    }

if (!empty($filterStatus)) {
if ($filterStatus === 'present') {
    $query .= " AND (LOWER(status) LIKE ? OR LOWER(status) LIKE ?)";
    $params[] = '%present%';
    $params[] = '%late%';
    $types .= 'ss';
}

 elseif ($filterStatus === 'undertime') {
    $query .= " AND LOWER(status) LIKE ?";
    $params[] = '%halfday%';
    $types .= 's';
}
 else {
        $query .= " AND LOWER(status) LIKE ?";
        $params[] = '%' . strtolower($filterStatus) . '%';
        $types .= 's';
    }
}


$query .= " ORDER BY date DESC, 
COALESCE(check_out_time, check_in_time) DESC";

    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $attendanceResult = $stmt->get_result();
    $stmt->close();
}

// Approved leaves query (only if filtering by 'on leave')
$approvedResult = null;
if ($filterStatus === 'on leave') {
    $approvedQuery = "SELECT lr.*, e.full_name AS employee_name FROM leave_requests lr JOIN employees e ON lr.employee_id = e.employee_id WHERE lr.status = 'Approved' ORDER BY lr.date_filed DESC";
    $approvedResult = $conn->query($approvedQuery);
}

function formatTime($time) {
    if (!$time || strtolower($time) == 'null') return '—';
    $dt = DateTime::createFromFormat('H:i:s', $time);
    return $dt ? $dt->format('h:i A') : $time;
}

// Build current URL for card links
$currentUrl = $_SERVER['PHP_SELF'] . '?' . http_build_query(array_filter([
    'filter_date' => $filterDate,
    'search_term' => $searchTerm
]));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>HR Dashboard - <?php echo !empty($filterStatus) ? ucfirst($filterStatus) . ' Records' : 'Attendance Records'; ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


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

.sidebar a:hover,
.sidebar a.active {
    background: rgba(255,255,255,0.12);
    color: #ffffff;
    transform: translateX(5px);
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

/* DASHBOARD CARDS */
.dashboard-cards {
    margin-bottom: 30px;
}

.card {
    border-radius: 15px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border: none;
    cursor: pointer;
    transition: transform 0.2s ease;
}

.card:hover {
    transform: translateY(-5px);
}

.card-body {
    padding: 20px;
}

.card-title {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 10px;
}

.card-text {
    font-size: 28px;
    font-weight: 700;
}

/* FILTER CARD */
.filter-card {
    background: rgba(255,255,255,0.65);
    backdrop-filter: blur(10px);
    padding: 22px;
    border-radius: 15px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.07);
    margin-bottom: 25px;
    border: 1px solid rgba(255,255,255,0.6);
}

/* TABLE CARD */
.table-wrapper {
    background: rgba(255,255,255,0.75);
    backdrop-filter: blur(8px);
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 6px 15px rgba(0,0,0,0.09);
    border: 1px solid rgba(255,255,255,0.5);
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

/* BUTTONS */
.btn-dark {
    background-color: #1f2a36 !important;
    border-color: #1f2a36 !important;
}
.btn-dark:hover {
    background-color: #273544 !important;
}

.btn-primary {
    background: #345d9d !important;
    border-color: #345d9d !important;
}
.btn-primary:hover {
    background: #2b4e83 !important;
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
.badge.bg-warning {
    background: #ffca28 !important;
}
.badge.bg-danger {
    background: #e53935 !important;
}
.badge.bg-secondary {
    background: #9e9e9e !important;
}
.badge.bg-info {
    background: #007bff !important; /* Blue for Halfday */
}\
/* THEMES */
body.blue-theme {
    background: linear-gradient(135deg, #e9eef5, #dce3ee);
}

body.green-theme {
    background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
}

body.red-theme {
    background: linear-gradient(135deg, #fdecea, #f8c6c6);
}

body.dark-theme {
    background: linear-gradient(135deg, #1e1e2f, #2c2c3a);
    color: #fff;
}
</style>
</head>
<body>

<!-- SIDEBAR -->
<nav class="sidebar">
  <h4>HR Panel</h4>

  <a href="hr_dashboard.php" class="active">🏠 Dashboard</a>

  <a data-bs-toggle="collapse" href="#leaveMenu">📄 Leave Management</a>
  <div class="collapse" id="leaveMenu">
    <a href="view_leave_requests.php">📋 View Leave Requests</a>
  </div>

  

  <a data-bs-toggle="collapse" href="#employeesMenu">👥 Employees</a>
  <div class="collapse" id="employeesMenu">
    <a href="employee_list.php">👀 Employee List</a>
    <a href="add_employee.php">➕ Add Employee</a>
     <a href="image_capture.php">📸 Image Capture </a>
  </div>

  <hr class="text-secondary" />
    <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">
    🚪 Logout
</a>
</nav>

<!-- MAIN -->
<main>
  <div class="page-title">📌 <?php echo !empty($filterStatus) ? ucfirst($filterStatus) . ' Records' : 'Attendance Records'; ?></div>

  <!-- DASHBOARD CARDS -->
  <div class="dashboard-cards">
    <div class="row">
      <div class="col-md-3 mb-3">
        <a href="<?php echo $currentUrl . '&status=present'; ?>" class="text-decoration-none">
          <div class="card text-white bg-success">
            <div class="card-body">
              <h5 class="card-title">Present</h5>
              <p class="card-text"><?php echo $presentCount; ?></p>
            </div>
          </div>
        </a>
      </div>
      <div class="col-md-3 mb-3">
        <a href="<?php echo $currentUrl . '&status=absent'; ?>" class="text-decoration-none">
          <div class="card text-white bg-danger">
            <div class="card-body">
              <h5 class="card-title">Absent</h5>
              <p class="card-text"><?php echo $absentCount; ?></p>
            </div>
          </div>
        </a>
      </div>
      <div class="col-md-3 mb-3">
        <a href="<?php echo $currentUrl . '&status=on leave'; ?>" class="text-decoration-none">
          <div class="card text-white bg-warning">
            <div class="card-body">
              <h5 class="card-title">On Leave</h5>
              <p class="card-text"><?php echo $onLeaveCount; ?></p>
            </div>
          </div>
        </a>
      </div>
      <div class="col-md-3 mb-3">
  <a href="<?php echo $currentUrl . '&status=undertime'; ?>" class="text-decoration-none">
    <div class="card text-white bg-info">
      <div class="card-body">
        <h5 class="card-title">Halfday</h5>
        <p class="card-text"><?php echo $undertimeCount; ?></p>
      </div>
    </div>
  </a>
</div>

    </div>
  </div>

  <!-- FILTER CARD -->
  <div class="filter-card">
    <form method="GET" class="row g-3" autocomplete="off">
      <div class="col-md-3">
        <label class="form-label fw-semibold">Filter by Date</label>
        <input type="date" name="filter_date" class="form-control"
          value="<?= htmlspecialchars($filterDate) ?>">
      </div>

      <div class="col-md-4">
        <label class="form-label fw-semibold">Search Name</label>
        <input type="text" name="search_term" class="form-control" placeholder="Enter employee name..."
          value="<?= htmlspecialchars($searchTerm) ?>">
      </div>

      <div class="col-md-2 d-flex align-items-end">
        <button class="btn btn-dark w-100">🔍 Search</button>
      </div>

      <div class="col-md-2 d-flex align-items-end">
        <a href="hr_dashboard.php" class="btn btn-secondary w-100">Clear</a>
      </div>
    </form>
  </div>

  <!-- TABLE CARD -->
  <div class="table-wrapper">
    <?php if ($filterStatus === 'on leave'): ?>
      <!-- APPROVED LEAVES TABLE -->
      <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>Employee Name</th>
              <th>Leave Type</th>
              <th>From</th>
              <th>To</th>
              <th>Reason</th>
              <th>Date Filed</th>
              <th>Approved Date</th>
              <th>Approved By</th>
            </tr>
          </thead>
          <tbody>
            <?php 
            $count = 1;
            if ($approvedResult && $approvedResult->num_rows > 0): 
              while ($row = $approvedResult->fetch_assoc()): ?>
                <tr>
                  <td><?= $count++; ?></td>
                  <td><?= htmlspecialchars($row['employee_name']); ?></td>
                  <td><?= htmlspecialchars($row['leave_type']); ?></td>
                  <td><?= htmlspecialchars($row['start_date']); ?></td>
                  <td><?= htmlspecialchars($row['end_date']); ?></td>
                  <td><?= htmlspecialchars($row['reason']); ?></td>
                  <td><?= htmlspecialchars($row['date_filed']); ?></td>
                  <td><?= htmlspecialchars($row['hr_approved_date']); ?></td>
                  <td><?= htmlspecialchars($row['hr_approved_by']); ?></td>
                </tr>
              <?php endwhile; else: ?>
                <tr><td colspan="9" class="text-center py-3">No approved leave requests found.</td></tr>
              <?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <!-- ATTENDANCE TABLE -->
      <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>Employee Name</th>
              <th>Date</th>
              <th>Time In</th>
              <th>Time Out</th>
              <th>Status</th>
              <th>Recorded At</th>
            </tr>
          </thead>
          <tbody id="attendanceTable">
              
            <?php 
            if ($attendanceResult && $attendanceResult->num_rows > 0): 
              $count = 1;
              while ($row = $attendanceResult->fetch_assoc()): ?>
                <tr>
                  <td><?= $count++; ?></td>
                  <td><?= htmlspecialchars($row['name']); ?></td>
                  <td><?= htmlspecialchars($row['date']); ?></td>
                  <td><?= formatTime($row['check_in_time']); ?></td>
                  <td><?= formatTime($row['check_out_time']); ?></td>
                  <td>
                      
                    <?php
                    $status = strtolower($row['status']);
$class = "bg-secondary";
if (str_contains($status, "present") || str_contains($status, "late")) $class = "bg-success";
else if (str_contains($status, "absent")) $class = "bg-danger";
else if (str_contains($status, "on leave")) $class = "bg-warning";
else if (str_contains($status, "undertime") || str_contains($status, "halfday")) $class = "bg-info";  // Blue for undertime + halfday
                    ?>
                    
                    <span class="badge <?= $class ?>"><?= htmlspecialchars($row['status']); ?></span>
                  </td>
                <td><?= date('Y-m-d', strtotime($row['created_at'])); ?></td>
                </tr>
              <?php endwhile; else: ?>
                <tr><td colspan="7" class="text-center py-3">No records found.</td></tr>
              <?php endif; ?>
              
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
  
  <div class="mt-4 text-end">
  <button class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#themeModal">
    🎨 Change Theme
  </button>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap">
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {

    function loadAttendance() {
        const params = new URLSearchParams(window.location.search);

        fetch('fetch_attendance.php?' + params.toString())
            .then(response => response.text())
            .then(data => {
                document.getElementById('attendanceTable').innerHTML = data;
            });
    }

    setInterval(loadAttendance, 2000);
    loadAttendance();

});
</script>

<!-- THEME MODAL -->
<div class="modal fade" id="themeModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      
      <div class="modal-header">
        <h5 class="modal-title">Choose Theme</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body text-center">

        <button class="btn btn-primary m-2" onclick="setTheme('blue')">⚪ Normal</button>
        <button class="btn btn-success m-2" onclick="setTheme('green')">🟢 Green</button>
        <button class="btn btn-danger m-2" onclick="setTheme('red')">🔴 Red</button>
        <button class="btn btn-dark m-2" onclick="setTheme('dark')">⚫ Dark</button>

      </div>

    </div>
  </div>
</div>
<script>
function setTheme(theme) {
    // Remove old themes
    document.body.classList.remove('blue-theme', 'green-theme', 'red-theme', 'dark-theme');

    // Add new theme
    document.body.classList.add(theme + '-theme');

    // Save to localStorage
    localStorage.setItem('theme', theme);
}

// Load saved theme
document.addEventListener("DOMContentLoaded", function () {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        document.body.classList.add(savedTheme + '-theme');
    }
});
</script>
</body>