<?php
// serv-prov/layout/sidebar.php
// Renders the left sidebar with branding, role badge, nav links, and logout.
// Requires: $role, $meta, $initials, $name.
?>
<aside class="sidebar">

    <div class="sidebar-brand">
        <div class="brand-bolt"><i class="fa-solid fa-bolt"></i></div>
        <div class="brand-name">VE<span>R</span>ESC</div>
    </div>

    <div class="sidebar-role">
        <div class="role-avatar"><?= $initials ?></div>
        <div class="role-info">
            <strong><?= htmlspecialchars(ucfirst($name)) ?></strong>
            <span><?= htmlspecialchars($meta['label']) ?></span>
        </div>
    </div>

    <?php
    $currentPage = basename($_SERVER['PHP_SELF']);
    function navLink($href, $icon, $label, $current) {
        $active = $current === $href ? ' class="active"' : '';
        echo "<li><a href=\"{$href}\"{$active}><i class=\"fa-solid {$icon}\"></i> {$label}</a></li>";
    }
    ?>
    <ul class="nav">
        <li class="nav-section">Main</li>
        <?php navLink('dashboard.php', 'fa-gauge-high', 'Dashboard', $currentPage); ?>
        <?php
        $jobsLabel = $role === 'towing' ? 'Dispatch Board' : ($role === 'mechanic' ? 'My Jobs' : 'Job Queue');
        navLink('jobs.php', 'fa-clipboard-list', $jobsLabel, $currentPage);
        ?>
        <?php navLink('schedule.php', 'fa-calendar-days', 'Schedule', $currentPage); ?>

        <?php if ($role !== 'mechanic'): ?>
        <li class="nav-section">Business</li>
        <?php
        $staffLabel = $role === 'towing' ? 'Drivers' : 'Staff';
        navLink('staff.php', 'fa-users', $staffLabel, $currentPage);
        navLink('billing.php', 'fa-file-invoice-dollar', 'Billing', $currentPage);
        ?>
        <?php endif; ?>

        <li class="nav-section">Account</li>
        <?php navLink('profile.php', 'fa-circle-user', 'Profile', $currentPage); ?>
        <?php navLink('settings.php', 'fa-gear', 'Settings', $currentPage); ?>
    </ul>

    <div class="sidebar-logout">
        <a href="../../auth/logout.php">
            <i class="fa-solid fa-right-from-bracket"></i> Log Out
        </a>
    </div>

</aside>
