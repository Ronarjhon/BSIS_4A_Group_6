<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <title>Finance</title>
    <style>
    body {
    background: linear-gradient(135deg, #e9eef5, #dce3ee);
    font-family: "Segoe UI", sans-serif;
    min-height: 100vh;
    color: #2c2c2c;
}
        .sidebar {
    width: 240px;
    min-height: 100vh;
    background: linear-gradient(180deg, #1b2330, #141a22);
    padding: 25px 20px;
    position: fixed;
    box-shadow: 3px 0 12px rgba(0,0,0,0.25);
    border-right: 1px solid rgba(255,255,255,0.08);
}

.sidebar h4 {
    color: #ffffff;
    font-weight: 700;
    margin-bottom: 30px;
}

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

.sidebar a:hover,
.sidebar a.active {
    background: rgba(255,255,255,0.12);
    color: #ffffff;
    transform: translateX(5px);
}
    </style>
</head>
<body>
    <nav class="sidebar">
    <h4>Finance Panel</h4>
     <a data-bs-toggle="collapse" href="#payrollMenu">💰 Payroll</a>
  <div class="collapse" id="payrollMenu">
    <a href="compute_payroll.php">🧮 Compute Payroll</a>
  </div>

    <hr class="text-secondary mx-3">
    <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">🚪 Logout</a>
</nav>
<main>
    
</main>
</body>
</html>