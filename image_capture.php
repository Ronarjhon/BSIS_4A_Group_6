<?php
// view_images.php - View attendance images with date, time, and location

session_start();
include 'config.php'; // Make sure $conn is defined

$imageDir = 'attendance_images/'; // Folder where images are saved

// --- Handle Delete ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $fileToDelete = $_POST['delete'];
    $fullPath = $imageDir . basename($fileToDelete);
    if (file_exists($fullPath) && is_file($fullPath)) {
        unlink($fullPath);
        echo "<p style='color: green;'>Image deleted successfully.</p>";
    }
}

// --- Date Filter ---
$selectedDate = isset($_GET['date']) ? $_GET['date'] : null;

// --- Check folder ---
if (!is_dir($imageDir)) {
    die('<p style="color:red;">Error: attendance_images/ folder does not exist.</p>');
}

// --- Get Images (PNG, JPG, JPEG) ---
$images = glob($imageDir . '*.{png,jpg,jpeg}', GLOB_BRACE);
usort($images, function($a, $b) {
    return strcmp($b, $a); // Newest first
});

// --- Extract Date/Time from filename ---
function extractDateTime($filename) {
    $basename = pathinfo($filename, PATHINFO_FILENAME);
    // Match date_time pattern anywhere in the filename
    if (preg_match('/(\d{4}-\d{2}-\d{2})_(\d{2}-\d{2}-\d{2})/', $basename, $matches)) {
        return [
            'date' => $matches[1],
            'time' => str_replace('-', ':', $matches[2]) // convert HH-MM-SS to HH:MM:SS
        ];
    }
    return ['date' => null, 'time' => null];
}

// --- Filter by selected date ---
if ($selectedDate) {
    $images = array_filter($images, function($image) use ($selectedDate) {
        $dt = extractDateTime($image);
        return $dt['date'] === $selectedDate;
    });
}

// --- Automatic Deletion at 11 PM ---
$currentHour = (int) date('H');
if ($currentHour >= 23) {
    foreach ($images as $image) {
        if (file_exists($image)) {
            unlink($image);
        }
    }
    $images = [];
    echo "<p style='color: green;'>All images have been automatically deleted as it is after 11 PM.</p>";
}

// --- Group images per employee ---
$groupedImages = [];
foreach ($images as $image) {
    $dt = extractDateTime($image);
    $date = $dt['date'];
    $time = $dt['time'];

    // 🔹 Extract name from filename (ignore last 3 parts: date, time, unique id)
    $basename = basename($image);
    $filenameNoExt = pathinfo($basename, PATHINFO_FILENAME);
    $parts = explode('_', $filenameNoExt);
    $nameParts = array_slice($parts, 0, -3);
    $employeeFromFile = !empty($nameParts) ? implode(' ', $nameParts) : 'Unknown';

    // 🔹 Get location only from DB (if exists)
    $location = '';
    if ($date && $time) {
        $stmt = $conn->prepare("
            SELECT province, municipality, barangay
            FROM attendance
            WHERE name = ? AND date = ?
            LIMIT 1
        ");
        $stmt->bind_param("ss", $employeeFromFile, $date);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $parts = array_filter([$row['barangay'], $row['municipality'], $row['province']]);
            if ($parts) $location = implode(', ', $parts);
        }
        $stmt->close();
    }

    // 🔹 Use employeeFromFile for grouping
    $groupedImages[$employeeFromFile][] = [
        'image' => $image,
        'date' => $date,
        'time' => $time,
        'location' => $location
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Attendance Images</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #e9eef5, #dce3ee); color:#2c2c2c; margin:0; padding:0; min-height:100vh; }
.sidebar { width:240px; min-height:100vh; background:linear-gradient(180deg, #1b2330, #141a22); padding:25px 20px; position:fixed; box-shadow:3px 0 12px rgba(0,0,0,0.25); border-right:1px solid rgba(255,255,255,0.08); z-index:1000; }
.sidebar h4 { color:#fff; font-weight:700; margin-bottom:30px; }
.sidebar a { color:#cbd3df; display:block; padding:10px 14px; margin-bottom:10px; text-decoration:none; border-radius:6px; font-size:15px; transition: all 0.25s ease; }
.sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.12); color:#fff; transform: translateX(5px); }
main { margin-left:260px; padding:35px; }
.page-title { font-size:27px; font-weight:700; margin-bottom:25px; color:#2c2c2c; }
.container { max-width:1200px; margin:0 auto; background:rgba(255,255,255,0.75); border-radius:15px; box-shadow:0 6px 15px rgba(0,0,0,0.09); padding:30px; backdrop-filter: blur(8px); border:1px solid rgba(255,255,255,0.5); }
.filter-form { display:flex; justify-content:center; align-items:center; margin-bottom:30px; gap:15px; flex-wrap:wrap; }
.filter-form input[type="date"] { padding:10px 15px; border:2px solid #ccc; border-radius:8px; background:#fff; color:#2c2c2c; font-size:16px; }
.filter-form button { background:#345d9d; color:#fff; border:none; padding:10px 20px; border-radius:8px; cursor:pointer; font-weight:500; }
.filter-form a { color:#345d9d; text-decoration:none; font-weight:500; }
.image-list { display:grid; grid-template-columns:repeat(auto-fill, minmax(280px,1fr)); gap:20px; justify-items:center; }
.image-item { background:#fff; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.07); overflow:hidden; transition:transform 0.3s ease, box-shadow 0.3s ease; position:relative; border:1px solid rgba(255,255,255,0.6); }
.image-item:hover { transform:translateY(-5px); box-shadow:0 8px 25px rgba(0,0,0,0.09); }
.image-item img { width:100%; height:200px; object-fit:cover; cursor:pointer; transition: opacity 0.3s ease; }
.image-item img:hover { opacity:0.9; }
.image-item p { padding:15px; margin:0; font-size:14px; color:#2c2c2c; text-align:center; }
.delete-btn { background:#e53935; color:white; border:none; padding:8px 16px; border-radius:6px; cursor:pointer; font-weight:500; margin-top:10px; }
.delete-btn:hover { background:#c62828; transform:scale(1.05); }
.full-image { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.95); justify-content:center; align-items:center; z-index:1000; backdrop-filter:blur(5px); }
.full-image img { max-width:90%; max-height:90%; border-radius:10px; box-shadow:0 10px 40px rgba(0,0,0,0.7); }
.close-btn { position:absolute; top:20px; right:30px; color:white; font-size:40px; cursor:pointer; }
.no-images { text-align:center; color:#2c2c2c; font-size:18px; margin-top:50px; }
@media (max-width:768px) { main{margin-left:0;padding:20px;} .container{padding:20px;} .image-list{grid-template-columns:repeat(auto-fill,minmax(250px,1fr));} .filter-form{flex-direction:column;gap:10px;} .sidebar{display:none;} }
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
<a href="add_employee.php">➕ Add Employee</a>
<a href="image_capture.php" class="active">📸 View Images</a>
</div>
<hr class="text-secondary" />
<a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">🚪 Logout</a>
</nav>

<!-- MAIN -->
<main>
<div class="page-title">📸 View Attendance Images</div>
<div class="container">
<h1>📸 Captured Attendance Images</h1>

<!-- Date Filter -->
<form method="GET" class="filter-form">
<label for="date">📅 Filter by Date:</label>
<input type="date" id="date" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>">
<button type="submit">🔍 Filter</button>
<?php if ($selectedDate): ?>
<a href="?">❌ Clear Filter</a>
<?php endif; ?>
</form>

<div class="stats">
<p>Total images<?php if($selectedDate): ?> for <?php echo htmlspecialchars($selectedDate); ?><?php endif; ?>: <strong><?php echo count($images); ?></strong></p>
</div>

<?php if(empty($groupedImages)): ?>
<div class="no-images">
<p>😔 No images found<?php if($selectedDate): ?> for the selected date<?php endif; ?>.</p>
</div>
<?php else: ?>
<?php foreach($groupedImages as $employeeName => $empImages):
      $collapseId = 'emp_' . md5($employeeName);
?>
<!-- Employee Dropdown Button -->
<button class="btn btn-primary w-100 text-start mt-3 mb-2" data-bs-toggle="collapse" data-bs-target="#<?php echo $collapseId; ?>">
    👤 <?php echo htmlspecialchars($employeeName); ?> (<?php echo count($empImages); ?>)
</button>

<!-- Collapsible Image Grid -->
<div class="collapse" id="<?php echo $collapseId; ?>">
    <div class="image-list mt-2">
        <?php foreach($empImages as $img): ?>
        <div class="image-item">
            <img src="<?php echo $img['image']; ?>" alt="Attendance Image" onclick="showFullImage('<?php echo $img['image']; ?>')">
<p>
<strong>📅 Date:</strong> <?php echo $img['date'] ?? 'N/A'; ?><br>
<strong>🕒 Time:</strong> <?php echo $img['time'] ?? 'N/A'; ?><br>
<?php if($img['location']): ?>
<strong>📍 Location:</strong> <?php echo $img['location']; ?>
<?php endif; ?>
</p>
            <form method="POST" style="text-align:center;">
                <input type="hidden" name="delete" value="<?php echo basename($img['image']); ?>">
                <button type="submit" class="delete-btn" onclick="return confirm('Are you sure you want to delete this image?')">🗑️ Delete</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<div class="full-image" id="fullImageModal">
<span class="close-btn" onclick="hideFullImage()">&times;</span>
<img id="fullImage" src="" alt="Full Image" onclick="event.stopPropagation()">
</div>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const modal = document.getElementById("fullImageModal");

function showFullImage(src) {
    document.getElementById("fullImage").src = src;
    modal.style.display = "flex";
    document.body.style.overflow = "hidden";
}

function hideFullImage() {
    modal.style.display = "none";
    document.body.style.overflow = "auto";
}

modal.addEventListener("click", function(e){
    if(e.target === modal){
        hideFullImage();
    }
});
</script>
</body>
</html>