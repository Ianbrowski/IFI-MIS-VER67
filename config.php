<?php
$host = "127.0.0.1:3307";
$user = "root";
$pass = "";
$db   = "cathedral_system";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Only safe migration: extend events.status ENUM to include Completed/Cancelled
// All other tables match the SQL dump exactly — no ALTER needed
$conn->query("ALTER TABLE events MODIFY COLUMN status ENUM('Pending','Confirmed','Completed','Cancelled') DEFAULT 'Pending'");
?>
