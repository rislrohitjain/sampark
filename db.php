<?php
$host = "127.0.0.1";
$user = "admin";
$pass = "Admin@123";
$dbname = "sampark";

$conn = new mysqli($host, $user, $pass, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>