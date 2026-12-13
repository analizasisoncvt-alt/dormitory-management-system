<?php
// config.php - Core PHP Database Connection using MySQLi
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "dorm_db";

// Establish connection to the MySQL database
$conn = new mysqli($host, $user, $pass, $dbname);

// Check for database connection errors
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>