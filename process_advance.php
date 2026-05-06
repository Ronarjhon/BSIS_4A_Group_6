<?php
session_start();
include 'config.php';

// Ensure HR is logged in
if(!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'finance') {
    header("Location: login.php");
    exit();
}

// Check required parameters
if(!isset($_GET['id'], $_GET['action'])) {
    header("Location: view_advance_requests.php");
    exit();
}

$id = (int)$_GET['id'];
$action = strtolower($_GET['action']); // "approve" or "decline"
$reason = $_GET['reason'] ?? '';       // HR reason if rejected

// Validate action
if(!in_array($action, ['approve', 'decline'])) {
    header("Location: view_advance_requests.php");
    exit();
}

// Fetch the record first
$get = $conn->prepare("SELECT status FROM advance_payments WHERE id = ?");
$get->bind_param("i", $id);
$get->execute();
$result = $get->get_result();
$row = $result->fetch_assoc();
$get->close();

if(!$row) {
    header("Location: view_advance_requests.php?error=notfound");
    exit();
}

// Current date
$today = date('Y-m-d');

// Auto-reject if expired

// Process action
if($action === 'approve') {
    // Approve request
    $stmt = $conn->prepare("UPDATE advance_payments SET status = 'Approved' WHERE id = ?");
    $stmt->bind_param("i", $id);

} else { // decline → now treated as Rejected
    // Decline/Reject request requires HR reason
    if(empty(trim($reason))) {
        header("Location: view_advance_requests.php?error=noreason");
        exit();
    }

    // Save HR reason and status as 'Rejected'
    $stmt = $conn->prepare("UPDATE advance_payments SET status = 'Rejected', hr_reason = ? WHERE id = ?");
    $stmt->bind_param("si", $reason, $id);
}

// Execute update
$stmt->execute();
$stmt->close();

// Redirect back
header("Location: view_advance_requests.php");
exit();
?>