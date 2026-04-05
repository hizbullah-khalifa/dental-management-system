<?php
// ============================================================
// Zeeshan Dental Clinic - Database Configuration
// ============================================================

$host = "localhost";
$user = "root";
$pass = "";
$db   = "dental_db";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}
?>
