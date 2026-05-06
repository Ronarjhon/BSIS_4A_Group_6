<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// For POST requests, set JSON header and suppress HTML errors
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    // Suppress HTML error output for JSON responses
    ini_set('display_errors', 0);
}

include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'], $_POST['action'], $_POST['current_time'])) {
    $name = $_POST['name'];  // Employee name from QR
    $action = $_POST['action'];  // 'Time In' or 'Time Out'
    $date = date('Y-m-d');  // Server date
    $time = $_POST['current_time'];  // Use the time sent from JavaScript (client-side time)
    $currentTimestamp = strtotime($time);

// ⏰ Time limits
$timeInStart  = strtotime('07:50:00');
$timeOutMax   = strtotime('23:30:00');

// ❌ Restrict Time In before 7:50 AM
if ($action === 'Time In' && $currentTimestamp < $timeInStart) {
    echo json_encode([
        'success' => false,
        'message' => 'Time In is only allowed starting 7:50 AM'
    ]);
    exit;
}

// ❌ Restrict Time Out after 8:00 PM
if ($action === 'Time Out' && $currentTimestamp > $timeOutMax) {
    echo json_encode([
        'success' => false,
        'message' => 'Time Out is only allowed until 7:00 PM'
    ]);
    exit;
}

    $response = ['success' => false, 'message' => '', 'status' => ''];
    $province     = $_POST['province'] ?? '';
$municipality = $_POST['municipality'] ?? '';
$barangay     = $_POST['barangay'] ?? '';
// 🔹 Get hourly rate from HR settings
$rateResult = $conn->query("SELECT hourly_rate FROM system_settings LIMIT 1");
$rateRow = $rateResult->fetch_assoc();
$hourlyRate = $rateRow['hourly_rate'];


    try {
        // 🔥 VERIFY EMPLOYEE FIRST - Check if employee exists in database
        // Changed to SELECT full_name (assuming this column exists; adjust if needed)
        $empCheck = $conn->prepare("SELECT full_name FROM employees WHERE full_name = ?");
        if (!$empCheck) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $empCheck->bind_param("s", $name);
        $empCheck->execute();
        $empResult = $empCheck->get_result();

        if ($empResult->num_rows === 0) {
            $response['message'] = 'Unidentified Employee - Not found in database. Attendance not recorded.';
            echo json_encode($response);
            exit;
        }
        $empCheck->close();

        // 🔥 Check if attendance record exists for this employee for today
        $stmt = $conn->prepare("SELECT * FROM attendance WHERE name = ? AND date = ?");
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("ss", $name, $date);
        $stmt->execute();
        $result = $stmt->get_result();

        // 🔥 ADDITIONAL CHECK: Prevent Time Out without Time In from 4 PM onwards or for Halfday if no Time In
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc(); // ✅ fetch once

    // Time Out pre-check
    if ($action === 'Time Out') {
        if (empty($row['check_in_time']) && (strtotime($time) >= strtotime('16:00:00') || strtotime($time) < strtotime('14:00:00'))) {
            $response['message'] = 'Cannot time out without time in after 4 PM or before 2 PM for halfday.';
            echo json_encode($response);
            exit;
        }
    }

    // Now handle Time In / Time Out / Already Recorded
    if ($action === 'Time In' && empty($row['check_in_time'])) {

        if (strtotime($time) >= strtotime('13:00:00') && strtotime($time) <= strtotime('14:00:00')) {
            $status = 'Halfday';
        } elseif (strtotime($time) > strtotime('09:00:00')) {
            $status = 'Late';
        } else {
            $status = 'Present';
        }

        $stmt = $conn->prepare("UPDATE attendance SET check_in_time = ?, status = ? WHERE name = ? AND date = ?");
        $stmt->bind_param("ssss", $time, $status, $name, $date);

    } elseif ($action === 'Time Out' && empty($row['check_out_time'])) {

    $timeIn = $row['check_in_time'];

    // 🧮 compute hours worked
    $secondsWorked = strtotime("$date $time") - strtotime("$date $timeIn");
    $hoursWorked = round($secondsWorked / 3600, 2); // keep 2 decimals

    if ($hoursWorked <= 0) {
        throw new Exception("Invalid time-out detected.");
    }

    // 🧮 compute salary
$amount = round($hoursWorked * $hourlyRate, 2);

    // status logic (optional pero retained)
    if ($hoursWorked < 6) {
        $finalStatus = 'Halfday';
    } else {
        $finalStatus = stripos($row['status'], 'Late') !== false ? 'Late' : 'Present';
    }

    $stmt = $conn->prepare("
        UPDATE attendance 
        SET check_out_time = ?, status = ?, payroll_ready = 1, hours_worked = ?, daily_salary = ?
        WHERE name = ? AND date = ?
    ");
    $stmt->bind_param("ssddss", $time, $finalStatus, $hoursWorked, $amount, $name, $date);

    $status = $finalStatus;
}
else {
        $response['message'] = "Already recorded $action for today.";
        $status = $row['status']; // ✅ now Late is preserved
    }
}
 else {
            // No record for today — allow both Time In and Time Out
if ($action === 'Time In') {

    // 🔥 UNDERTIME RULE
    if (strtotime($time) >= strtotime('13:00:00') && strtotime($time) <= strtotime('14:00:00')) {
        $status = 'Halfday';
    }
    elseif (strtotime($time) > strtotime('09:00:00')) {
        $status = 'Late';
    }
    else {
        $status = 'Present';
    }

$stmt = $conn->prepare("INSERT INTO attendance (name, date, check_in_time, status, province, municipality, barangay) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssssss", $name, $date, $time, $status, $province, $municipality, $barangay);

}
 elseif ($action === 'Time Out') {
                // Modified status logic for Halfday: Allow Halfday if Time Out at or before 2 PM
                if (strtotime($time) <= strtotime('14:00:00')) {
                    $status = 'Halfday';
                } elseif (strtotime($time) > strtotime('17:01:00')) {
                    $status = 'Present (Overtime)';
                } else {
                    $status = 'Present';
                }
$stmt = $conn->prepare("INSERT INTO attendance (name, date, check_out_time, status, province, municipality, barangay) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssssss", $name, $date, $time, $status, $province, $municipality, $barangay);
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                $stmt->bind_param("ssss", $name, $date, $time, $status);
            }
        }

        if (isset($stmt) && $response['message'] === '') {
            if ($stmt->execute()) {
$response = [
    'success' => true,
    'message' => ucfirst($action) . ' saved successfully',
    'status' => $status,
    'hours' => $hoursWorked,
    'amount' => $amount
];

                // 🔹 CALCULATE PAYROLL AMOUNT
// 🔹 HOURLY PAYROLL LOGIC
$hourlyRate = 69;
$amount = 0;
$hoursWorked = 0;


// Determine amount based on status and time
if ($status === 'Halfday') {
    $amount = $halfdayRate;
} else {
    $amount = $dailyRate;
}

// Add to response JSON so JS can display it
$response['amount'] = $amount;

                
                // 🔥 IMAGE SAVING LOGIC (only if attendance was saved)
                if (isset($_POST['image_data']) && !empty($_POST['image_data'])) {
                    // 🔥 TIME CHECK: Only save images between 7 AM (07:00) and 5 PM (17:00)
                    $currentHour = (int) date('H');
                    if ($currentHour >= 0 && $currentHour < 20) {
                        $imageData = $_POST['image_data'];
                        if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $matches)) {
                            $imageType = $matches[1]; // e.g., 'png'
                            $imageData = substr($imageData, strpos($imageData, ',') + 1);
                            $decodedImage = base64_decode($imageData);
                            if ($decodedImage !== false) {
                                $uploadDir = 'attendance_images/';
                                if (!is_dir($uploadDir)) {
                                    mkdir($uploadDir, 0755, true);
                                }
                                // 🔥 USE REAL ATTENDANCE DATE AND TIME FOR FILENAME
                                $timeFormatted = str_replace(':', '-', $time); // Convert HH:MM:SS to HH-MM-SS
                                $uniqueId = uniqid();
$cleanName = preg_replace('/[^a-zA-Z0-9]/', '_', $name);
$filename = $cleanName . '_' . $date . '_' . $timeFormatted . '_' . $uniqueId . '.' . $imageType;
                                $filePath = $uploadDir . $filename;
                                if (file_put_contents($filePath, $decodedImage) !== false) {
                                    $response['image_saved'] = true;
                                    $response['image_filename'] = $filename;
                                } else {
                                    $response['image_error'] = 'Failed to save image file.';
                                }
                            } else {
                                $response['image_error'] = 'Invalid image data.';
                            }
                        } else {
                            $response['image_error'] = 'Invalid image format.';
                        }
                    } else {
                        $response['image_error'] = 'Image saving is only allowed between 7 AM and 5 PM.';
                    }
                }
            } else {
                $response['message'] = "Database error: " . $stmt->error;
            }
            $stmt->close();
        }

        echo json_encode($response);

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Server error: ' . $e->getMessage()
        ]);
    }

    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Employee Attendance via QR Code</title>
  <style>
  html, body {
  width: 100%;
  height: 100%;
  margin: 0;
  color:white;
}

    body {
      font-family: Arial, sans-serif;
      text-align: center;
      margin: 20px;
      position: relative; /* For positioning the logout link */
    }
    #timeDisplay {
      font-size: 2em;
      margin: 20px 0;
    }
#camera {
  display: block;
  width: 100%;
  max-width: 600px;
  border-radius: 12px;
}
    #attendanceLog {
      margin-top: 20px;
      text-align: left;
      max-width: 400px;
      margin-left: auto;
      margin-right: auto;
    }
    .log-entry {
      padding: 5px;
      border-bottom: 1px solid #eee;
    }
    #status {
      margin: 10px 0;
      font-weight: bold;
      color: darkred;
    }
    #cameraSelect {
      margin: 10px 0;
      padding: 5px;
    }
    .note {
      background: #f0f8ff;
      border: 1px solid #add8e6;
      border-radius: 8px;
      padding: 15px;
      margin: 20px auto;
      max-width: 400px;
      font-style: italic;
      color: #333;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .logout-link {
      position: absolute;
      top: 20px;
      right: 20px;
      font-size: 1.5em;
      text-decoration: none;
      color: #333;
      background: #f0f0f0;
      padding: 10px;
      border-radius: 5px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      transition: background 0.3s;
    }
    .logout-link:hover {
      background: #e0e0e0;
    }
    .status-badge {
      display: inline-block;
      padding: 5px 10px;
      border-radius: 5px;
      font-weight: bold;
      margin-left: 10px;
    }
    .status-present { background: green; color: white; }
    .status-late { background: orange; color: white; }
    .status-halfday { background: blue; color: white; } /* Blue for Halfday */
    .status-overtime { background: purple; color: white; }
    
 /* Move login link to upper right, like a nav item */
.login-link {
  position: fixed;       /* fixed so it stays on screen even when scrolling */
  top: 20px;
  right: 20px;           /* move from left to right */
  font-size: 1.2em;
  text-decoration: none;
  color: #fff;
  background: #007bff;
  padding: 10px 15px;
  border-radius: 5px;
  box-shadow: 0 2px 5px rgba(0,0,0,0.2);
  transition: background 0.3s, transform 0.2s;
  z-index: 10;           /* make sure it’s above background */
}

.login-link:hover {
  background: #0056b3;
  transform: scale(1.05);  /* subtle hover effect */
}


   /* Background Image */
body::before {
  content: "";
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background: linear-gradient(135deg, #ff9966, #ff5e62);
  z-index: -2;
}

/* Dark overlay */
body::after {
  content: "";
  position: fixed;   /* 🔥 IMPORTANT */
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background: rgba(0, 0, 0, 0.3);
  z-index: -1;
}
.manual-link {
  margin-top: 30px;
  font-size: 0.95em;
  color: #fff;
}

.manual-link a {
  color: #00c3ff;
  text-decoration: underline;
  font-weight: bold;
}

.manual-link a:hover {
  color: #66d9ff;
}

.camera-container {
  position: relative;
  display: inline-block;
  overflow: hidden; /* 🔥 para walang lalabas sa frame */
}

/* 🔲 QR Guide Box */
.qr-box {
  position: absolute;
  top: 10px;      /* 🔥 konting allowance */
  right: 10px;    /* 🔥 para hindi sumobra */
  width: 150px;   /* 🔥 bawasan para kasya */
  height: 150px;
  border: 3px dashed #00ffcc;
  border-radius: 10px;
  box-shadow: 0 0 15px rgba(0,255,200,0.5);
  pointer-events: none;
}
.camera-hint {
  margin-top: 10px;
  font-size: 0.9em;
  color: #fff;
  opacity: 0.8;
}
    }
  </style>
</head>
<body>
    <a href="login.php" class="login-link">Login</a>


  <h1>Employee Attendance via QR Code</h1>
  <div id="timeDisplay">Loading time...</div>

  <select id="cameraSelect"></select>
  <div id="status"></div>

<div class="camera-container">
  <video id="camera" autoplay playsinline></video>
  <div class="qr-box"></div>
</div>
  <canvas id="canvas" style="display:none;"></canvas>

  <div class="note">
    <strong>Note:</strong> Please stand in front of the camera and present your QR code within the green box.
  </div>

  <div id="attendanceLog">
    <h3>Attendance Log</h3>
    <div id="logEntries"></div>
  </div>
  <div id="locationText" style="margin:10px; font-style:italic; color:#fff;">Detecting location...</div>
  <div class="manual-link">
  Having trouble in attendance?
  <a href="manual_attendance.php">Go to manual</a>
</div>



  <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
  <script>
      let province = '';
let municipality = '';
let barangay = '';

function getLocation() {
  if (!navigator.geolocation) {
    document.getElementById('locationText').textContent = 'Geolocation not supported';
    return;
  }

  navigator.geolocation.getCurrentPosition(async pos => {
    const lat = pos.coords.latitude;
    const lon = pos.coords.longitude;

    try {
      const res = await fetch(
        `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}`,
        { headers: { 'User-Agent': 'AttendanceSystem/1.0' } }
      );
      const data = await res.json();
      const a = data.address || {};

      province     = a.state || '';
      municipality = a.city || a.town || a.municipality || '';
      barangay     = a.suburb || a.village || a.barangay || '';

      document.getElementById('locationText').innerHTML = `
        🏠 ${barangay}<br>
        🏙️ ${municipality}<br>
        🗺️ ${province}
      `;
    } catch (e) {
      document.getElementById('locationText').textContent = 'Unable to detect location';
    }
  }, () => {
    document.getElementById('locationText').textContent = 'Location permission denied';
  }, { enableHighAccuracy: true });
}

getLocation();

    const timeDisplay = document.getElementById('timeDisplay');
    const camera = document.getElementById('camera');
    const canvas = document.getElementById('canvas');
    const ctx = canvas.getContext('2d');
    const logEntries = document.getElementById('logEntries');
    const cameraSelect = document.getElementById('cameraSelect');
    const status = document.getElementById('status');

    let stream = null;

    function updateTime() {
      const now = new Date();
      const h = now.getHours().toString().padStart(2, '0');
      const m = now.getMinutes().toString().padStart(2, '0');
      const s = now.getSeconds().toString().padStart(2, '0');
      timeDisplay.textContent = `${h}:${m}:${s}`;
    }
    setInterval(updateTime, 1000);
    updateTime();

    async function startCamera(deviceId) {
      if (stream) {
        stream.getTracks().forEach(track => track.stop());
      }
      try {
        stream = await navigator.mediaDevices.getUserMedia({
          video: deviceId ? { deviceId: { exact: deviceId } } : { facingMode: 'environment' }
        });
        camera.srcObject = stream;
        camera.play();
        status.textContent = "✅ Camera started successfully";
        requestAnimationFrame(scanQRCode);
      } catch (err) {
        console.error("Camera error:", err);
        status.textContent = "❌ Unable to access camera: " + err.message;
      }
    }

    function scanQRCode() {
      if (!camera.videoWidth) {
        requestAnimationFrame(scanQRCode);
        return;
      }
      canvas.width = camera.videoWidth;
      canvas.height = camera.videoHeight;
      ctx.drawImage(camera, 0, 0, canvas.width, canvas.height);
      function scanQRCode() {
  if (!camera.videoWidth) {
    requestAnimationFrame(scanQRCode);
    return;
  }

  canvas.width = camera.videoWidth;
  canvas.height = camera.videoHeight;
  ctx.drawImage(camera, 0, 0, canvas.width, canvas.height);

  // 🔥 DEFINE QR BOX AREA (same as CSS)
const boxSize = 150;
const offset = 10;

const x = canvas.width - boxSize - offset;
const y = offset;                // 🔥 exact top

  // 🔥 CROP ONLY QR AREA
  const imageData = ctx.getImageData(x, y, boxSize, boxSize);

  const code = jsQR(imageData.data, boxSize, boxSize);

  // 🔥 OPTIONAL: DRAW DEBUG BOX (para makita mo sa canvas)
  ctx.strokeStyle = "lime";
  ctx.lineWidth = 3;
  ctx.strokeRect(x, y, boxSize, boxSize);

  if (code) {
    handleQRCode(code.data);
    setTimeout(() => requestAnimationFrame(scanQRCode), 3000);
  } else {
    requestAnimationFrame(scanQRCode);
  }
}
      const code = jsQR(imageData.data, imageData.width, imageData.height);

      if (code) {
        handleQRCode(code.data);
        setTimeout(() => requestAnimationFrame(scanQRCode), 3000);
      } else {
        requestAnimationFrame(scanQRCode);
      }
    }

    function handleQRCode(data) {
      const now = new Date();
      const hour = now.getHours();
      const action = hour < 14 ? 'Time In' : 'Time Out';  // Adjusted: Time In before 1 PM, Time Out after
      const timestamp = now.toLocaleString();
      const employee = data || 'Unknown Employee';

      // Get the current time from the display (e.g., "13:30:58")
      const currentTime = timeDisplay.textContent;

      // 🔥 CAPTURE IMAGE: Convert the current canvas frame to base64
      const imageDataUrl = canvas.toDataURL('image/png'); // PNG format

      console.log('Sending AJAX request:', { name: employee, action, current_time: currentTime, image_data: imageDataUrl.substring(0, 50) + '...' });

fetch('index.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
  body: `name=${encodeURIComponent(employee)}&action=${encodeURIComponent(action)}&current_time=${encodeURIComponent(currentTime)}&image_data=${encodeURIComponent(imageDataUrl)}&province=${encodeURIComponent(province)}&municipality=${encodeURIComponent(municipality)}&barangay=${encodeURIComponent(barangay)}`
})

        .then(response => response.json())
        .then(data => {
          console.log('Response data:', data);
          if (data.success) {
const logEntry = document.createElement('div');
logEntry.className = 'log-entry';
logEntry.textContent = `${timestamp} - ${employee}: ${action}`;
logEntries.appendChild(logEntry);

// 🔥 AUTO REMOVE AFTER 3 SECONDS (DATA PRIVACY)
setTimeout(() => {
  logEntry.remove();
}, 3000);

            
            // Display status with color - prioritize Halfday if applicable
            let statusClass = 'status-present';
            let displayStatus = data.status || 'Present';
            if (data.status && data.status.includes('Halfday')) {
              statusClass = 'status-halfday';
              displayStatus = 'Halfday';
            } else if (data.status && data.status.includes('Late')) {
              statusClass = 'status-late';
              displayStatus = 'Late';
            } else if (data.status && data.status.includes('Overtime')) {
              statusClass = 'status-overtime';
              displayStatus = 'Present (Overtime)';
            }
            
            status.innerHTML = `${employee} has ${action.toLowerCase()} at ${timestamp} <span class="status-badge ${statusClass}">${displayStatus}</span>`;
            status.style.color = "green";
            // 💰 SHOW SALARY AFTER TIME OUT
if (data.amount && data.hours) {
  status.innerHTML += `<br>💰 Salary Today: ₱${data.amount} (${data.hours} hrs)`;
}

          } else {
            status.textContent = '❌ ' + data.message;
            status.style.color = "red";
          }
        })
        .catch(err => {
          console.error('Error saving attendance:', err);
          status.textContent = '❌ Error saving to database: ' + err.message;
          status.style.color = "red";
        });
    }

    async function loadCameras() {
      try {
        const devices = await navigator.mediaDevices.enumerateDevices();
        const videoDevices = devices.filter(d => d.kind === 'videoinput');

        cameraSelect.innerHTML = '';
        videoDevices.forEach((device, index) => {
          const option = document.createElement('option');
          option.value = device.deviceId;
          option.text = device.label || `Camera ${index + 1}`;
          cameraSelect.appendChild(option);
        });

        if (videoDevices.length > 0) { 
          startCamera(videoDevices[0].deviceId);
        } else {
          status.textContent = '❌ No cameras detected.';
        }
      } catch (err) {
        console.error('Error loading cameras:', err);
        status.textContent = '❌ Could not load camera list.';
      }
    }

    cameraSelect.addEventListener('change', () => {
      startCamera(cameraSelect.value);
    });

    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
      loadCameras();
    } else {
      status.textContent = '❌ Camera API not supported in this browser.';
    }
  </script>
</body>
</html>
 