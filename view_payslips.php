<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure employee is logged in
if (!isset($_SESSION['full_name'])) {
    header("Location: login.php");
    exit();
}

$employee_name = $_SESSION['full_name'];
include 'config.php';

/*$dailyRate = 500;
$halfdayRate = 250;*/

// Month & Year
$month = $_GET['month'] ?? date('m');
$year  = $_GET['year'] ?? date('Y');

$startDate = "$year-$month-01";
$endDate   = date("Y-m-t", strtotime($startDate));

// Previous & Next month computation
$prevMonth = date('m', strtotime("$year-$month-01 -1 month"));
$prevYear  = date('Y', strtotime("$year-$month-01 -1 month"));

$nextMonth = date('m', strtotime("$year-$month-01 +1 month"));
$nextYear  = date('Y', strtotime("$year-$month-01 +1 month"));


// Fetch attendance
$stmt = $conn->prepare("
SELECT date, status, hours_worked, daily_salary
FROM attendance
WHERE name = ? AND date BETWEEN ? AND ?
");
$stmt->bind_param("sss", $employee_name, $startDate, $endDate);
$stmt->execute();
$result = $stmt->get_result();

// Map attendance by date
$attendanceMap = [];
while ($row = $result->fetch_assoc()) {
    $attendanceMap[$row['date']] = $row;
}
// Get approved advance date ranges


// Build FULL month data
$dailyData = [];
$total = 0;
$advanceTotal = 0;

$advQuery = $conn->prepare("
    SELECT SUM(amount) as total_advance
    FROM advance_payments
    WHERE employee_name = ?
    AND status = 'Approved'
");
$advQuery->bind_param("s", $employee_name);
$advQuery->execute();
$advResult2 = $advQuery->get_result()->fetch_assoc();

$advanceTotal = $advResult2['total_advance'] ?? 0;
$today = new DateTime(date('Y-m-d'));


$current = new DateTime($startDate);
$last    = new DateTime($endDate);

while ($current <= $last) {
    $date = $current->format('Y-m-d');

    // 👉 FUTURE DATE = N/A
    if ($current > $today) {
        $dailyData[] = [
            'date'   => $date,
            'status' => 'N/A',
            'amount' => 0
        ];

        $current->modify('+1 day');
        continue;
    }

    // 👉 Past & Today default
$status = 'Absent';
$amount = 0;

if (isset($attendanceMap[$date])) {
    $row = $attendanceMap[$date];

    $status = $row['status'];

    if (!empty($row['daily_salary'])) {
        $amount = (float)$row['daily_salary'];
    }

    // 🔴 CHECK IF MAY APPROVED ADVANCE SA DATE NA ITO
}


    $dailyData[] = [
        'date'   => $date,
        'status' => $status,
        'amount' => $amount
    ];

    $total += $amount;
    $current->modify('+1 day');
}

    $netTotal = $total - $advanceTotal;
$current_page = 'view_payslips.php';

// Fetch advance requests for this employee
$advResult = $conn->query("
    SELECT id, start_date, end_date, amount, reason, hr_reason, status, requested_at
    FROM advance_payments
    WHERE employee_name = '$employee_name'
    ORDER BY requested_at DESC
");



?>




<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Payslips - <?= htmlspecialchars($employee_name) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* GENERAL */
body { font-family: "Segoe UI", sans-serif; min-height: 100vh; background: #f4f4f9; margin:0; }

/* SIDEBAR */
.sidebar {
    width: 240px;
    min-height: 100vh;
    background: linear-gradient(180deg, #1b2330, #141a22);
    padding: 25px 20px;
    position: fixed;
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
.page-title { font-size: 27px; font-weight: 700; margin-bottom: 25px; color:#444; }

/* TABLE */
table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; }
th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align:left; }
th { background: #3498db; color: white; }
.status-present { color: white; background-color: #27ae60; padding: 4px 8px; border-radius: 6px; }
.status-late { color: white; background-color: #e67e22; padding: 4px 8px; border-radius: 6px; }
.status-halfday { color: white; background-color: #2980b9; padding: 4px 8px; border-radius: 6px; }
.status-absent {
    color: white;
    background-color: #c0392b;
    padding: 4px 8px;
    border-radius: 6px;
}

</style>
</head>
<body>

<!-- SIDEBAR -->
<nav class="sidebar">
    <h4>Employee Portal</h4>
    <a href="employee_dashboard.php" class="<?= ($current_page=='employee_dashboard.php')?'active':'' ?>">🏠 Dashboard</a>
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
        <a href="view_payslips.php" class="<?= ($current_page=='view_payslips.php')?'active':'' ?>">📑 View Payslips</a>
    </div>

    <a data-bs-toggle="collapse" href="#passwordMenu" role="button">🔒 Password</a>
    <div class="collapse submenu" id="passwordMenu">
        <a href="change_password.php">🔑 Change Password</a>
    </div>

    <hr class="text-secondary mx-3">
    <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">🚪 Logout</a>
</nav>

<!-- MAIN -->
<main>
    
<?php if(isset($_GET['advance'])): ?>
    <?php if($_GET['advance'] == 'success'): ?>
        <div class="alert alert-success">
            💸 Your advance request has been submitted successfully!
        </div>
    <?php elseif($_GET['advance'] == 'overlap'): ?>
        <div class="alert alert-warning">
            ⚠️ You already have an advance request for some of the selected dates. Please choose different dates.
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="view_payslips.php?month=<?= $prevMonth ?>&year=<?= $prevYear ?>"
       class="btn btn-outline-secondary">
        ⬅️ Previous
    </a>
    <div class="page-title mb-0">
        📑 My Payslips - <?= date("F Y", strtotime($startDate)) ?>
    </div>
    <a href="view_payslips.php?month=<?= $nextMonth ?>&year=<?= $nextYear ?>"
       class="btn btn-outline-secondary">
        Next ➡️
    </a>
</div>

    <div class="mb-3 d-flex justify-content-between align-items-center">
    <div></div>
    

    <button class="btn btn-warning"
            data-bs-toggle="modal"
            data-bs-target="#advanceModal">
        💸 Request Cash Advance
    </button>
    
</div>

    <div class="mb-3 text-end">
    <button id="exportPDF" class="btn btn-primary">⬇️ Generate PDF</button>
</div>


    <table id="payslipTable" class="table table-striped table-hover">
    <thead>
        <tr>
            <th>Date</th>
            <th>Status</th>
            <th>Amount (P)</th>
        </tr>
    </thead>
<tbody>
<?php foreach($dailyData as $d): ?>
<tr>
    <td><?= date("F d, Y", strtotime($d['date'])) ?></td>
    <td>
        <span class="status-<?= strtolower(str_replace([' ', '(', ')'], '', $d['status'])) ?>">
            <?= $d['status'] ?>
        </span>
    </td>
    <td>P<?= number_format($d['amount'], 2) ?></td>
</tr>
<?php endforeach; ?>

<tr>
    <td colspan="2"><strong>Salary</strong></td>
    <td><strong>P<?= number_format($total, 2) ?></strong></td>
</tr>

<tr>
    <td colspan="2"><strong>Cash Advance</strong></td>
    <td>- P<?= number_format($advanceTotal, 2) ?></td>
</tr>

<tr>
    <td colspan="2"><strong>Total Salary</strong></td>
    <td><strong>P<?= number_format($netTotal, 2) ?></strong></td>
</tr>
</tbody>

</table>

<div class="mt-5">
    <h5>💸 Cash Advance</h5>

    <table class="table table-bordered table-sm bg-white">
        <thead class="table-light">
            <tr>
                <th>Amount Requested</th>
                <th>Amount</th>
                <th>Reason</th>
                <th>Status</th>
                <th>Requested</th>
                <th>Receipt</th>
            </tr>
        </thead>
       <tbody>
<?php if ($advResult->num_rows > 0): ?>
    <?php while($a = $advResult->fetch_assoc()): ?>
        <?php 
            $statusLower = strtolower(trim($a['status']));

            // Map status to badge & display text
            $statusMap = [
                'pending'  => ['text'=>'Pending', 'class'=>'badge bg-warning'],
                'approved' => ['text'=>'Approved', 'class'=>'badge bg-success'],
                'declined' => ['text'=>'Declined', 'class'=>'badge bg-danger'],
                'rejected' => ['text'=>'Rejected', 'class'=>'badge bg-danger'],
            ];

            $displayStatus = $statusMap[$statusLower]['text'] ?? ucfirst($a['status']);
            $statusClass   = $statusMap[$statusLower]['class'] ?? 'badge bg-secondary';
        ?>
        <tr>
              <td>P<?= number_format($a['amount'],2) ?></td>
            </td>
            <td>P<?= number_format($a['amount'],2) ?></td>
            <td>
                <?= !empty($a['reason']) ? htmlspecialchars($a['reason']) : '<span class="text-muted">No reason</span>' ?>
            </td>
           <td>
<?php
if ($statusLower === 'rejected') {
    // Show "Rejected – HR reason"
    $reasonText = !empty($a['hr_reason']) ? htmlspecialchars($a['hr_reason']) : '';
    echo '<span class="'.$statusClass.'">Rejected';
    if($reasonText) echo ' – '.$reasonText;
    echo '</span>';
} else {
    echo '<span class="'.$statusClass.'">'.$displayStatus.'</span>';
}
?>
</td>
            <td><?= date("M d, Y", strtotime($a['requested_at'])) ?></td>
            <td>
                <?php if($statusLower === 'approved'): ?>
                    <a href="advance_receipt.php?id=<?= $a['id'] ?>" class="btn btn-success btn-sm" target="_blank">
                        View Receipt
                    </a>
                <?php else: ?>
                    -
                <?php endif; ?>
            </td>
        </tr>
        
    <?php endwhile; ?>
<?php else: ?>
    <tr>
        <td colspan="6" class="text-center text-muted">
            No advance requests yet
        </td>
    </tr>
<?php endif; ?>
</tbody>
    </table>
</div>





</main>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>
<script>
document.getElementById("exportPDF").addEventListener("click", function () {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF("p", "mm", "a4");

    // Title
    doc.setFontSize(16);
    doc.text("Payslip - <?= htmlspecialchars($employee_name) ?>", 14, 15);

    // Month/Year
    doc.setFontSize(11);
    doc.text("Month: <?= date("F Y", strtotime($startDate)) ?>", 14, 22);

    // Table
    doc.autoTable({
        html: "#payslipTable",
        startY: 30,
        theme: "grid",
        headStyles: { fillColor: [52, 152, 219] },
        styles: { fontSize: 10 },
        didParseCell: function (data) {
    // Format the Amount column (index 2) with "P" instead of ₱
    if (data.column.index === 2 && data.cell.section === 'body') {
        let val = data.cell.text[0].replace(/[^\d.]/g, '');
        data.cell.text = ["P" + parseFloat(val).toLocaleString('en-PH', { minimumFractionDigits: 2 })];
    }
    // Format Total row
    if (data.row.index === data.table.body.length - 1 && data.column.index === 2) {
        let val = data.cell.text[0].replace(/[^\d.]/g, '');
        data.cell.text = ["P" + parseFloat(val).toLocaleString('en-PH', { minimumFractionDigits: 2 })];
    }
}

    });

    doc.save("Payslip_<?= htmlspecialchars($employee_name) ?>_<?= date('Y_m', strtotime($startDate)) ?>.pdf");
});


</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- ADVANCE REQUEST MODAL -->
<div class="modal fade" id="advanceModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="request_advance.php" class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title">💸 Request Cash Advance</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
       <div class="mb-3">
  <label class="form-label">Amount (₱)</label>
  <input type="number" name="amount" class="form-control" min="1" step="0.01" placeholder="Enter amount..." required>
</div>
        
          <div class="mb-3">
    <label class="form-label">Reason</label>
    <textarea name="reason" class="form-control" rows="3" placeholder="Enter reason for cash advance..." required></textarea>
  </div>

        <small class="text-muted">
          Amount will be computed based on your attendance.
        </small>
      </div>

      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">
          Submit Request
        </button>
      </div>

    </form>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function(){

    const today = new Date().toISOString().split("T")[0];

    const start = document.getElementById("adv_start");
    const end = document.getElementById("adv_end");

    // ❌ disable future dates
    start.setAttribute("max", today);
    end.setAttribute("max", today);

    // ensure end date cannot be earlier than start
    start.addEventListener("change", function(){
        end.setAttribute("min", start.value);
    });

});
</script>
</body>
</html>
