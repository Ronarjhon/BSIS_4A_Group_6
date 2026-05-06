<?php
session_start();
include 'config.php';

// Check if Admin is logged in
if(!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch all advance requests
$sql = "SELECT * FROM advance_payments ORDER BY requested_at DESC";
$result = $conn->query($sql);

// Current page for nav highlighting
$current_page = 'view_advance_requests.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Panel - Advance Requests</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: "Segoe UI", sans-serif; background: linear-gradient(135deg,#e9eef5,#dce3ee); min-height: 100vh; color:#2c2c2c; }

/* SIDEBAR */
.sidebar {
    width: 240px;
    min-height: 100vh;
    background: linear-gradient(180deg,#1b2330,#141a22);
    padding: 25px 20px;
    position: fixed;
    box-shadow: 3px 0 12px rgba(0,0,0,0.25);
    border-right: 1px solid rgba(255,255,255,0.08);
}
.sidebar h4 { color: #fff; font-weight: 700; margin-bottom: 30px; }
.sidebar a { color: #cbd3df; display:block; padding:10px 14px; margin-bottom:10px; text-decoration:none; border-radius:6px; font-size:15px; transition: all 0.25s ease; }
.sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.12); color:#fff; transform: translateX(5px); }

/* MAIN */
main { margin-left: 260px; padding: 35px; }
.page-title { font-size: 27px; font-weight:700; margin-bottom:25px; }

/* Table Status */
.status-pending { background-color: #f39c12; color: white; padding:4px 8px; border-radius:6px; }
.status-approved { background-color: #27ae60; color:white; padding:4px 8px; border-radius:6px; }
.status-declined { background-color:#c0392b; color:white; padding:4px 8px; border-radius:6px; }
.table-card { background: rgba(255,255,255,0.75); backdrop-filter: blur(8px); border-radius: 12px; padding: 20px; box-shadow:0 4px 12px rgba(0,0,0,0.1); border:1px solid rgba(255,255,255,0.5);}
</style>
</head>
<body>

<!-- SIDEBAR -->
<nav class="sidebar">
    <h4>Admin Panel</h4>
    <a href="admin_dashboard.php" class="<?= ($current_page=='admin_dashboard.php')?'active':'' ?>">🏠 Dashboard</a>

    <a data-bs-toggle="collapse" href="#reportsMenu">📑 Reports</a>
    <div class="collapse show" id="reportsMenu">
        <a href="payroll_view.php" class="<?= $current_page=='payroll_view.php'?'active':'' ?>">💵 Payroll Report</a>
        <a href="view_advance_requests_admin.php" class="<?= $current_page=='view_advance_requests.php'?'active':'' ?>">💸 Advance Requests</a>
    </div>

    <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">
        🚪 Logout
    </a>
</nav>

<!-- MAIN -->
<main>
    <div class="page-title">💸 Advance Requests (View Only)</div>

    <div class="table-card">
    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>Employee</th>
                <th>From</th>
                <th>To</th>
                <th>Amount (₱)</th>
                <th>Status</th>
                <th>Requested At</th>
            </tr>
        </thead>
        <tbody>
        <?php if($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['employee_name']) ?></td>
                    <td><?= date("F d, Y", strtotime($row['start_date'])) ?></td>
                    <td><?= date("F d, Y", strtotime($row['end_date'])) ?></td>
                    <td>₱<?= number_format($row['amount'], 2) ?></td>
                    <td>
                        <?php
                        $rawStatus = $row['status'] ?? 'Pending';
                        $lowerStatus = strtolower($rawStatus);
                        $statusMap = [
                            'pending'  => ['text' => 'Pending',  'class' => 'status-pending'],
                            'approved' => ['text' => 'Approved', 'class' => 'status-approved'],
                            'decline'  => ['text' => 'Declined', 'class' => 'status-declined'],
                            'declined' => ['text' => 'Declined', 'class' => 'status-declined'],
                        ];
                        $displayStatus = $statusMap[$lowerStatus]['text'] ?? ucfirst($rawStatus);
                        $cssClass      = $statusMap[$lowerStatus]['class'] ?? 'status-pending';
                        echo '<span class="' . $cssClass . '">' . $displayStatus . '</span>';
                        ?>
                    </td>
                    <td><?= date("F d, Y H:i", strtotime($row['requested_at'])) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="6" class="text-center">No advance requests yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
