<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Review Deductions | HR Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    /* GENERAL */
    body {
      background: linear-gradient(135deg, #e9eef5, #dce3ee);
      font-family: "Segoe UI", sans-serif;
      min-height: 100vh;
      color: #2c2c2c;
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

    .sidebar a:hover, .sidebar a.active {
      background: rgba(255,255,255,0.12);
      color: #ffffff;
      transform: translateX(5px);
    }

    .sidebar h6 {
      color: #6c757d;
      font-size: 13px;
      margin-top: 15px;
      text-transform: uppercase;
    }

    .submenu {
      padding-left: 10px;
    }

    /* MAIN CONTENT */
    .main-content {
      margin-left: 260px;
      padding: 35px;
    }

    .page-title {
      font-size: 27px;
      font-weight: 700;
      margin-bottom: 25px;
    }

    /* CARD */
    .card {
      background: rgba(255,255,255,0.65);
      backdrop-filter: blur(10px);
      padding: 22px;
      border-radius: 15px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.07);
      border: 1px solid rgba(255,255,255,0.6);
      margin-bottom: 25px;
    }

    /* TABLE */
    .table thead {
      background: #212529;
      color: white;
    }

    .table tbody tr:nth-child(even) {
      background: #f7f9fc;
    }

    .table tbody tr:hover {
      background: #edf1f6;
      transition: 0.2s ease;
    }

    /* BUTTONS */
    .btn-primary {
      background: #345d9d !important;
      border-color: #345d9d !important;
    }
    .btn-primary:hover {
      background: #2b4e83 !important;
    }

    .btn-secondary {
      background-color: #6c757d !important;
      border-color: #6c757d !important;
    }
    .btn-secondary:hover {
      background-color: #5a6268 !important;
    }

    .btn-success {
      background-color: #4CAF50 !important;
      border-color: #4CAF50 !important;
    }
    .btn-success:hover {
      background-color: #45a049 !important;
    }
  </style>
</head>
<body>
<div class="container-fluid">
  <div class="row">
    <!-- Sidebar -->
    <div class="sidebar">
      <h4>HR Panel</h4>

      <a href="hr_dashboard.php">🏠 Dashboard</a>

      <a data-bs-toggle="collapse" href="#leaveMenu" role="button">📄 Leave Management</a>
      <div class="collapse submenu" id="leaveMenu">
        <a href="view_leave_requests.php">📋 View Leave Requests</a>
        <a href="verify_leave.php">✅ Verify / Forward to Admin</a>
      </div>

      <a data-bs-toggle="collapse" href="#payrollMenu" role="button">💰 Payroll</a>
      <div class="collapse submenu" id="payrollMenu">
        <a href="compute_rates.php">🧮 Compute Daily Rates</a>
        <a href="review_deductions.php" class="active">⚖️ Review Deductions</a>
        <a href="submit_payroll.php">📤 Submit Payroll to Admin</a>
      </div>

      <a data-bs-toggle="collapse" href="#employeesMenu" role="button">👥 Employees</a>
      <div class="collapse submenu" id="employeesMenu">
        <a href="employee_list.php">👀 Employee List</a>
        <a href="add_employee.php">➕ Add Employee</a>
        <a href="image_capture.php">📸 View Images</a> 
      </div>

      <hr class="text-secondary">
      <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">
        🚪 Logout
      </a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
      <h2 class="page-title">⚖️ Review Deductions</h2>

      <!-- Employee Details (Pre-filled from Compute Daily Rates) -->
      <div class="card">
        <h5>Employee Details</h5>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Employee ID</label>
            <input type="text" class="form-control" id="employeeId" readonly>
          </div>
          <div class="col-md-4">
            <label class="form-label">Employee Name</label>
            <input type="text" class="form-control" id="employeeName" readonly>
          </div>
          <div class="col-md-4">
            <label class="form-label">Daily Rate (PHP)</label>
            <input type="text" class="form-control" id="dailyRate" readonly>
          </div>
        </div>
      </div>

      <!-- Deductions Form -->
      <div class="card">
        <h5>Calculate Deductions</h5>
        <form id="deductionsForm">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Absences (Days)</label>
              <input type="number" class="form-control" id="absences" placeholder="e.g., 2" value="0">
            </div>
            <div class="col-md-6">
              <label class="form-label">Late Minutes</label>
              <input type="number" class="form-control" id="lateMinutes" placeholder="e.g., 30" value="0">
            </div>
            <div class="col-md-6">
              <label class="form-label">Monthly Salary (for Gov't Deductions)</label>
              <input type="number" class="form-control" id="monthlySalary" placeholder="e.g., 25000" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Taxable Income (Optional)</label>
              <input type="number" class="form-control" id="taxableIncome" placeholder="e.g., 25000">
            </div>
          </div>
          <div class="mt-4">
            <button type="button" class="btn btn-primary" id="calculateBtn">🧮 Calculate Deductions</button>
            <button type="reset" class="btn btn-secondary">🔄 Reset</button>
          </div>
        </form>

        <!-- Deductions Breakdown -->
        <div id="deductionsResult" class="mt-4" style="display: none;">
          <h5>Deductions Breakdown</h5>
          <table class="table table-bordered">
            <thead class="table-dark">
              <tr>
                <th>Deduction Type</th>
                <th>Amount (PHP)</th>
              </tr>
            </thead>
            <tbody>
              <tr><td>Absences (Daily Rate x Days)</td><td id="absenceDeduction">0.00</td></tr>
              <tr><td>Late (Daily Rate / 8 hrs x Minutes)</td><td id="lateDeduction">0.00</td></tr>
              <tr><td>SSS (Employee Share)</td><td id="sssDeduction">0.00</td></tr>
              <tr><td>PhilHealth (Employee Share)</td><td id="philhealthDeduction">0.00</td></tr>
              <tr><td>Pag-IBIG (Employee Share)</td><td id="pagibigDeduction">0.00</td></tr>
              <tr><td>Withholding Tax</td><td id="taxDeduction">0.00</td></tr>
              <tr class="table-dark"><td><strong>Total Deductions</strong></td><td><strong id="totalDeduction">0.00</strong></td></tr>
            </tbody>
          </table>
          <button class="btn btn-success" id="submitBtn">📤 Submit to Admin</button>
        </div>
      </div>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Pre-fill from URL parameters (connected from Compute Daily Rates)
  const urlParams = new URLSearchParams(window.location.search);
  document.getElementById('employeeId').value = urlParams.get('id') || '';
  document.getElementById('employeeName').value = decodeURIComponent(urlParams.get('name') || '');
  document.getElementById('dailyRate').value = urlParams.get('dailyRate') || '';

  document.getElementById('calculateBtn').addEventListener('click', function() {
    const dailyRate = parseFloat(document.getElementById('dailyRate').value);
    const absences = parseInt(document.getElementById('absences').value) || 0;
    const lateMinutes = parseInt(document.getElementById('lateMinutes').value) || 0;
    const monthlySalary = parseFloat(document.getElementById('monthlySalary').value);
    const taxableIncome = parseFloat(document.getElementById('taxableIncome').value) || monthlySalary;

    if (isNaN(dailyRate) || isNaN(monthlySalary)) {
      alert('Please ensure Daily Rate and Monthly Salary are filled.');
      return;
    }

    // Calculations (Simplified Philippine Payroll)
    const absenceDeduction = dailyRate * absences;
    const lateDeduction = (dailyRate / 8) * (lateMinutes / 60); // Assuming 8-hour day
    const sssDeduction = monthlySalary * 0.045; // Employee share (approx.)
    const philhealthDeduction = monthlySalary * 0.03; // Employee share (approx.)
    const pagibigDeduction = monthlySalary * 0.02; // Employee share (approx.)
    const taxDeduction = taxableIncome * 0.15; // Simplified withholding tax
    const totalDeduction = absenceDeduction + lateDeduction + sssDeduction + philhealthDeduction + pagibigDeduction + taxDeduction;

    // Display results
    document.getElementById('absenceDeduction').textContent = absenceDeduction.toFixed(2);
    document.getElementById('lateDeduction').textContent = lateDeduction.toFixed(2);
    document.getElementById('sssDeduction').textContent = sssDeduction.toFixed(2);
    document.getElementById('philhealthDeduction').textContent = philhealthDeduction.toFixed(2);
    document.getElementById('pagibigDeduction').textContent = pagibigDeduction.toFixed(2);
    document.getElementById('taxDeduction').textContent = taxDeduction.toFixed(2);
    document.getElementById('totalDeduction').textContent = totalDeduction.toFixed(2);
    document.getElementById('deductionsResult').style.display = 'block';
  });

  document.getElementById('submitBtn').addEventListener('click', function() {
    alert('Deductions reviewed and submitted to Admin! (In a real app, this would save to database and notify admin.)');
    // Optional: Redirect back to Compute or Dashboard
    // window.location.href = 'compute_rates.php';
  });
</script>
</body>
</html>
