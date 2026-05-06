<?php
// view_images.php - Simple page to view captured attendance images
// Place this in the same directory as time.php

// Optional: Basic security - uncomment and set a password if needed
// if (!isset($_GET['pass']) || $_GET['pass'] !== 'your_secret_password') {
//     die('Access denied. Add ?pass=your_secret_password to the URL.');
// }

$imageDir = 'attendance_images/'; // Folder where images are saved

// Check if folder exists
if (!is_dir($imageDir)) {
    die('<p style="color: red;">Error: attendance_images/ folder does not exist. Please create it and ensure images are saving.</p>');
}

// Get list of PNG files, sorted by newest first (based on filename)
$images = glob($imageDir . '*.png');
usort($images, function($a, $b) {
    return strcmp($b, $a); // Reverse alphabetical (newest first, assuming timestamp in filename)
});

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Attendance Images</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; margin: 20px; }
        .image-list { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
        .image-item { border: 1px solid #ccc; padding: 10px; max-width: 200px; }
        .image-item img { max-width: 100%; height: auto; cursor: pointer; }
        .full-image { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); justify-content: center; align-items: center; z-index: 1000; }
        .full-image img { max-width: 90%; max-height: 90%; }
        .close-btn { position: absolute; top: 10px; right: 10px; color: white; font-size: 24px; cursor: pointer; }
    </style>
</head>
<body>
    <h1>Captured Attendance Images</h1>
    <p>Total images: <?php echo count($images); ?></p>

    <?php if (empty($images)): ?>
        <p>No images found. Ensure attendance is being recorded with image capture.</p>
    <?php else: ?>
        <div class="image-list">
            <?php foreach ($images as $image): ?>
                <div class="image-item">
                    <p><?php echo basename($image); ?></p>
                    <img src="<?php echo $image; ?>" alt="Attendance Image" onclick="showFullImage('<?php echo $image; ?>')">
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="full-image" id="fullImageModal" onclick="hideFullImage()">
        <span class="close-btn" onclick="hideFullImage()">&times;</span>
        <img id="fullImage" src="" alt="Full Image">
    </div>

    <script>
        function showFullImage(src) {
            document.getElementById('fullImage').src = src;
            document.getElementById('fullImageModal').style.display = 'flex';
        }
        function hideFullImage() {
            document.getElementById('fullImageModal').style.display = 'none';
        }
    </script>
</body>
</html>
