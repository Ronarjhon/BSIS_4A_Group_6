<?php
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve_id'])) {
        $leave_id = $_POST['approve_id'];
        $stmt = $conn->prepare("UPDATE leave_requests SET status='Forwarded to Admin', hr_approval_status='approved', hr_approved_by='HR', hr_approved_date=NOW() WHERE leave_id=?");
        $stmt->bind_param("i", $leave_id);
        $stmt->execute();
        $stmt->close();
        echo "success";
        exit;
    }

    if (isset($_POST['reject_id'])) {
        $leave_id = $_POST['reject_id'];
        $stmt = $conn->prepare("UPDATE leave_requests SET status='Rejected', hr_approval_status='rejected', hr_approved_by='HR', hr_approved_date=NOW() WHERE leave_id=?");
        $stmt->bind_param("i", $leave_id);
        $stmt->execute();
        $stmt->close();
        echo "success";
        exit;
    }

    if (isset($_POST['approve_selected'])) {
        $ids = $_POST['ids'];
        $in = implode(',', array_map('intval', $ids));
        $conn->query("UPDATE leave_requests SET status='Forwarded to Admin', hr_approval_status='approved', hr_approved_by='HR', hr_approved_date=NOW() WHERE leave_id IN ($in)");
        echo "success";
        exit;
    }

    if (isset($_POST['reject_selected'])) {
        $ids = $_POST['ids'];
        $in = implode(',', array_map('intval', $ids));
        $conn->query("UPDATE leave_requests SET status='Rejected', hr_approval_status='rejected', hr_approved_by='HR', hr_approved_date=NOW() WHERE leave_id IN ($in)");
        echo "success";
        exit;
    }
}
?>
