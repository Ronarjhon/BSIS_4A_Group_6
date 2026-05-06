<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

date_default_timezone_set('Asia/Manila');

include 'config.php';

$dailyRate = 500;
$halfdayRate = 250;
$message = "";

// Handle POST: Employee ID submitted
$emp_id = $_POST['emp_id'] ?? null;
$employee_name = null;

if ($emp_id) {
    // Lookup name from employees table
    $stmt = $conn->prepare("SELECT full_name FROM employees WHERE employee_id = ?");
    $stmt->bind_param("s", $emp_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result) {
        $employee_name = $result['full_name'];
    } else {
        $message = "❌ Employee ID not found!";
    }
}

if ($employee_name) {
    $todayDate = date('Y-m-d');
    $currentTime = date('H:i:s');
    $currentHour = (int)date('H');
    $currentMinute = (int)date('i');
    $currentDateTime = date('Y-m-d H:i:s');

    // Check if attendance exists TODAY
    $check = $conn->prepare("
        SELECT * FROM attendance
        WHERE name = ? AND DATE(created_at) = ?
    ");
    $check->bind_param("ss", $employee_name, $todayDate);
    $check->execute();
    $existing = $check->get_result()->fetch_assoc();

    /* MANUAL CHECK-IN */
    if (isset($_POST['check_in']) && !$existing) {
        // Default
        $status = 'Present';
        $salary = $dailyRate;

        // Check for Late or Halfday
        if ($currentHour > 9 || ($currentHour == 9 && $currentMinute > 0)) {
            $status = 'Late';
            $salary = $dailyRate; // keep full salary for late
        } elseif ($currentHour >= 13 && $currentHour < 14) {
            $status = 'Halfday';
            $salary = $halfdayRate;
        }

        $payroll_ready = 0;

        $stmt = $conn->prepare("
            INSERT INTO attendance
            (name, date, check_in_time, status, created_at, salary, payroll_ready)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "sssssid",
            $employee_name,
            $todayDate,
            $currentTime,
            $status,
            $currentDateTime,
            $salary,
            $payroll_ready
        );
        $stmt->execute();

        $message = "✅ Manual Check-In recorded successfully!";
        $existing = [
            'check_in_time' => $currentTime,
            'check_out_time' => null,
            'status' => $status
        ];
    }

    /* MANUAL CHECK-OUT */
    if (isset($_POST['check_out']) && $existing && empty($existing['check_out_time'])) {

        // Only allow check-out if hour >= 12
        if ($currentHour < 12) {
            $message = "❌ Cannot check out before 12 PM!";
        } else {
            // Determine status at check-out
            if ($existing['status'] === 'Halfday') {
                $salary = $halfdayRate;
            } else {
                $salary = $dailyRate;
            }

            $stmt = $conn->prepare("
                UPDATE attendance
                SET check_out_time = ?, status = ?, salary = ?
                WHERE name = ? AND DATE(created_at) = ?
            ");
            $stmt->bind_param("ssdis", $currentTime, $existing['status'], $salary, $employee_name, $todayDate);
            $stmt->execute();

            $message = "✅ Manual Check-Out recorded successfully!";
            $existing['check_out_time'] = $currentTime;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manual Attendance</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#f4f4f9; }
.card { max-width: 500px; margin: 40px auto; border-radius: 10px; }
</style>
</head>
<body>

<div class="card shadow">
    <!-- Home Button -->
    <a href="index.php" class="btn btn-secondary btn-sm" style="position:absolute; top:10px; right:10px;">
        🏠 Home
    </a>

    <div class="card-body text-center">

        <form method="POST">
            <div class="mb-3">
                <label for="emp_id" class="form-label">Employee ID (EMP)</label>
                <input type="text" name="emp_id" id="emp_id" class="form-control" value="<?= htmlspecialchars($emp_id ?? '') ?>" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Submit</button>
        </form>

        <?php if ($message): ?>
            <div class="alert <?= isset($existing) ? 'alert-success' : 'alert-danger' ?> mt-3"><?= $message ?></div>
        <?php endif; ?>

        <?php if ($employee_name): ?>
            <div class="mt-4">
                <p><strong>Name:</strong> <?= htmlspecialchars($employee_name) ?></p>
                <p><strong>Date:</strong> <?= date("F d, Y") ?></p>
                <p><strong>Time:</strong> <?= date("h:i A") ?></p>

                <?php if (!$existing || empty($existing['check_in_time'])): ?>
                    <form method="POST">
                        <input type="hidden" name="emp_id" value="<?= htmlspecialchars($emp_id) ?>">
                        <button name="check_in" class="btn btn-primary w-100">⏱️ Manual Check-In</button>
                    </form>

                <?php elseif (!empty($existing['check_in_time']) && empty($existing['check_out_time'])): ?>
                    <p class="text-success">
                        ✔️ Checked In at <?= date("h:i A", strtotime($existing['check_in_time'])) ?> (<?= $existing['status'] ?>)
                    </p>
                    <form method="POST">
                        <input type="hidden" name="emp_id" value="<?= htmlspecialchars($emp_id) ?>">
                        <button name="check_out" class="btn btn-danger w-100">⏱️ Manual Check-Out</button>
                    </form>

                <?php else: ?>
                    <div class="alert alert-info">
                        ✅ Attendance for today is complete.
                        <p>Checked In: <?= !empty($existing['check_in_time']) ? date("h:i A", strtotime($existing['check_in_time'])) . " ({$existing['status']})" : '-' ?></p>
                        <p>Checked Out: <?= !empty($existing['check_out_time']) ? date("h:i A", strtotime($existing['check_out_time'])) : '-' ?></p>
                        <p>Salary: ₱<?= number_format($existing['status'] === 'Halfday' ? $halfdayRate : $dailyRate, 2) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
