<?php
// layout/header.php
// Requires: $user_name, $user_initials, $current_page (string matching nav key)
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VERESC — <?= htmlspecialchars(ucfirst($page_title ?? 'Dashboard')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<!-- ── Header ── -->
<header>
    <div class="header-left">
        <a href="vehicles.php" class="logo">
            <div class="logo-icon"><i class="fa-solid fa-bolt"></i></div>
            VERESC
        </a>
    </div>
    <div class="header-center">
        <div class="search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" id="global-search" placeholder="Search by business name..."
                   oninput="window.location.href='search.php?q='+this.value" autocomplete="off">
        </div>
    </div>
    <div class="header-right">
        <a href="chat.php" class="hdr-btn"><i class="fa-solid fa-comment"></i></a>
        <div class="avatar"><?= htmlspecialchars($user_initials ?: 'U') ?></div>
    </div>
</header>

<!-- ── Shell ── -->
<div class="shell">

<aside class="sidebar">
    <div class="sidebar-user">
        <div class="su-avatar"><?= htmlspecialchars($user_initials ?: 'U') ?></div>
        <div class="su-info">
            <div class="su-name"><?= htmlspecialchars(ucwords($user_name)) ?></div>
            <div class="su-role">Vehicle Owner</div>
        </div>
    </div>

    <?php
    $nav = [
        'Dashboard' => [
            ['key' => 'marketplace',  'icon' => 'fa-car',             'label' => 'Marketplace',     'href' => 'marketplace.php'],
            ['key' => 'Repair History', 'icon' => 'fa-heart',           'label' => 'Repair History', 'href' => 'repairhistory.php'],
        ],
        'Discover' => [
            ['key' => 'nearby',   'icon' => 'fa-map-pin',          'label' => 'Nearby Providers','href' => 'nearby.php'],
            ['key' => 'compare',  'icon' => 'fa-scale-balanced',   'label' => 'Compare Rates',   'href' => 'compare.php'],
        ],
        'Services' => [
            ['key' => 'book',      'icon' => 'fa-calendar-plus',       'label' => 'Book Appointment',  'href' => 'book.php'],
            ['key' => 'emergency', 'icon' => 'fa-triangle-exclamation','label' => 'Emergency Request', 'href' => 'emergency.php'],
            ['key' => 'track',     'icon' => 'fa-satellite-dish',      'label' => 'Live Tracking',     'href' => 'track.php'],
            ['key' => 'chat',      'icon' => 'fa-comments',            'label' => 'Messages',          'href' => 'chat.php'],
        ],
        'Billing' => [
            ['key' => 'payments', 'icon' => 'fa-credit-card',       'label' => 'Payments',       'href' => 'payments.php'],
            ['key' => 'history',  'icon' => 'fa-clock-rotate-left', 'label' => 'Booking History','href' => 'history.php'],
            ['key' => 'reviews',  'icon' => 'fa-star',              'label' => 'Leave a Review', 'href' => 'reviews.php'],
        ],
    ];

    foreach ($nav as $group => $items): ?>
    <div class="nav-group">
        <div class="nav-label"><?= $group ?></div>
        <?php foreach ($items as $item): ?>
        <a href="<?= $item['href'] ?>" class="nav-item <?= ($current_page === $item['key']) ? 'active' : '' ?>">
            <i class="fa-solid <?= $item['icon'] ?>"></i> <?= $item['label'] ?>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <div class="sidebar-footer">
        <a href="../logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Sign out</a>
    </div>
</aside>

<main class="main">
    <div class="page-hero">
        <div class="hero-top">
            <div>
                <h1><?= htmlspecialchars($hero_title ?? 'Dashboard') ?></h1>
                <p><?= htmlspecialchars($hero_subtitle ?? '') ?></p>
            </div>
            <div class="hero-badge"><i class="fa-solid fa-location-dot"></i> Cebu City</div>
        </div>
    </div>
    <div class="content"></div>