<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config.php';

/*$dailyRate = 500;
$halfdayRate = 250;*/

// Month & Year (default current month)
$month = $_GET['month'] ?? date('m');
$year  = $_GET['year'] ?? date('Y');

// Get first and last day of month
$startDate = "$year-$month-01";
$endDate = date("Y-m-t", strtotime($startDate));

// 1️⃣ Fetch employees who have attendance in this month
$employeeResult = $conn->query("
    SELECT DISTINCT name
    FROM attendance
    WHERE date BETWEEN '$startDate' AND '$endDate'
    ORDER BY name
");
$employees = [];

while($emp = $employeeResult->fetch_assoc()){
    $name = $emp['name'];

    // 2️⃣ Fetch all attendance records for this employee in month
$dailyResult = $conn->query("
SELECT date, status, hours_worked, daily_salary
    FROM attendance
    WHERE name = '$name' AND date BETWEEN '$startDate' AND '$endDate'
    ORDER BY date ASC
");


    $dailyData = [];
    $total = 0;

  while($row = $dailyResult->fetch_assoc()){
$status = $row['status'] ?? 'Absent';
$amount = isset($row['daily_salary']) ? (float)$row['daily_salary'] : 0;


    // Add record to dailyData so it will display in table
    $dailyData[] = [
        'date' => $row['date'],   // <-- dito lalabas ang date
        'status' => $status,
        'amount' => $amount
    ];

    $total += $amount;
}


    $employees[] = [
        'name' => $name,
        'daily' => $dailyData,
        'total' => $total
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Monthly Payroll - <?= "$year-$month" ?></title>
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
<div class="page-title">💰 Monthly Payroll - <?= date("F Y", strtotime($startDate)) ?>
<?php
// Current month/year
$currentMonth = (int)$month;
$currentYear = (int)$year;

// Previous month
$prevMonth = date("m", strtotime("$currentYear-$currentMonth-01 -1 month"));
$prevYear  = date("Y", strtotime("$currentYear-$currentMonth-01 -1 month"));

// Next month
$nextMonth = date("m", strtotime("$currentYear-$currentMonth-01 +1 month"));
$nextYear  = date("Y", strtotime("$currentYear-$currentMonth-01 +1 month"));
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="?month=<?= $prevMonth ?>&year=<?= $prevYear ?>" class="btn btn-sm btn-primary">⬅ Previous</a>
    <span class="fw-semibold"><?= date("F Y", strtotime("$year-$month-01")) ?></span>
    <a href="?month=<?= $nextMonth ?>&year=<?= $nextYear ?>" class="btn btn-sm btn-primary">Next ➡</a>
</div>
</div>



<?php foreach($employees as $emp): ?>
<div class="employee-card">
    <h2><?= htmlspecialchars($emp['name']) ?></h2>
    <table>
        <tr>
            <th>Date</th>
            <th>Status</th>
            <th>Amount (₱)</th>
        </tr>
        <?php foreach($emp['daily'] as $d): ?>
        <tr>
            <td><?= $d['date'] ?></td>
            <td>
                <span class="status-<?= strtolower(str_replace([' ', '(', ')'], '', $d['status'])) ?>">
                    <?= $d['status'] ?>
                </span>
            </td>
            <td>₱<?= number_format($d['amount'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="total">
            <td colspan="2">Total</td>
            <td>₱<?= number_format($emp['total'], 2) ?></td>
        </tr>
    </table>
</div>
<?php endforeach; ?>

</main>

</body>
</html>