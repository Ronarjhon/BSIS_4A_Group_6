<?php
session_start();
include 'config.php';

if (!isset($_SESSION['full_name'])) {
    header("Location: login.php");
    exit();
}

$employee = $_SESSION['full_name'];
$amount   = $_POST['amount'];
$reason   = $_POST['reason'] ?? '';

// --- BASIC VALIDATION ---
if ($amount <= 0) {
    die("Invalid amount.");
}

// --- OPTIONAL: CHECK TOTAL SALARY (LIMIT ADVANCE) ---
$totalSalary = 0;

$q = $conn->prepare("
    SELECT SUM(daily_salary) as total
    FROM attendance
    WHERE name=?
");
$q->bind_param("s", $employee);
$q->execute();
$res = $q->get_result()->fetch_assoc();

$totalSalary = $res['total'] ?? 0;

// --- GET ALREADY APPROVED ADVANCES ---
$usedAdvance = 0;

$adv = $conn->prepare("
    SELECT SUM(amount) as used
    FROM advance_payments
    WHERE employee_name=? AND status='Approved'
");
$adv->bind_param("s", $employee);
$adv->execute();
$used = $adv->get_result()->fetch_assoc();

$usedAdvance = $used['used'] ?? 0;

// --- CHECK IF EXCEEDS AVAILABLE ---
$available = $totalSalary - $usedAdvance;

if ($amount > $available) {
    header("Location: view_payslips.php?advance=overlimit");
    exit();
}

// --- INSERT REQUEST ---
$stmt = $conn->prepare("
    INSERT INTO advance_payments
    (employee_name, amount, reason, status, requested_at)
    VALUES (?, ?, ?, 'Pending', NOW())
");
$stmt->bind_param("sds", $employee, $amount, $reason);
$stmt->execute();

header("Location: view_payslips.php?advance=success");
exit();