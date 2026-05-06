<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config.php';
// 🔹 Get current hourly rate
$rateResult = $conn->query("SELECT hourly_rate FROM system_settings LIMIT 1");
$rateRow = $rateResult->fetch_assoc();
$currentRate = $rateRow['hourly_rate'] ?? 69;
// 🔹 Update hourly rate (HR raise salary)
if (isset($_POST['update_rate'])) {
    $newRate = floatval($_POST['hourly_rate']);

    $stmt = $conn->prepare("UPDATE system_settings SET hourly_rate=? WHERE id=1");
    $stmt->bind_param("d", $newRate);
    $stmt->execute();

    header("Location: compute_payroll.php");
    exit();
}

/* Month & Year (default current month) */
$month = $_GET['month'] ?? date('m');
$year  = $_GET['year'] ?? date('Y');
$period = $_GET['period'] ?? 1; // 1 = 1st half, 2 = 2nd half

// Determine semi-monthly start and end dates
if ($period == 1) {
    $startDate = "$year-$month-01";
    $endDate = "$year-$month-15";
} else {
    $startDate = "$year-$month-16";
    $endDate = date("Y-m-t", strtotime("$year-$month-01"));
}

// Fetch employees who have attendance in this period
$employeeResult = $conn->query("
    SELECT DISTINCT a.name, e.employee_id
    FROM attendance a
    LEFT JOIN employees e ON a.name = e.full_name
    WHERE a.date BETWEEN '$startDate' AND '$endDate'
    ORDER BY a.name
");
$employees = [];

while($emp = $employeeResult->fetch_assoc()){
$name = $emp['name'];
// 🔴 Get approved advance dates for this employee
$approvedAdvances = [];

$advCheck = $conn->query("
    SELECT start_date, end_date
    FROM advance_payments
    WHERE employee_name = '$name'
    AND status = 'Approved'
");

while ($row = $advCheck->fetch_assoc()) {
    $approvedAdvances[] = [
        'start' => $row['start_date'],
        'end'   => $row['end_date']
    ];
}
$empID = $emp['employee_id'] ?? 'N/A';

    $dailyResult = $conn->query("
        SELECT date, status, hours_worked, daily_salary
        FROM attendance
        WHERE name = '$name' AND date BETWEEN '$startDate' AND '$endDate'
        ORDER BY date ASC
    ");

    $dailyData = [];
    $total = 0;
    $advanceTotal = 0;
    $netPay = $total; // since total already excluded advance days

   while($row = $dailyResult->fetch_assoc()){
    $status = $row['status'] ?? 'Absent';
    $amount = isset($row['daily_salary']) ? (float)$row['daily_salary'] : 0;

    $date = $row['date'];

    // 🔴 CHECK IF DATE IS COVERED BY APPROVED ADVANCE
foreach ($approvedAdvances as $adv) {
    if ($date >= $adv['start'] && $date <= $adv['end']) {
        $advanceTotal += $row['daily_salary'] ?? 0; // Add to total advance
        $amount = 0; // 💸 remove salary
        $status .= " (Advance)";
        break;
    }
}

        $dailyData[] = [
            'date' => $row['date'],
            'status' => $status,
            'amount' => $amount
        ];

        $total += $amount;
    }

$employees[] = [
    'id' => $empID,
    'name' => $name,
    'daily' => $dailyData,
    'total' => $total
];
}

// --- Navigation for semi-monthly ---
$currentMonth = (int)$month;
$currentYear = (int)$year;
$currentPeriod = (int)$period;

if ($currentPeriod == 1) {
    $prevPeriod = 2;
    $prevMonth = date("m", strtotime("$currentYear-$currentMonth-01 -1 month"));
    $prevYear = date("Y", strtotime("$currentYear-$currentMonth-01 -1 month"));
} else {
    $prevPeriod = 1;
    $prevMonth = $currentMonth;
    $prevYear = $currentYear;
}

if ($currentPeriod == 1) {
    $nextPeriod = 2;
    $nextMonth = $currentMonth;
    $nextYear = $currentYear;
} else {
    $nextPeriod = 1;
    $nextMonth = date("m", strtotime("$currentYear-$currentMonth-01 +1 month"));
    $nextYear = date("Y", strtotime("$currentYear-$currentMonth-01 +1 month"));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Semi-Monthly Payroll - <?= "$year-$month" ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />

<!-- jsPDF + autoTable -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<style>
/* GENERAL */
body { background: linear-gradient(135deg, #e9eef5, #dce3ee); font-family: "Segoe UI", sans-serif; min-height: 100vh; color: #2c2c2c; }
/* SIDEBAR */
.sidebar { width: 240px; min-height: 100vh; background: linear-gradient(180deg, #1b2330, #141a22); padding: 25px 20px; position: fixed; box-shadow: 3px 0 12px rgba(0,0,0,0.25); border-right: 1px solid rgba(255,255,255,0.08); }
.sidebar h4 { color: #ffffff; font-weight: 700; margin-bottom: 30px; }
.sidebar a { color: #cbd3df; display: block; padding: 10px 14px; margin-bottom: 10px; text-decoration: none; border-radius: 6px; font-size: 15px; transition: all 0.25s ease; }
.sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.12); color: #ffffff; transform: translateX(5px); }
/* MAIN CONTENT */
main { margin-left: 260px; padding: 35px; }
.page-title { font-size: 27px; font-weight: 700; margin-bottom: 25px; }
/* PAYROLL STYLES */
.employee-card { background: rgba(255,255,255,0.75); backdrop-filter: blur(8px); border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); padding: 20px; margin-bottom: 30px; border: 1px solid rgba(255,255,255,0.5); }
.employee-card h2 { margin-top: 0; color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 5px; }
table { width: 100%; border-collapse: collapse; margin-top: 15px; }
th, td { text-align: left; padding: 12px; border-bottom: 1px solid #ddd; }
th { background: #3498db; color: white; text-transform: uppercase; letter-spacing: 0.05em; }
td { color: #555; }
tr.total td { font-weight: bold; background: #ecf0f1; color: #2c3e50; }
.status-present { color: white; background-color: #27ae60; padding: 4px 8px; border-radius: 6px; display: inline-block; }
.status-late { color: white; background-color: #e67e22; padding: 4px 8px; border-radius: 6px; display: inline-block; }
.status-halfday { color: white; background-color: #2980b9; padding: 4px 8px; border-radius: 6px; display: inline-block; }
.status-overtime { color: white; background-color: #8e44ad; padding: 4px 8px; border-radius: 6px; display: inline-block; }
</style>
</head>
<body>

<!-- SIDEBAR -->
 <nav class="sidebar">
    <h4>Finance Panel</h4>
     <a data-bs-toggle="collapse" href="#payrollMenu">💰 Payroll</a>
  <div class="collapse" id="payrollMenu">
    <a href="compute_payroll.php">🧮 Compute Payroll</a>
  </div>

    <hr class="text-secondary mx-3">
    <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">🚪 Logout</a>
</nav>

<!-- MAIN -->
<main>
<div class="page-title">
  💰 Payroll - <?= date("F Y", strtotime($startDate)) ?> (<?= $currentPeriod == 1 ? '1st Half' : '2nd Half' ?>)
  <div class="d-flex justify-content-between align-items-center mb-3 mt-2">
      <a href="?month=<?= $prevMonth ?>&year=<?= $prevYear ?>&period=<?= $prevPeriod ?>" class="btn btn-primary">⬅ Previous</a>
      <h4 class="mb-0"><?= date("F Y", strtotime("$year-$month-01")) ?> - <?= $currentPeriod == 1 ? '1st Half' : '2nd Half' ?></h4>
      <a href="?month=<?= $nextMonth ?>&year=<?= $nextYear ?>&period=<?= $nextPeriod ?>" class="btn btn-primary">Next ➡</a>
  </div>
  <a href="view_advance_requests.php" class="btn btn-warning mt-2">💸 View Advance Requests</a>
</div>
<div class="card p-3 mt-3" style="max-width:400px;">
    <form method="POST" class="d-flex gap-2 align-items-center">
        <label class="fw-bold">Hourly Rate:</label>
        <input type="number" step="0.01" name="hourly_rate"
               value="<?= $currentRate ?>" class="form-control" required>

        <button type="submit" name="update_rate" class="btn btn-success">
            ⬆ Update
        </button>
    </form>
</div>

<?php foreach($employees as $index => $emp): ?>
<div class="employee-card">

<button class="btn btn-primary w-100 text-start"
        data-bs-toggle="collapse"
        data-bs-target="#emp<?= $index ?>">
👤 <?= htmlspecialchars($emp['id']) ?> - <?= htmlspecialchars($emp['name']) ?>
</button>

<div class="collapse mt-3" id="emp<?= $index ?>">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2><?= htmlspecialchars($emp['name']) ?></h2>
        <a href="#" class="btn btn-success btn-sm generatePDF" data-name="<?= htmlspecialchars($emp['name']) ?>">🧾 Generate Report</a>
    </div>
    <table>
        <tr>
            <th>Date</th>
            <th>Status</th>
            <th>Amount (P)</th>
        </tr>
        <?php foreach($emp['daily'] as $d): ?>
        <tr>
            <td><?= $d['date'] ?></td>
            <td>
                <span class="status-<?= strtolower(str_replace([' ', '(', ')'], '', $d['status'])) ?>">
                    <?= $d['status'] ?>
                </span>
            </td>
            <td>P<?= number_format($d['amount'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="total">
            <td colspan="2">Total</td>
            <td>P<?= number_format($emp['total'], 2) ?></td>
        </tr>
    </table>
</div>
</div>
<?php endforeach; ?>

</main>

<script>
// PDF Export
document.querySelectorAll('.generatePDF').forEach(btn => {
    btn.addEventListener('click', function(e){
        e.preventDefault();
        const empName = this.dataset.name;
        const card = this.closest('.employee-card');
        const table = card.querySelector('table');

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF("p", "mm", "a4");

        // Title
        doc.setFontSize(16);
        doc.text("Payslip", 105, 15, null, null, 'center');
        doc.setFontSize(12);
        doc.text(`Employee: ${empName}`, 105, 23, null, null, 'center');
        doc.text("Period: <?= date("F Y", strtotime($startDate)) ?> - <?= $currentPeriod == 1 ? '1st Half' : '2nd Half' ?>", 105, 30, null, null, 'center');

        doc.autoTable({
            html: table,
            startY: 40,
            headStyles: { fillColor: [52,152,219], textColor: 255 },
            styles: { fontSize: 10 }
        });

        doc.save(`Payslip_${empName}_<?= $year ?>_<?= $month ?>_<?= $currentPeriod ?>.pdf`);
    });
});
</script>

</body>
</html>
