<?php
// Include database connection (assuming config.php has $conn)
include 'config.php';

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid employee ID.");
}

$employee_id = $_GET['id'];

// Fetch employee data
$stmt = $conn->prepare("SELECT employee_id, full_name, position, email, phone, status FROM employees WHERE employee_id = ?");
$stmt->bind_param("s", $employee_id);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();

if (!$employee) {
    die("Employee not found.");
}
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $_POST['full_name'];
    $position = $employee['position']; // fixed, hindi mababago
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $status = $_POST['status'];
    // Add more fields as needed

    // Update the employee
    $update_stmt = $conn->prepare("UPDATE employees SET full_name = ?, position = ?, email = ?, phone = ?, status = ? WHERE employee_id = ?");
    $update_stmt->bind_param("ssssss", $full_name, $position, $email, $phone, $status, $employee_id);
    if ($update_stmt->execute()) {
        // Redirect back to employee_list.php after update
        header("Location: employee_list.php");
        exit;
    } else {
        $errorMessage = "Error updating employee: " . $update_stmt->error;
    }
    $update_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Employee</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Edit Employee</h2>
        <?php if (isset($errorMessage)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label for="full_name" class="form-label">Full Name</label>
                <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($employee['full_name']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="position" class="form-label">Position</label>
                <input type="text" class="form-control" id="position" value="<?= htmlspecialchars($employee['position']); ?>" readonly>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($employee['email']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="phone" class="form-label">Phone</label>
                <input type="text" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($employee['phone']); ?>">
            </div>
            <div class="mb-3">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status" required>
                    <option value="Active" <?php echo ($employee['status'] === 'Active') ? 'selected' : ''; ?>>Active</option>
                    <option value="Inactive" <?php echo ($employee['status'] === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                    <option value="On Leave" <?php echo ($employee['status'] === 'On Leave') ? 'selected' : ''; ?>>On Leave</option>
                </select>
            </div>
            <!-- Add more fields here if needed -->
            <button type="submit" class="btn btn-success">Update Employee</button>
            <a href="employee_list.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</body>
</html>
<?php
$conn->close();
?>