<?php
session_start();
include 'config.php';

if (!isset($_SESSION['employee_id'])) {
    header("Location: login.php");
    exit();
}

$employee_id = $_SESSION['employee_id'];

if (!isset($_GET['leave_id'])) {
    die("Leave ID not specified.");
}

$leave_id = intval($_GET['leave_id']);

// Fetch leave details
$stmt = $conn->prepare("SELECT * FROM leave_requests WHERE leave_id = ? AND employee_id = ?");
$stmt->bind_param("ii", $leave_id, $employee_id);
$stmt->execute();
$result = $stmt->get_result();
$leave = $result->fetch_assoc();
$stmt->close();

if (!$leave) {
    die("Leave request not found.");
}

if ($leave['status'] != 'pending') {
    die("You cannot edit this leave request as it has been " . $leave['status'] . ".");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $leave_type = $_POST['leave_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = $_POST['reason'];

    $attachment = $leave['attachment']; // keep old attachment if no new file

    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
        $upload_dir = 'uploads/leave_attachments/';
        $filename = time() . '_' . basename($_FILES['attachment']['name']);
        $target_file = $upload_dir . $filename;

        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target_file)) {
            if (!empty($leave['attachment']) && file_exists($upload_dir . $leave['attachment'])) {
                unlink($upload_dir . $leave['attachment']); // remove old file
            }
            $attachment = $filename;
        } else {
            $error = "Failed to upload new attachment.";
        }
    }

    // Fix: attachment is string, not integer
    $stmt = $conn->prepare("UPDATE leave_requests 
                            SET leave_type = ?, start_date = ?, end_date = ?, reason = ?, attachment = ? 
                            WHERE leave_id = ? AND employee_id = ?");
    $stmt->bind_param("ssssssi", $leave_type, $start_date, $end_date, $reason, $attachment, $leave_id, $employee_id);

    if ($stmt->execute()) {
        header("Location: leave_status.php");
        exit();
    } else {
        $error = "Failed to update leave request.";
    }
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Leave Request</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h3>Edit Leave Request</h3>
    <?php if (!empty($error)) echo '<div class="alert alert-danger">' . $error . '</div>'; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label>Leave Type</label>
            <input type="text" name="leave_type" class="form-control" value="<?php echo htmlspecialchars($leave['leave_type']); ?>" required>
        </div>
        <div class="mb-3">
            <label>Start Date</label>
            <input type="date" name="start_date" class="form-control" value="<?php echo $leave['start_date']; ?>" required>
        </div>
        <div class="mb-3">
            <label>End Date</label>
            <input type="date" name="end_date" class="form-control" value="<?php echo $leave['end_date']; ?>" required>
        </div>
        <div class="mb-3">
            <label>Reason</label>
            <textarea name="reason" class="form-control" required><?php echo htmlspecialchars($leave['reason']); ?></textarea>
        </div>
        <div class="mb-3">
            <label>Attachment</label>
            <?php if (!empty($leave['attachment'])): ?>
                <p>Current: <a href="uploads/leave_attachments/<?php echo $leave['attachment']; ?>" target="_blank"><?php echo $leave['attachment']; ?></a></p>
            <?php endif; ?>
            <input type="file" name="attachment" class="form-control">
        </div>
        <button class="btn btn-primary">Update Leave</button>
        <a href="leave_status.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>
