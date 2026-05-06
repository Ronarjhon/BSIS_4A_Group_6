<?php
session_start();
include 'config.php';

// Redirect if not logged in
// Check if user is logged in and is an employee
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['role']) || $_SESSION['role'] !== 'employee') {
    header("Location: login.php");
    exit();
}
$name = $_SESSION['full_name'];
$employee_id = $_SESSION['employee_id'];
$position = $_SESSION['position'];

// Include the phpqrcode library
include('phpqrcode/qrlib.php');

// Generate QR code for the employee's full name (or any data you want, e.g., employee_id)
// We'll create it as a base64-encoded PNG for easy embedding in HTML
ob_start(); // Start output buffering to capture the PNG
QRcode::png($full_name, null, QR_ECLEVEL_L, 5); // Generate QR code (low error correction, size 5 for 100x100 approx)
$qrImageData = ob_get_contents(); // Get the image data
ob_end_clean(); // End buffering
$qrBase64 = base64_encode($qrImageData); // Encode to base64 for data URI

// Fetch attendance records for this user
$stmt = $conn->prepare("SELECT date, check_in_time, check_out_time, status, created_at FROM attendance WHERE name = ? ORDER BY date DESC, created_at DESC");
$stmt->bind_param("s", $name);
$stmt->execute();
$result = $stmt->get_result();
$records = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function formatTime($time) {
    if (empty($time) || strtoupper($time) === 'NULL') return '-';
    $dt = DateTime::createFromFormat('H:i:s', $time);
    return $dt ? $dt->format('h:i A') : $time;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Attendance History - <?php echo htmlspecialchars($name); ?></title>
  <link rel="stylesheet" href="style.css">  <!-- Add this line -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Removed QRCode.js since we're using PHP-generated QR now -->

  <style>
    /* GENERAL */
    body {
      min-height: 100vh;
      font-family: "Segoe UI", sans-serif;
      background: linear-gradient(135deg, #e9eef5, #dce3ee);
         min-width: 1200px;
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
      z-index: 10;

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
    .submenu { padding-left: 15px; }

    /* MAIN */
    main { margin-left: 260px; padding: 35px; }
    .page-title { font-size: 27px; font-weight: 700; margin-bottom: 25px; }
      margin-left: 260px; /* same as sidebar width */
  padding: 35px;

    /* CARD */
    .card {
      background: rgba(255,255,255,0.65);
      backdrop-filter: blur(10px);
      padding: 25px;
      border-radius: 15px;
      box-shadow: 0 6px 15px rgba(0,0,0,0.09);
      border: 1px solid rgba(255,255,255,0.5);
      margin-bottom: 25px;
    }

    .card h5 {
      color: #333;
      font-weight: 600;
    }

    /* QR BOX TOP-RIGHT */
    .qr-box {
      position: absolute;
      top: 25px;
      right: 25px;
      width: 140px;
      height: 160px;
      background: #fff;
      border: 2px dashed #00aaff;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-direction: column;
      box-shadow: 0 4px 10px rgba(0,0,0,0.08);
      padding: 10px;
    }

    .qr-box small {
      color: #666;
      font-size: 12px;
    }

    .download-btn {
      margin-top: 8px;
      font-size: 13px;
      padding: 4px 8px;
    }

    /* Move down cards to show QR clearly */
    .content-section {
      margin-top: 200px; /* 👈 Adjust spacing below QR */
    }

  </style>
</head>

<body>
  <!-- SIDEBAR -->
  <nav class="sidebar" id="sidebar">
    <h4>Employee Portal</h4>

    <a href="employee_dashboard.php">🏠 Dashboard</a>
    <hr class="text-secondary mx-3">

    <a data-bs-toggle="collapse" href="#attendanceMenu" role="button">🕒 My Attendance</a>
    <div class="collapse submenu show" id="attendanceMenu">
      <a href="attendance_history.php" class="active">📄 Attendance History</a>
    </div>

    <a data-bs-toggle="collapse" href="#leaveMenu" role="button">📝 My Leave</a>
    <div class="collapse submenu" id="leaveMenu">
      <a href="file_leave.php">🗂️ File a Leave</a>
      <a href="leave_status.php">📊 Leave Status</a>
    </div>

    <a data-bs-toggle="collapse" href="#payrollMenu" role="button">💰 Payroll</a>
    <div class="collapse submenu" id="payrollMenu">
      <a href="view_payslips.php">📑 View Payslips</a>
    </div>

    <a data-bs-toggle="collapse" href="#passwordMenu" role="button">🔒 Password</a>
    <div class="collapse submenu" id="passwordMenu">
      <a href="change_password.php">🔑 Change Password</a>
    </div>

    <hr class="text-secondary mx-3">
    <a href="logout.php">🚪 Logout</a>
  </nav>

<!-- MAIN -->
<main class="main-content">
    <div class="page-title">Attendance History for <?php echo htmlspecialchars($name); ?> 👋</div>
    <p class="text-muted mb-4">
        Employee ID: <?php echo htmlspecialchars($employee_id); ?> |
        Position: <?php echo htmlspecialchars($position); ?>
    </p>

    <!-- Content Section -->
    <div class="content-section">
        <div class="card">
            <h5 class="mb-3">Your Attendance Records</h5>
            <p class="text-muted mb-4">View your attendance logs recorded in real-time.</p>

            <?php if (empty($records)): ?>
                <p class="text-center text-secondary">No attendance records found yet.</p>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="table table-striped table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>Date</th>
                                <th>Time In</th>
                                <th>Time Out</th>
                                <th>Status</th>
                                <th>Recorded At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $record): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($record['date']); ?></td>
                                    <td><?php echo formatTime($record['check_in_time']); ?></td>
                                    <td><?php echo formatTime($record['check_out_time']); ?></td>
                                    <td><?php echo htmlspecialchars($record['status']); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($record['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Function to download the QR code (now using the PHP-generated image)
    function downloadQR() {
      var qrImg = document.getElementById("qrcode");
      if (qrImg && qrImg.src) {
        var link = document.createElement('a');
        link.href = qrImg.src;
        link.download = 'employee_qr_<?php echo htmlspecialchars(str_replace(' ', '_', $full_name)); ?>.png';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
      } else {
        alert('QR code not available.');
      }
    }
  </script>
</body>
</html>
