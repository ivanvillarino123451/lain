<?php
// serv-prov/config/auth.php
// Guards all service-provider pages — include at the very top of every page.

session_start();
include(__DIR__ . "/../../config/db.php");

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: ../../auth/login.php");
    exit();
}

$role    = strtolower($_SESSION['role']);
$allowed = ['repair', 'garage', 'towing', 'mechanic'];

if (!in_array($role, $allowed)) {
    http_response_code(403);
    die("
        <p style='font-family:sans-serif;padding:40px;color:#c61f2d;'>
            <strong>Access Denied.</strong>
            Your role (<em>" . htmlspecialchars($role) . "</em>) cannot access this page.
            <a href='/vsms-updated/auth/login.php'>Back to login</a>.
        </p>
    ");
}
