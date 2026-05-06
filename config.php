<?php
// Database connection settings
$servername = "localhost"; // XAMPP default
$username = "u319747620_company_db";        // XAMPP default username
$password = "Simplengpassword_01";            // XAMPP default password (usually empty)
$dbname = "u319747620_company_db";    // Your database name


$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
