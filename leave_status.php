<?php
session_start();

// Ensure employee is logged in
if (!isset($_SESSION['employee_id'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

// config.php - Database connection configuration
include 'config.php';

// Fetch leave requests for the logged-in employee
$employee_id = $_SESSION['employee_id'];
$sql = "SELECT leave_id, leave_type, start_date, end_date, reason, status, attachment, hr_reject_reason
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Status</title>
    <link rel="stylesheet" href="style.css">  <!-- Add this line -->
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

        /* Move down cards to show content clearly */
        .content-section {
            margin-top: 20px; /* No QR, so less margin */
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

        <a data-bs-toggle="collapse" href="#leaveMenu" role="button" class="active">📝 My Leave</a>
        <div class="collapse submenu show" id="leaveMenu">
            <a href="file_leave.php">🗂️ File a Leave</a>
            <a href="leave_status.php" class="active">📊 Leave Status</a>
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
        <div class="page-title">Leave Status 👋</div>
        <p class="text-muted">Employee ID: <?php echo htmlspecialchars($_SESSION['employee_id']); ?> | Position: <?php echo htmlspecialchars($_SESSION['position']); ?></p>

        <!-- Content Section with margin -->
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
    <th>Attachment</th>
    <th>Action</th> <!-- NEW -->
</tr>
</thead>

                    <tbody>
                        <?php if (count($leave_requests) > 0): ?>
<?php foreach ($leave_requests as $request): ?>
<tr>
    <td><?php echo htmlspecialchars($request['leave_type']); ?></td>
    <td><?php echo htmlspecialchars($request['start_date']); ?></td>
    <td><?php echo htmlspecialchars($request['end_date']); ?></td>
    <td><?php echo htmlspecialchars($request['reason']); ?></td>
    <td><?php echo htmlspecialchars($request['status']); ?></td>

    <!-- ATTACHMENT COLUMN -->
    <td>
        <?php if (!empty($request['attachment'])): ?>
            <img 
                src="uploads/leave_attachments/<?php echo htmlspecialchars($request['attachment']); ?>" 
                width="60" 
                class="img-thumbnail" 
                style="cursor:pointer" 
                data-bs-toggle="modal" 
                data-bs-target="#imgModal<?php echo $request['start_date']; ?>"
            >
            
            <!-- MODAL -->
            <div class="modal fade" id="imgModal<?php echo $request['start_date']; ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content position-relative">
                        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
                        <div class="modal-body text-center">
                            <img 
                                src="uploads/leave_attachments/<?php echo htmlspecialchars($request['attachment']); ?>" 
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

    <!-- ACTION COLUMN (EDIT BUTTON) -->
<td>
    <?php if($request['status'] == 'pending'): ?>
        <a href="edit_leave.php?leave_id=<?php echo $request['leave_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
    <?php elseif($request['status'] == 'rejected'): ?>
        <span class="text-danger"><?php echo htmlspecialchars($request['hr_reject_reason'] ?? 'No reason provided'); ?></span>
    <?php else: ?>
        <span class="text-success">✅ Approved</span>
    <?php endif; ?>
</td>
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
</body>
</html>