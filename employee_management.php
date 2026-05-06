<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Employee | Admin Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      background-color: #f8f9fa;
    }
    .sidebar {
      height: 100vh;
      background-color: #343a40;
      color: white;
      padding-top: 20px;
      position: fixed;
      left: 0;
      top: 0;
      width: 250px;
    }
    .sidebar a {
      color: #adb5bd;
      text-decoration: none;
      display: block;
      padding: 10px 20px;
      border-radius: 5px;
    }
    .sidebar a:hover, .sidebar a.active {
      background-color: #495057;
      color: #fff;
    }
    .submenu {
      padding-left: 25px;
    }
    .main-content {
      margin-left: 260px;
      padding: 30px;
    }
    .form-container {
      max-width: 700px;
      margin: auto;
      background-color: #fff;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
      padding: 30px;
    }
  </style>
</head>

<body>
  <!-- Sidebar -->
  <nav class="sidebar">
    <h4 class="text-center mb-4">👑 Admin Dashboard</h4>

    <a href="admin_dashboard.html">🏠 Dashboard</a>
    <hr class="text-secondary">

    <a data-bs-toggle="collapse" href="#attendanceMenu" role="button">🕒 Attendance</a>
    <div class="collapse submenu" id="attendanceMenu">
      <a href="attendance_records.html">📄 Attendance Records</a>
    </div>

    <a data-bs-toggle="collapse" href="#leaveMenu" role="button">📝 Leave Requests</a>
    <div class="collapse submenu" id="leaveMenu">
      <a href="pending_leaves.html">⏳ Pending Approvals</a>
      <a href="approved_leaves.html">✅ Approved Leaves</a>
      <a href="rejected_leaves.html">❌ Rejected Leaves</a>
    </div>

    <a data-bs-toggle="collapse" href="#payrollMenu" role="button">💰 Payroll</a>
    <div class="collapse submenu" id="payrollMenu">
      <a href="generate_payroll.html">⚙️ Generate Payroll</a>
      <a href="payroll_history.html">📊 View Payroll History</a>
    </div>

    <a data-bs-toggle="collapse" href="#reportsMenu" role="button">📑 Reports</a>
    <div class="collapse submenu" id="reportsMenu">
      <a href="attendance_report.html">📅 Attendance Report</a>
      <a href="payroll_report.html">💵 Payroll Report</a>
    </div>
  </nav>

  <!-- Main Content -->
  <main class="main-content">
    <div class="form-container">
      <h2 class="text-center mb-4">👤 Add New Employee</h2>
      <form>
        <div class="mb-3">
          <label for="empName" class="form-label">Full Name</label>
          <input type="text" class="form-control" id="empName" placeholder="Enter employee name" required>
        </div>

        <div class="mb-3">
          <label for="empEmail" class="form-label">Email</label>
          <input type="email" class="form-control" id="empEmail" placeholder="Enter employee email" required>
        </div>

        <div class="mb-3">
          <label for="empPosition" class="form-label">Position</label>
          <input type="text" class="form-control" id="empPosition" placeholder="Enter job title" required>
        </div>

        <div class="mb-3">
          <label for="empDept" class="form-label">Department</label>
          <select class="form-select" id="empDept" required>
            <option value="">Select Department</option>
            <option>HR</option>
            <option>IT</option>
            <option>Finance</option>
            <option>Admin</option>
          </select>
        </div>

        <div class="mb-3">
          <label for="empSalary" class="form-label">Daily Rate</label>
          <input type="number" class="form-control" id="empSalary" placeholder="Enter daily rate" required>
        </div>

        <button type="submit" class="btn btn-primary w-100">Add Employee</button>
      </form>
    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
