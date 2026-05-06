<?php
session_start();
include 'config.php';

// Check if HR is logged in
if(!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'finance') {
    header("Location: login.php");
    exit();
}

// AUTO REJECT expired requests
$today = date('Y-m-d');
$defaultReason = 'Expired (past cutoff)';


// Fetch all advance requests
$sql = "SELECT * FROM advance_payments ORDER BY requested_at DESC";
$result = $conn->query($sql);

$current_page = 'view_advance_requests.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title> Advance Requests</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: "Segoe UI", sans-serif; background: #f4f4f9; padding: 20px; }
.status-pending { background-color: #f39c12; color: white; padding: 4px 8px; border-radius: 6px; }
.status-approved { background-color: #27ae60; color: white; padding: 4px 8px; border-radius: 6px; }
.status-declined { background-color: #c0392b; color: white; padding: 4px 8px; border-radius: 6px; }
.hr-reason { color: #c0392b; font-weight: bold; margin-left: 5px; }
</style>
</head>
<body>

<a href="compute_payroll.php" class="btn btn-secondary mb-3">⬅️ Back to Compute Payroll</a>
<h2>💸 Advance Requests</h2>

<table class="table table-bordered table-striped mt-3">
    <thead>
        <tr>
            <th>Employee</th>
            <th>Amount (P)</th>
            <th>Reason</th>
            <th>Status</th>
            <th>Requested At</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php if($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
            <?php
            $status = strtolower($row['status'] ?? 'pending');
            $isExpired = $row['end_date'] < $today;
            $hrReason = !empty($row['hr_reason']) ? htmlspecialchars($row['hr_reason']) : '';
            ?>
            <tr>
                <td><?= htmlspecialchars($row['employee_name']) ?></td>
                <td>P<?= number_format($row['amount'], 2) ?></td>
                <td><?= !empty($row['reason']) ? htmlspecialchars($row['reason']) : '<span class="text-muted">No reason</span>' ?></td>
                <td>
                    <?php
                        // Pending → show normal, Approved → green, Declined → red dash
                        if ($status === 'pending') {
                            echo '<span class="status-pending">Pending</span>';
                        } elseif ($status === 'approved') {
                            echo '<span class="status-approved">Approved</span>';
                        } else {
                            // Declined → red dash
                            echo '<span class="status-declined">Rejected</span>';
                        }
                    ?>
                </td>
                <td><?= date("F d, Y H:i", strtotime($row['requested_at'])) ?></td>
                <td>
                    <?php
                    if ($status === 'pending') {
                        // Pending → buttons
                        echo '<a href="process_advance.php?id='.$row['id'].'&action=approve" class="btn btn-success btn-sm">Approve</a> ';
                        echo '<a href="#" class="btn btn-danger btn-sm reject-btn" data-id="'.$row['id'].'">Reject</a>';
                    } elseif ($status === 'approved') {
                        // Approved → checkmark
                        echo '✅';
                    } else {
                        // Declined/Expired → show HR reason
                        echo '<span class="hr-reason">'.$hrReason.'</span>';
                    }
                    ?>
                </td>
            </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr><td colspan="8" class="text-center">No advance requests yet.</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<script>
document.querySelectorAll('.reject-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        let id = this.dataset.id;
        let reason = prompt("Enter reason for rejection:");
        if (reason && reason.trim() !== "") {
            window.location.href = "process_advance.php?id=" + id + "&action=decline&reason=" + encodeURIComponent(reason);
        } else {
            alert("Rejection reason is required.");
        }
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>