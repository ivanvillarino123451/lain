<?php
// ==============================
// DATABASE CONFIGURATION
// ==============================

// Database credentials
$host = "localhost";
$db_name = "mss";   // change to your database name
$username = "root";                 // default for XAMPP
$password = "";                     // default for XAMPP

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$db_name;charset=utf8mb4",
        $username,
        $password
    );

    // PDO error mode set to exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    // Stop the script if connection fails
    die("Database connection failed: " . $e->getMessage());
}
