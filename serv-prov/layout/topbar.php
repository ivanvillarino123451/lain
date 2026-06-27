<?php
// serv-prov/layout/topbar.php
// Renders the sticky top bar with page title, date, notifications, and avatar.
// Requires: $meta['label'], $initials.
?>
<header class="topbar">
    <div class="topbar-left">
        <h2><?= htmlspecialchars($meta['label']) ?> Dashboard</h2>
        <p><?= date('l, F j, Y') ?></p>
    </div>
    <div class="topbar-right">
        <div class="topbar-notif">
            <i class="fa-solid fa-bell"></i>
            <span class="notif-dot"></span>
        </div>
        <div class="topbar-avatar"><?= $initials ?></div>
    </div>
</header>
