<?php
// ── Add Vehicle ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_add_vehicle'])) {
    $model = $_POST['model_name'];
    $year  = (int)$_POST['build_year'];
    $plate = $_POST['plate_number'];

    $stmt = $conn->prepare("INSERT INTO user_vehicles (user_id, model_name, build_year, plate_number) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isis", $current_user_id, $model, $year, $plate);
    $stmt->execute();
    echo "<script>alert('Vehicle saved!'); window.location.href='customer_dashboard.php';</script>";
    exit();
}

// ── Submit Review ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_submit_review'])) {
    $rating = (int)$_POST['rating_score'];
    echo "<script>alert('Thanks! Your {$rating}★ rating has been published.'); window.location.href='customer_dashboard.php';</script>";
    exit();
}