<?php
include 'config.php'; // uses OOP mysqli connection

// Validate payslip ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid payslip ID.");
}

$payslip_id = (int) $_GET['id'];

// SQL query (OOP style)
$sql = "
SELECT 
    p.payslip_id,
    e.full_name,
    p.pay_period_start,
    p.pay_period_end,
    p.basic_salary,
    p.allowances,
    p.deductions,
    p.net_salary,
    p.date_generated
FROM payslips p
JOIN employees e ON p.employee_id = e.employee_id
WHERE p.payslip_id = $payslip_id
";

$result = $conn->query($sql);

// Error handling
if (!$result) {
    die("SQL Error: " . $conn->error);
}

if ($result->num_rows === 0) {
    die("Payslip not found.");
}

$data = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payslip Details</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">
    <div class="card shadow">
        <div class="card-header bg-dark text-white">
            Payslip Details
        </div>

        <div class="card-body">
            <p><strong>Employee Name:</strong> <?= htmlspecialchars($data['full_name']) ?></p>
            <p><strong>Pay Period:</strong> <?= $data['pay_period_start'] ?> to <?= $data['pay_period_end'] ?></p>
            <hr>

            <p><strong>Basic Salary:</strong> ₱<?= number_format($data['basic_salary'], 2) ?></p>
            <p><strong>Allowances:</strong> ₱<?= number_format($data['allowances'], 2) ?></p>
            <p><strong>Deductions:</strong> ₱<?= number_format($data['deductions'], 2) ?></p>
            <hr>

            <h5><strong>Net Salary:</strong> ₱<?= number_format($data['net_salary'], 2) ?></h5>
            <p class="text-muted">Generated on: <?= $data['date_generated'] ?></p>

            <a href="payroll_report.php" class="btn btn-secondary mt-3">
                ← Back to Payroll Report
            </a>
        </div>
    </div>
</div>

</body>
</html>
