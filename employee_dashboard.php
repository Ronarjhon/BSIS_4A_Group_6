<?php
session_start();

// Check if user is logged in and is an employee
if (
    !isset($_SESSION['logged_in']) || 
    $_SESSION['logged_in'] !== true || 
    !isset($_SESSION['role']) || 
    $_SESSION['role'] !== 'employee'
) {
    header("Location: login.php");
    exit();
}

include 'config.php';

$employee_id = $_SESSION['employee_id'];
$full_name   = $_SESSION['full_name'];
$position    = $_SESSION['position'];

// Fetch leave requests for the logged-in employee
$sql = "SELECT leave_type, start_date, end_date, reason, status 
        FROM leave_requests 
        WHERE employee_id = ? 
        ORDER BY date_filed DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $employee_id);
$stmt->execute();
$result = $stmt->get_result();
$leave_requests = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

// Include PHP QR Code library
include('phpqrcode/qrlib.php');

// Generate QR code for the employee's full name
ob_start();
QRcode::png($full_name, null, QR_ECLEVEL_L, 5);
$qrBase64 = base64_encode(ob_get_clean());
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Employee Dashboard</title>
<link rel="stylesheet" href="style.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    min-height: 100vh;
    font-family: "Segoe UI", sans-serif;
    background: linear-gradient(135deg, #e9eef5, #dce3ee);
    min-width: 1200px;
}
.sidebar {
    width: 240px;
    min-height: 100vh;
    background: linear-gradient(180deg, #1b2330, #141a22);
    padding: 25px 20px;
    position: fixed;
}
.sidebar h4 {
    color: #fff;
    margin-bottom: 30px;
}
.sidebar a {
    color: #cbd3df;
    display: block;
    padding: 10px 14px;
    margin-bottom: 10px;
    text-decoration: none;
    border-radius: 6px;
}
.sidebar a:hover, .sidebar a.active {
    background: rgba(255,255,255,0.12);
    color: #fff;
}
main {
    margin-left: 260px;
    padding: 35px;
    position: relative;
}
.page-title {
    font-size: 27px;
    font-weight: 700;
    margin-bottom: 15px;
}
.card {
    background: rgba(255,255,255,0.75);
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 6px 15px rgba(0,0,0,0.09);
}
.qr-box {
    position: absolute;
    top: 25px;
    right: 25px;
    width: 140px;
    height: 160px;
    background: #fff;
    border: 2px dashed #00aaff;
    border-radius: 10px;
    text-align: center;
    padding: 10px;
}
.content-section {
    margin-top: 200px;
}
.download-btn {
    margin-top: 8px;
    font-size: 13px;
    padding: 4px 8px;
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
        <div class="collapse submenu" id="attendanceMenu">
            <a href="attendance_history.php">📄 Attendance History</a>
        </div>

        <a data-bs-toggle="collapse" href="#leaveMenu" role="button">📝 My Leave</a>
        <div class="collapse submenu" id="leaveMenu">
            <a href="file_leave.php" class="active">🗂️ File a Leave</a>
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
         <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">
    🚪 Logout
</a>
    </nav>

<!-- MAIN -->
<main>
<div class="qr-box">
    <small>Employee QR</small><br>
    <img id="qrcode" src="data:image/png;base64,<?= $qrBase64 ?>" width="100">
    <button class="btn btn-sm btn-primary mt-2 download-btn" onclick="downloadQR()">⬇️ Download</button>
</div>

<div class="page-title">Welcome, <?= htmlspecialchars($full_name) ?> 👋</div>
<p class="text-muted">Employee ID: <?= htmlspecialchars($employee_id) ?> | Position: <?= htmlspecialchars($position) ?></p>

<div class="content-section">
    <div class="card">
        <h5>Your Leave Requests Status</h5>
        <p class="text-muted">Below is a list of your submitted leave requests and their current status.</p>
        <table class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>Leave Type</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Reason</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($leave_requests)): ?>
                <?php foreach ($leave_requests as $request): ?>
                <tr>
                    <td><?= htmlspecialchars($request['leave_type']) ?></td>
                    <td><?= htmlspecialchars($request['start_date']) ?></td>
                    <td><?= htmlspecialchars($request['end_date']) ?></td>
                    <td><?= htmlspecialchars($request['reason']) ?></td>
                    <td><?= htmlspecialchars($request['status']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center">No leave requests found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function downloadQR() {
    const qrImg = document.getElementById("qrcode");
    if (!qrImg) return alert("QR code not available.");
    const link = document.createElement("a");
    link.href = qrImg.src;
    link.download = "employee_qr_<?= htmlspecialchars(str_replace(' ', '_', $full_name)) ?>.png";
    link.click();
}
</script>

</body>
</html>
