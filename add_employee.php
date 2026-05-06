<?php
// ==================== BACKEND LOGIC ====================

// Show all errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include 'config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

function sendEmployeeEmail($email, $employee_id) {

    $mail = new PHPMailer(true);

    try {

$mail->isSMTP();
$mail->Host       = 'smtp.gmail.com';
$mail->SMTPAuth   = true;
$mail->Username   = 'ronarjhonedquila0@gmail.com';
$mail->Password   = 'xvzf itxc zhna hlgr';
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port       = 587;

        $mail->setFrom('ronarjhonedquila0@gmail.com', 'HR Department');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Your Employee Account Details';

$mail->Body = "
<div style='font-family: Arial, sans-serif; color: #333; line-height: 1.6;'>
    <h2 style='color: #2F5496;'>Welcome to Rebirth Malolos, $employee_id!</h2>
    <p>We are excited to have you join our team. Your employee account has been successfully created.</p>

    <table style='border-collapse: collapse; margin-top: 15px;'>
        <tr>
            <td style='padding: 5px 10px; font-weight: bold;'>Username:</td>
            <td style='padding: 5px 10px;'>$employee_id</td>
        </tr>
        <tr>
            <td style='padding: 5px 10px; font-weight: bold;'>Password:</td>
            <td style='padding: 5px 10px;'>Default01</td>
        </tr>
    </table>

    <p style='margin-top: 15px;'>Please <strong>log in</strong> using these credentials and change your password immediately for security purposes.</p>

    <p>Once again, welcome aboard! We look forward to working with you.</p>

    <p style='margin-top: 25px; color: #555;'>Best regards,<br>HR Department</p>
</div>
";

        $mail->send();

    } catch (Exception $e) {
        return false;
    }

    return true;
}
// Function to generate next Employee ID (e.g., EMP001, EMP002, etc.)
function generateEmployeeID($conn) {
    $result = $conn->query("SELECT MAX(CAST(SUBSTRING(employee_id, 4) AS UNSIGNED)) AS max_id FROM employees WHERE employee_id LIKE 'EMP%'");
    $row = $result->fetch_assoc();
    $next_id = ($row['max_id'] ?? 0) + 1;
    return 'EMP' . str_pad($next_id, 3, '0', STR_PAD_LEFT);
}

// Variables to hold messages
$successMessage = "";
$errorMessage   = "";

// Handle Single Add
// ===== Inside your singleAdd handling =====
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['singleAdd'])) {
    $employee_id = trim($_POST['employee_id'] ?? '');  
    $full_name = trim($_POST['full_name'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (empty($employee_id) || empty($full_name) || empty($position) || empty($email)) {
        $errorMessage = "❌ Error: Employee ID, Full Name, Position, and Email are required.";
    } else {
        // Check duplicates
        $stmt = $conn->prepare("SELECT employee_id FROM employees WHERE employee_id = ? OR email = ?");
        $stmt->bind_param("ss", $employee_id, $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errorMessage = "❌ Error: Employee ID or Email already exists.";
        } else {
            // Hash default password
            $defaultPassword = 'Default01';
            $hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO employees (employee_id, full_name, position, email, phone, password, must_change_password, status) 
                                    VALUES (?, ?, ?, ?, ?, ?, 1, 'Active')");
            $stmt->bind_param("ssssss", $employee_id, $full_name, $position, $email, $phone, $hashedPassword);

if ($stmt->execute()) {

    // SEND EMAIL TO EMPLOYEE
    sendEmployeeEmail($email, $employee_id);

    $successMessage = "Employee {$full_name} (ID: {$employee_id}) added successfully! Login details sent to email.";
}else {
                $errorMessage = "❌ Error: " . $stmt->error;
            }
        }
        $stmt->close();
    }
}


// Handle Bulk Upload
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['bulkUpload'])) {
    if (isset($_FILES['bulkFile']) && $_FILES['bulkFile']['error'] === 0) {
        $fileType = pathinfo($_FILES['bulkFile']['name'], PATHINFO_EXTENSION);
        if ($fileType !== 'csv') {
            $errorMessage = "⚠️ Please upload a valid CSV file.";
        } else {
            $file = fopen($_FILES['bulkFile']['tmp_name'], "r");
            $rowCount = 0;
            $errors = [];

            // Skip header row (assume first row is headers: employee_id,full_name,position,email,phone)
            fgetcsv($file);

            $stmt = $conn->prepare("INSERT INTO employees (employee_id, full_name, position, email, phone, status) 
                                    VALUES (?, ?, ?, ?, ?, 'Active')");

            while (($data = fgetcsv($file, 1000, ",")) !== FALSE) {
                $employee_id = trim($data[0] ?? '');
                $full_name = trim($data[1] ?? '');
                $position = trim($data[2] ?? '');
                $email = trim($data[3] ?? '');
                $phone = trim($data[4] ?? '');

                // Validate required fields
                if (empty($employee_id) || empty($full_name) || empty($position) || empty($email)) {
                    $errors[] = "Row " . ($rowCount + 2) . ": Missing required fields (Employee ID, Full Name, Position, Email).";
                    continue;
                }

                // Check for duplicates
                $checkStmt = $conn->prepare("SELECT employee_id FROM employees WHERE employee_id = ? OR email = ?");
                $checkStmt->bind_param("ss", $employee_id, $email);
                $checkStmt->execute();
                $checkStmt->store_result();
                if ($checkStmt->num_rows > 0) {
                    $errors[] = "Row " . ($rowCount + 2) . ": Employee ID or Email already exists.";
                    $checkStmt->close();
                    continue;
                }
                $checkStmt->close();

                // Insert
                $stmt->bind_param("sssss", $employee_id, $full_name, $position, $email, $phone);
                if ($stmt->execute()) {
                    $rowCount++;
                } else {
                    $errors[] = "Row " . ($rowCount + 2) . ": Insert error - " . $stmt->error;
                }
            }
            fclose($file);
            $stmt->close();

            if (empty($errors)) {
                $successMessage = "Bulk upload successful! Inserted $rowCount employees (all set to Active).";
            } else {
                $errorMessage = "Bulk upload completed with errors. Inserted: $rowCount. Errors:<br>" . implode("<br>", $errors);
            }
        }
    } else {
        $errorMessage = "⚠️ Please select a valid CSV file.";
    }
}

// Generate next Employee ID for the form
$nextEmployeeID = generateEmployeeID($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Employee | HR Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" 
        rel="stylesheet" 
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" 
        crossorigin="anonymous">
  <style>
    /* GENERAL */
    body {
      min-height: 100vh;
      font-family: "Segoe UI", sans-serif;
      background: linear-gradient(135deg, #e9eef5, #dce3ee);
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
    .sidebar h4 { color: #ffffff; font-weight: 700; margin-bottom: 30px; }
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
    .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.12); color: #ffffff; transform: translateX(5px); }
    .submenu { padding-left: 15px; }

    /* MAIN */
    main { margin-left: 260px; padding: 35px; }
    .page-title { font-size: 27px; font-weight: 700; margin-bottom: 25px; }

    /* CARD */
    .card {
      background: rgba(255,255,255,0.65);
      backdrop-filter: blur(10px);
      padding: 25px;
      border-radius: 15px;
      box-shadow: 0 6px 15px rgba(0,0,0,0.09);
      border: 1px solid rgba(255,255,255,0.5);
      margin-bottom: 25px;
    }

    /* BUTTONS */
    .btn-dark { background-color: #1f2a36 !important; border-color: #1f2a36 !important; }
    .btn-dark:hover { background-color: #273544 !important; }
    .btn-primary { background: #345d9d !important; border-color: #345d9d !important; }
    .btn-primary:hover { background: #2b4e83 !important; }
  </style>
</head>
<body>

<!-- SIDEBAR -->
<nav class="sidebar">
  <h4>HR Panel</h4>

  <a href="hr_dashboard.php">🏠 Dashboard</a>

  <a data-bs-toggle="collapse" href="#leaveMenu">📄 Leave Management</a>
  <div class="collapse" id="leaveMenu">
    <a href="view_leave_requests.php">📋 View Leave Requests</a>
  </div>


  <a data-bs-toggle="collapse" href="#employeesMenu">👥 Employees</a>
  <div class="collapse" id="employeesMenu">
    <a href="employee_list.php">👀 Employee List</a>
    <a href="add_employee.php" class="active">➕ Add Employee</a>
    <a href="image_capture.php">📸 View Images</a> 
  </div>

  <hr class="text-secondary" />
    <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">
    🚪 Logout
</a>
</nav>

<!-- MAIN -->
<main>
  <div class="page-title">➕ Add Employee</div>

  <!-- Single Add Form -->
  <div class="card">
    <form method="POST" action="add_employee.php">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Employee ID</label>
          <input type="text" class="form-control" name="employee_id" value="<?= htmlspecialchars($nextEmployeeID) ?>" readonly required>
          <small class="text-muted">Auto-generated ID (e.g., EMP001). Cannot be edited.</small>
        </div>
        <div class="col-md-6">
          <label class="form-label">Full Name</label>
          <input type="text" class="form-control" name="full_name" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Position</label>
          <select class="form-control" name="position" required>
            <option value="">Select Position</option>
            <option value="Helper">Helper</option>
            <option value="Coater">Coater</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Email</label>
          <input type="email" class="form-control" name="email" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Phone</label>
          <input type="tel" class="form-control" name="phone">
        </div>
      </div>
      <div class="mt-4">
        <button type="submit" name="singleAdd" class="btn btn-primary">➕ Add Employee</button>
        <button type="reset" class="btn btn-secondary">🔄 Reset</button>
      </div>
    </form>
  </div>


  <!-- Success Modal -->
  <div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-success text-white">
          <h5 class="modal-title" id="successModalLabel">Success</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <?= htmlspecialchars($successMessage) ?>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Error Alert -->
  <?php if ($errorMessage): ?>
    <div class="alert alert-danger m-3"><?= $errorMessage ?></div>
  <?php endif; ?>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" 
          integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" 
          crossorigin="anonymous"></script>

  <?php if ($successMessage): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      var myModal = new bootstrap.Modal(document.getElementById('successModal'));
      myModal.show();
    });
  </script>
  <?php endif; ?>
</body>
</html>