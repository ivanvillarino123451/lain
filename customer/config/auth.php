<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$user_email      = $_SESSION['email']    ?? 'user@vesesc.com';
$user_name       = $_SESSION['fullname'] ?? explode('@', $user_email)[0];
$user_initials   = strtoupper(
    substr($user_name, 0, 1) .
    (strpos($user_name, ' ') ? substr($user_name, strpos($user_name, ' ') + 1, 1) : '')
);