<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

if (!isset($_SESSION['employee_id'])) {
    header("Location: login.php");
    exit();
}

include 'config.php';

$employee_id = $_SESSION['employee_id'] ?? null;
$full_name   = $_SESSION['full_name'] ?? '';
$position    = $_SESSION['position'] ?? '';

// Handle password change
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!$newPassword || !$confirmPassword) {
        $error = "Please fill in all fields.";
    } elseif ($newPassword !== $confirmPassword) {
        $error = "Passwords do not match.";
    } elseif (strlen($newPassword) < 8) {
        $error = "Password must be at least 8 characters.";
    } else {
        $newHashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmtUpdate = $conn->prepare("UPDATE employees SET password = ?, must_change_password = 0 WHERE employee_id = ?");
        $stmtUpdate->bind_param("ss", $newHashedPassword, $employee_id);
        if ($stmtUpdate->execute()) {
            $success = "Password changed successfully!";
        } else {
            $error = "Error updating password: " . $stmtUpdate->error;
        }
        $stmtUpdate->close();
    }
}

// Generate QR code for employee
include('phpqrcode/qrlib.php');
ob_start();
QRcode::png($full_name, null, QR_ECLEVEL_L, 5);
$qrImageData = ob_get_contents();
ob_end_clean();
$qrBase64 = base64_encode($qrImageData);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Change Password</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* ===== Sidebar & Page Styles ===== */
body {
    min-height: 100vh;
    font-family: "Segoe UI", sans-serif;
    background: linear-gradient(135deg, #e9eef5, #dce3ee);
}

/* Sidebar */
.sidebar {
    width: 240px;
    min-height: 100vh;
    background: linear-gradient(180deg, #1b2330, #141a22);
    padding: 25px 20px;
    position: fixed;
    box-shadow: 3px 0 12px rgba(0,0,0,0.25);
    border-right: 1px solid rgba(255,255,255,0.08);
}
.sidebar h4 { color: #fff; margin-bottom: 30px; font-weight: 700; }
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
.sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.12); color: #fff; transform: translateX(5px); }
.submenu { padding-left: 15px; }

/* Main */
main { margin-left: 260px; padding: 35px; }
.page-title { font-size: 27px; font-weight: 700; margin-bottom: 25px; }

/* Card */
.card {
    background: rgba(255,255,255,0.65);
    backdrop-filter: blur(10px);
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 6px 15px rgba(0,0,0,0.09);
    border: 1px solid rgba(255,255,255,0.5);
    margin-bottom: 25px;
}
.card h5 { color: #333; font-weight: 600; }

/* QR Box */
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
.qr-box small { color: #666; font-size: 12px; }
.download-btn { margin-top: 8px; font-size: 13px; padding: 4px 8px; }
.content-section { margin-top: 50px; }

@media (max-width: 992px) {
    .qr-box { position: static; margin-top: 20px; align-self: flex-end; }
    main { margin-left: 0; padding-top: 60px; }
    .content-section { margin-top: 20px; }
}
</style>
</head>
<body>

<!-- Sidebar -->
<nav class="sidebar">
    <h4>Employee Portal</h4>
    <a href="employee_dashboard.php">🏠 Dashboard</a>
    <hr class="text-secondary mx-3">

    <a data-bs-toggle="collapse" href="#attendanceMenu" role="button">🕒 My Attendance</a>
    <div class="collapse submenu" id="attendanceMenu">
        <a href="attendance_history.php">📄 Attendance History</a>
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
        <a href="change_password.php" class="active">🔑 Change Password</a>
    </div>

    <hr class="text-secondary mx-3">
    <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">🚪 Logout</a>
</nav>



<!-- Main -->
<main class="main-content">
    <div class="page-title">Change Password 👋</div>
    <p class="text-muted">Employee ID: <?= htmlspecialchars($employee_id); ?> | Position: <?= htmlspecialchars($position); ?></p>

    <div class="content-section">
        <div class="card">
            <h5>Update Your Password</h5>
            <p class="text-muted">Enter your new password below. Password must be at least 8 characters.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="mb-3">
    <label for="new_password" class="form-label">New Password</label>
    <div class="input-group">
        <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8" />
        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="new_password">
            👁
        </button>
    </div>
</div>

<div class="mb-3">
    <label for="confirm_password" class="form-label">Confirm New Password</label>
    <div class="input-group">
        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8" />
        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="confirm_password">
            👁
        </button>
    </div>
</div>

                <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
            </form>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>

</script>
<script>
document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', () => {
        const targetInput = document.getElementById(btn.dataset.target);
        if (targetInput.type === "password") {
            targetInput.type = "text";
            btn.textContent = '🙈';
        } else {
            targetInput.type = "password";
            btn.textContent = '👁';
        }
    });
});
</script>

</body>
</html>
