<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Ensure employee is logged in
if (!isset($_SESSION['employee_id'])) {
    header("Location: login.php");
    exit();
}

include 'config.php';

$message = '';
$employee_id = $_SESSION['employee_id'];
$currentYear = date('Y');
$leaveLimit = 5;

// ===== LEAVE LIMIT SYSTEM =====
$countStmt = $conn->prepare("SELECT COUNT(*) as total 
                             FROM leave_requests 
                             WHERE employee_id = ? 
                             AND YEAR(date_filed) = ?");
$countStmt->bind_param("ss", $employee_id, $currentYear);
$countStmt->execute();
$result = $countStmt->get_result();
$data = $result->fetch_assoc();

$usedLeaves = isset($data['total']) ? (int)$data['total'] : 0;
$remainingLeaves = max(0, $leaveLimit - $usedLeaves);

$countStmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $leave_type = $_POST['leave_type'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $reason = $_POST['reason'] ?? '';
    $attachment = null;

    // 1. Check required fields first
    if (empty($leave_type) || empty($start_date) || empty($end_date) || empty($reason)) {
        $message = "All fields are required.";
    } else {
        $today = date('Y-m-d');
$twoWeeksAdvance = date('Y-m-d', strtotime('+14 days'));

        // 2. Validate dates
        if ($end_date < $start_date) {
            $message = "End date cannot be before start date.";
        } elseif ($leave_type !== "Sick" && ($start_date < $twoWeeksAdvance)) {
    $message = "Leave requests must be filed at least 14 days (2 weeks) in advance.";
}elseif ($leave_type === "Sick" && ($start_date > $today || $end_date > $today)) {
            $message = "Sick leave cannot be set in the future.";
        } elseif ($remainingLeaves <= 0) {
            $message = "You have already used all {$leaveLimit} leave requests this year.";
        }
    }

    // 3. Handle attachment if no other errors
    if ($message === '' && !empty($_FILES['attachment']['name'])) {
        $uploadDir = "uploads/leave_attachments/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $fileTmp  = $_FILES['attachment']['tmp_name'];
        $fileName = time() . "_" . basename($_FILES['attachment']['name']);
        $fileSize = $_FILES['attachment']['size'];
        $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowed = ['jpg', 'jpeg', 'png'];

        if (!in_array($fileExt, $allowed)) {
            $message = "Only JPG and PNG images are allowed.";
        } elseif ($fileSize > 2 * 1024 * 1024) {
            $message = "Image must not exceed 2MB.";
        } else {
            if (!move_uploaded_file($fileTmp, $uploadDir . $fileName)) {
                $message = "Failed to upload image.";
            } else {
                $attachment = $fileName;
            }
        }
    }

    // 4. Insert leave request if no errors
    if ($message === '') {
        $stmt = $conn->prepare(
            "INSERT INTO leave_requests 
            (employee_id, leave_type, start_date, end_date, reason, attachment, status, date_filed) 
            VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())"
        );

        $stmt->bind_param("ssssss", $employee_id, $leave_type, $start_date, $end_date, $reason, $attachment);

        if ($stmt->execute()) {
            header("Location: leave_status.php?submitted=1");
            exit();
        } else {
            $message = "Error submitting leave request: " . $stmt->error;
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File Leave Request</title>
    <link rel="stylesheet" href="style.css">  <!-- Add this line -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Removed QRCode.js since we're using PHP-generated QR now -->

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
        .submenu { padding-left: 15px; }

        /* MAIN */
        main { margin-left: 260px; padding: 35px; }
        .page-title { font-size: 27px; font-weight: 700; margin-bottom: 25px; }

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

        /* Adjusted margin to raise content */
        .content-section {
            margin-top: 120px; /* Reduced from 200px to raise the content */
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                padding-top: 60px;
            }
            .content-section {
                margin-top: 20px;
            }
        }
    </style>
</head>

<body>
    <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar'); // Assuming your sidebar has id="sidebar"
            sidebar.classList.toggle('show');
        }

        // JavaScript to set min date and validate end date
    document.addEventListener('DOMContentLoaded', function () {

    const today = new Date();
const twoWeeksAdvance = new Date();
twoWeeksAdvance.setDate(today.getDate() + 14);

const todayStr = today.toISOString().split('T')[0];
const advanceStr = twoWeeksAdvance.toISOString().split('T')[0];
    const leaveType = document.getElementById('leave_type');
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');

 function updateDateLimits() {

    if (leaveType.value === "Sick") {

        // Sick Leave: allow past until today
        startDate.removeAttribute("min");
        startDate.setAttribute("max", todayStr);

        endDate.removeAttribute("min");
        endDate.setAttribute("max", todayStr);

    } else {

        // Other Leaves: must be 3 days advance
        startDate.setAttribute("min", advanceStr);
        startDate.removeAttribute("max");

        endDate.setAttribute("min", advanceStr);
        endDate.removeAttribute("max");

    }
}

    leaveType.addEventListener("change", updateDateLimits);

    startDate.addEventListener("change", function () {
        if (leaveType.value === "Sick") {
            endDate.setAttribute("max", today);
            endDate.setAttribute("min", startDate.value);
        } else {
            endDate.setAttribute("min", startDate.value);
        }
    });

});
    </script>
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
    <main class="main-content">

        <div class="page-title">File Leave Request 👋</div>
        <p class="text-muted">Employee ID: <?php echo htmlspecialchars($_SESSION['employee_id']); ?> | Position: <?php echo htmlspecialchars($_SESSION['position']); ?></p>

        <!-- Content Section with adjusted margin -->
        <div class="content-section">
            <div class="card">
                <h5>Submit Your Leave Request</h5>
                <div class="alert alert-secondary">
<strong>Leave Balance:</strong> <?php echo $remainingLeaves; ?> / <?php echo $leaveLimit; ?> remaining this year
</div>
                <p class="text-muted">Fill out the form below and submit your leave request for HR approval.</p>

                <!-- Display success/error message -->
                <?php if (isset($message) && $message != ''): ?>
                    <div class="alert alert-info"><?php echo $message; ?></div>
                <?php endif; ?>

               <form method="POST" action="file_leave.php" enctype="multipart/form-data">

                    <div class="mb-3">
                        <label for="leave_type" class="form-label">Leave Type</label>
                        <select class="form-select" id="leave_type" name="leave_type" required>
                            <option value="">Select Type</option>
                            <option value="Sick">Sick Leave</option>
                            <option value="Vacation">Vacation Leave</option>
                            <option value="Personal">Personal Leave</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" required>
                    </div>

                    <div class="mb-3">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" required>
                    </div>

                    <div class="mb-3">
                        <label for="reason" class="form-label">Reason for Leave</label>
                        <textarea class="form-control" id="reason" name="reason" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
    <label for="attachment" class="form-label">Supporting Image (Optional)</label>
    <input type="file" class="form-control" id="attachment" name="attachment" accept="image/*">
    <small class="text-muted">JPG / PNG only (max 2MB)</small>
</div>


                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </form>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>