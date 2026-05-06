<?php
session_start();
include 'config.php';

if (!isset($_SESSION['full_name'])) {
    header("Location: login.php");
    exit();
}

$employee_name = $_SESSION['full_name'];
$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("
    SELECT * FROM advance_payments 
    WHERE id = ? AND employee_name = ? AND status = 'Approved'
");
$stmt->bind_param("is", $id, $employee_name);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows === 0){
    echo "No approved advance found!";
    exit();
}

$row = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Advance Receipt</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5 p-4 border" style="max-width:600px;">
    <h4 class="text-center">💸 Advance Payment Receipt</h4>
    <hr>
    <p><strong>Employee:</strong> <?= htmlspecialchars($row['employee_name']) ?></p>
    <p><strong>Amount:</strong> P<?= number_format($row['amount'],2) ?></p>
    <p><strong>Status:</strong> <?= $row['status'] ?></p>
    <p><strong>Requested At:</strong> <?= date("F d, Y H:i", strtotime($row['requested_at'])) ?></p>
    <hr>
    <p class="text-center">Thank you!</p>
</div>
</body>
</html>
