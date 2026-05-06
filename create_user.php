<?php
session_start();
include 'config.php';

$errorMessage = "";
$successMessage = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $employee_id = strtolower(trim($_POST['employee_id']));
    $full_name   = trim($_POST['full_name']);
    $role        = strtolower($_POST['role']);
    $password_input = $_POST['password'];

    // validation
    if (empty($employee_id) || empty($full_name) || empty($role) || empty($password_input)) {
        $errorMessage = "Please fill all fields.";
    } else {

        // hash password
        $password = password_hash($password_input, PASSWORD_DEFAULT);

        // check duplicate employee_id
        $check = $conn->prepare("SELECT id FROM system_users WHERE employee_id = ?");
        $check->bind_param("s", $employee_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $errorMessage = "Employee ID already exists.";
        } else {

            $stmt = $conn->prepare("
                INSERT INTO system_users (employee_id, full_name, password, role)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->bind_param("ssss", $employee_id, $full_name, $password, $role);

            if ($stmt->execute()) {
                $successMessage = "System account created successfully!";
            } else {
                $errorMessage = "Error: " . $stmt->error;
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create System Account</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">
    <h2>➕ Create System Account</h2>

    <?php if ($errorMessage): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
    <?php endif; ?>

    <?php if ($successMessage): ?>
        <div class="alert alert-success"><?= htmlspecialchars($successMessage) ?></div>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">
            <label>Employee ID</label>
            <input type="text" name="employee_id" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Full Name</label>
            <input type="text" name="full_name" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Role</label>
            <select name="role" class="form-select" required>
                <option value="">-- Select Role --</option>
                <option value="admin">Admin</option>
                <option value="hr">HR</option>
                <option value="finance">Finance</option>
                <option value="hratt">HR Attendance</option>
            </select>
        </div>

        <div class="mb-3">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-success">Create Account</button>
        <a href="employee_lists.php" class="btn btn-secondary">Back</a>

    </form>
</div>

</body>
</html>

<?php $conn->close(); ?>