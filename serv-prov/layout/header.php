<?php
// serv-prov/layout/header.php
// Outputs the <head> block and opens <body><div class="app">.
// Requires: $meta['label'] to be set.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VERESC — <?= htmlspecialchars($meta['label']) ?> Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/dashboard.css">
</head>
<body>
<div class="app">
