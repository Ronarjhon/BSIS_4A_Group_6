<?php
// ==================== BACKEND LOGIC FOR LOGIN ====================

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

include 'config.php';

$errorMessage = '';

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['login'])) {
    $employee_id = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    // Admin login first
    if ($employee_id === 'Admin123' && $password === '@Admin_01') {
        $_SESSION['logged_in'] = true;
        $_SESSION['role'] = 'admin'; // Changed from 'user_type' to 'role' for consistency
        $_SESSION['full_name'] = 'Administrator';
        session_regenerate_id(true); // Regenerate session ID for security
        header("Location: admin_dashboard.php");
        exit();
    } 
    // HR login second
    elseif ($employee_id === 'HR123' && $password === '@hr_01') {
        $_SESSION['logged_in'] = true;
        $_SESSION['role'] = 'hr'; // Changed from 'user_type' to 'role'
        $_SESSION['full_name'] = 'HR Personnel';
        session_regenerate_id(true);
        header("Location: hr_dashboard.php");
        exit();
    } 
    
        elseif ($employee_id === 'Finance123' && $password === '@finance_01') {
        $_SESSION['logged_in'] = true;
        $_SESSION['role'] = 'finance'; // Changed from 'user_type' to 'role'
        $_SESSION['full_name'] = 'Finance Personnel';
        session_regenerate_id(true);
        header("Location: finance.php");
        exit();
    } 
    // New HRATT login (added as requested)
    elseif ($employee_id === 'HRATT123' && $password === '@hratt123') {
        $_SESSION['logged_in'] = true;
        $_SESSION['role'] = 'hratt'; // New role for this user
        $_SESSION['full_name'] = 'HR Attendance Personnel';
        session_regenerate_id(true);
        header("Location: time.php"); // Redirect to time.php as requested
        exit();
    }
    
    else {
        // Employee login
      // Employee login
$stmt = $conn->prepare("SELECT employee_id, full_name, position, password, must_change_password FROM employees WHERE employee_id = ? AND status = 'Active'");
if ($stmt === false) {
    die('Prepare failed: ' . htmlspecialchars($conn->error));
}
$stmt->bind_param("s", $employee_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $user = $result->fetch_assoc();

    // Check password using password_verify
    if (password_verify($password, $user['password'])) {
        $_SESSION['logged_in'] = true;
        $_SESSION['employee_id'] = $user['employee_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['position'] = $user['position'];
        $_SESSION['role'] = 'employee';
        session_regenerate_id(true);

        // Optional: Force password change
        if ($user['must_change_password'] == 1) {
            header("Location: employee_dashboard.php");
            exit();
        }

        header("Location: employee_dashboard.php");
        exit();
    } else {
        $errorMessage = "Invalid Employee ID or password.";
    }
} else {
    $errorMessage = "Invalid Employee ID or password.";
}
$stmt->close();

    }
}
// ================= SYSTEM USERS LOGIN =================
$stmt = $conn->prepare("SELECT employee_id, full_name, password, role FROM system_users WHERE employee_id = ?");
$stmt->bind_param("s", $employee_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {

    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password'])) {

        $_SESSION['logged_in'] = true;
        $_SESSION['employee_id'] = $user['employee_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];

        session_regenerate_id(true);

        // redirect based on role
        if ($user['role'] === 'admin') {
            header("Location: admin_dashboard.php");
        } elseif ($user['role'] === 'hr') {
            header("Location: hr_dashboard.php");
        } elseif ($user['role'] === 'finance') {
            header("Location: finance.php");
        } elseif ($user['role'] === 'hratt') {
            header("Location: time.php");
        }

        exit();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rebirth Login</title>
    <style>
        /* === Your original CSS preserved exactly as you had === */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            height: 100vh;
            background: linear-gradient(to bottom, #7a0a0a, #d11c1c);
        }

        .container {
            display: flex;
            width: 100%;
            height: 100%;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .left-section,
        .right-section {
            width: 50%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }

        .brand-logo {
            width: 60%;
            max-width: 450px;
        }

        .icon-logo {
            width: 120px;
            margin-bottom: 20px;
        }

        .divider {
            width: 2px;
            background: #ffffff55;
            height: 85%;
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
        }

        .login-card {
            background: #111;
            width: 380px;
            padding: 30px 25px;
            border-radius: 10px;
            text-align: center;
        }

        .login-card h2 {
            color: #fff;
            margin-bottom: 30px;
            font-size: 22px;
        }

        .input-group {
            position: relative;
            margin-bottom: 20px;
        }

        .input-group input {
            width: 100%;
            padding: 14px 12px;
            border-radius: 6px;
            border: none;
            background: #222;
            color: #fff;
            font-size: 15px;
        }

        .input-group input::placeholder {
            color: #aaa;
        }

        .eye-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 18px;
            color: #aaa;
        }

        .login-btn {
            width: 100%;
            padding: 14px;
            background: #c51616;
            color: #fff;
            font-size: 17px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        .login-btn:hover {
            background: #a41212;
        }

        .error-message {
            color: #ff6b6b;
            font-size: 14px;
            margin-bottom: 20px;
        }
        /* Home button (upper right, left of Login) */
.home-link {
  position: fixed;
  top: 20px;
  left: 30px;          /* para hindi matabunan ang Login */
  font-size: 1.2em;
  text-decoration: none;
  color: #fff;
  background: #007bff;   /* green for Home */
  padding: 10px 15px;
  border-radius: 5px;
  box-shadow: 0 2px 5px rgba(0,0,0,0.2);
  transition: background 0.3s, transform 0.2s;
  z-index: 10;
}

.home-link:hover {
  background: #0056b3;
  transform: scale(1.05);
}

    </style>
</head>
<body>
<a href="index.php" class="home-link">Home</a>
<div class="container">

    <div class="left-section">
        <img src="images/IMG_1570.jpg" alt="Rebirth Logo" class="brand-logo">
    </div>

    <div class="divider"></div>

    <div class="right-section">
        <img src="images/rebirth logo.png" alt="Icon Logo" class="icon-logo">

        <div class="login-card">
            <h2>LOGIN</h2>

            <?php if (!empty($errorMessage)): ?>
                <div class="error-message"><?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="input-group">
                    <input type="text" name="username" placeholder="Username" required>
                </div>

                <div class="input-group">
                    <input type="password" name="password" placeholder="Password" required>
                    <span class="eye-icon" onclick="togglePassword()">&#128065;</span>
                </div>

                <button type="submit" name="login" class="login-btn">LOGIN</button>
            </form>
        </div>
    </div>

</div>

<script>
    function togglePassword() {
        const passwordInput = document.querySelector('input[name="password"]');
        passwordInput.type = passwordInput.type === 'password' ? 'text' : 'password';
    }
</script>

</body>
</html>
