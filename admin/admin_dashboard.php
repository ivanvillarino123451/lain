<?php
/**
 * VERESC VSMS — Admin Dashboard (UI-consistent with Marketplace)
 */
session_start();

$conn = new mysqli('localhost', 'root', '', 'mss');
if ($conn->connect_error) {
    die("Database Connection Failure: " . $conn->connect_error);
}

$_SESSION['user_id'] = 6;
$_SESSION['role'] = 'admin';
$_SESSION['fullname'] = 'Platform Overseer Manager';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action_approve_registration'])) {
        $target_uid = (int)$_POST['target_user_id'];
        $check_profile = $conn->query("SELECT id FROM provider_profiles WHERE user_id = $target_uid");
        if ($check_profile->num_rows === 0) {
            $fetch_user = $conn->query("SELECT fullname, role FROM users WHERE id = $target_uid")->fetch_assoc();
            $cat_map = 'Mechanic';
            if ($fetch_user['role'] === 'repair_shop') $cat_map = 'Repair Shop';
            if ($fetch_user['role'] === 'home_garage') $cat_map = 'Home Garage';
            if ($fetch_user['role'] === 'towing_company') $cat_map = 'Towing';
            $b_name = $fetch_user['fullname'] . " Hub";
            $conn->query("INSERT INTO provider_profiles (user_id, business_name, category, bio, address, operating_hours, base_pricing) 
                          VALUES ($target_uid, '$b_name', '$cat_map', 'Vetted platform provider.', 'Cebu City Base', '8:00 AM - 5:00 PM', '₱300 Baseline')");
        }
        header("Location: admin_dashboard.php?msg=Provider verified and approved.");
        exit();
    }
    if (isset($_POST['action_reject_user'])) {
        $target_uid = (int)$_POST['target_user_id'];
        $conn->query("DELETE FROM users WHERE id = $target_uid");
        header("Location: admin_dashboard.php?msg=Registration rejected. Profile removed.");
        exit();
    }
    if (isset($_POST['action_override_booking'])) {
        $booking_id = (int)$_POST['booking_id'];
        $new_status = $_POST['forced_status'];
        $conn->query("UPDATE bookings SET status = '$new_status' WHERE id = $booking_id");
        header("Location: admin_dashboard.php?msg=Ticket #VR-00$booking_id updated to '$new_status'.");
        exit();
    }
}

$total_users     = $conn->query("SELECT COUNT(id) as total FROM users WHERE role != 'admin'")->fetch_assoc()['total'];
$total_bookings  = $conn->query("SELECT COUNT(id) as total FROM bookings")->fetch_assoc()['total'];
$payment_stats   = $conn->query("SELECT COUNT(id) as total_paid FROM bookings WHERE payment_status = 'Paid'")->fetch_assoc();
$total_revenue   = $payment_stats['total_paid'] * 1200;
$all_accounts    = $conn->query("SELECT id, fullname, email, role, created_at FROM users ORDER BY role DESC, id ASC");
$bookings_history = $conn->query("SELECT b.*, u.fullname as client, COALESCE(p.business_name, 'Unassigned Workspace') as merchant 
                                   FROM bookings b 
                                   JOIN users u ON b.owner_id = u.id 
                                   LEFT JOIN provider_profiles p ON b.provider_id = p.user_id 
                                   ORDER BY b.id DESC LIMIT 15");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VERESC — Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --red:        #e11d48;
            --red-dark:   #9f1239;
            --red-light:  #fff1f2;
            --red-mid:    #fecdd3;
            --orange:     #d97706;
            --green:      #16a34a;
            --blue:       #0369a1;
            --gray-50:    #f8fafc;
            --gray-100:   #f1f5f9;
            --gray-200:   #e2e8f0;
            --gray-400:   #94a3b8;
            --gray-500:   #64748b;
            --gray-700:   #334155;
            --gray-900:   #0f172a;
            --white:      #ffffff;
            --sidebar-w:  260px;
            --header-h:   64px;
            --radius-sm:  8px;
            --radius-md:  12px;
            --radius-lg:  16px;
            --shadow-sm:  0 1px 3px rgba(0,0,0,.06), 0 1px 2px rgba(0,0,0,.04);
            --shadow-md:  0 4px 12px rgba(0,0,0,.08);
        }

        body { font-family: 'Inter', sans-serif; background: var(--gray-50); color: var(--gray-900); min-height: 100vh; display: flex; flex-direction: column; }

        /* ── TOPBAR ── */
        .topbar {
            position: fixed; top: 0; left: 0; right: 0; height: var(--header-h);
            background: var(--white); border-bottom: 1px solid var(--gray-200);
            display: flex; align-items: center; padding: 0 24px; gap: 16px; z-index: 100;
            box-shadow: var(--shadow-sm);
        }
        .topbar-logo {
            display: flex; align-items: center; gap: 10px; text-decoration: none;
            font-size: 20px; font-weight: 800; color: var(--red); letter-spacing: -0.5px;
            width: var(--sidebar-w); flex-shrink: 0;
        }
        .topbar-logo .logo-icon {
            width: 36px; height: 36px; background: var(--red); border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 16px;
        }
        .topbar-search {
            flex: 1; max-width: 440px;
            display: flex; align-items: center; gap: 10px;
            background: var(--gray-100); border: 1px solid var(--gray-200);
            border-radius: 50px; padding: 0 16px; height: 40px;
        }
        .topbar-search i { color: var(--gray-400); font-size: 13px; }
        .topbar-search input { border: none; background: transparent; font-size: 13px; color: var(--gray-700); outline: none; width: 100%; font-family: inherit; }
        .topbar-search input::placeholder { color: var(--gray-400); }
        .topbar-right { margin-left: auto; display: flex; align-items: center; gap: 12px; }
        .topbar-notif {
            width: 38px; height: 38px; border-radius: 50%; border: 1px solid var(--gray-200);
            display: flex; align-items: center; justify-content: center; color: var(--gray-500);
            cursor: pointer; background: var(--white); font-size: 14px; position: relative;
        }
        .notif-dot { position: absolute; top: 8px; right: 8px; width: 7px; height: 7px; background: var(--red); border-radius: 50%; border: 1.5px solid white; }
        .topbar-avatar {
            width: 38px; height: 38px; border-radius: 50%; background: var(--red);
            color: white; font-weight: 700; font-size: 14px;
            display: flex; align-items: center; justify-content: center; cursor: pointer;
        }

        /* ── LAYOUT ── */
        .layout { display: flex; padding-top: var(--header-h); min-height: 100vh; }

        /* ── SIDEBAR ── */
        .sidebar {
            width: var(--sidebar-w); flex-shrink: 0;
            background: var(--white); border-right: 1px solid var(--gray-200);
            position: fixed; top: var(--header-h); bottom: 0; overflow-y: auto;
            padding: 20px 12px;
        }
        .sidebar-user {
            display: flex; align-items: center; gap: 10px;
            padding: 12px; background: var(--red-light); border-radius: var(--radius-md);
            margin-bottom: 20px;
        }
        .sidebar-avatar {
            width: 38px; height: 38px; border-radius: 50%; background: var(--red);
            color: white; font-weight: 700; font-size: 13px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .sidebar-user-name { font-size: 12px; font-weight: 700; color: var(--gray-900); line-height: 1.2; }
        .sidebar-user-role { font-size: 11px; color: var(--red); font-weight: 500; }

        .nav-section { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: var(--gray-400); padding: 16px 10px 6px; }
        .nav-item {
            display: flex; align-items: center; gap: 10px; padding: 9px 12px;
            color: var(--gray-500); font-size: 13px; font-weight: 500;
            border-radius: var(--radius-sm); margin-bottom: 2px;
            cursor: pointer; transition: all .15s; text-decoration: none; border: none; background: none; width: 100%;
        }
        .nav-item:hover { background: var(--red-light); color: var(--red); }
        .nav-item.active { background: var(--red); color: var(--white); font-weight: 600; }
        .nav-item i { width: 16px; text-align: center; font-size: 13px; }

        /* ── MAIN ── */
        .main { margin-left: var(--sidebar-w); flex: 1; padding: 28px; }

        /* ── FLASH ── */
        .flash {
            display: flex; align-items: center; gap: 10px;
            background: var(--white); border: 1px solid var(--red-mid); border-left: 4px solid var(--red);
            border-radius: var(--radius-md); padding: 12px 16px;
            font-size: 13px; font-weight: 500; color: var(--red-dark); margin-bottom: 24px;
        }

        /* ── STAT CARDS ── */
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 28px; }
        .stat-card {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg);
            padding: 20px; display: flex; align-items: flex-start; gap: 14px; box-shadow: var(--shadow-sm);
        }
        .stat-icon {
            width: 46px; height: 46px; border-radius: var(--radius-sm); flex-shrink: 0;
            display: flex; align-items: center; justify-content: center; font-size: 18px;
        }
        .stat-icon.red   { background: var(--red-light); color: var(--red); }
        .stat-icon.green { background: #f0fdf4; color: var(--green); }
        .stat-icon.blue  { background: #eff6ff; color: var(--blue); }
        .stat-label { font-size: 11px; font-weight: 500; color: var(--gray-500); margin-bottom: 4px; }
        .stat-value { font-size: 22px; font-weight: 800; color: var(--gray-900); letter-spacing: -0.5px; }
        .stat-value.green { color: var(--green); }

        /* ── PANEL CARD ── */
        .panel {
            background: var(--white); border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); margin-bottom: 24px;
            overflow: hidden;
        }
        .panel-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 18px 24px; border-bottom: 1px solid var(--gray-100);
        }
        .panel-title {
            font-size: 14px; font-weight: 700; color: var(--gray-900);
            display: flex; align-items: center; gap: 8px;
        }
        .panel-title i { color: var(--red); }
        .panel-sub { font-size: 12px; color: var(--gray-400); margin-top: 2px; }
        .panel-body { padding: 24px; }

        /* ── TABLE ── */
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        thead th {
            background: var(--gray-50); padding: 10px 16px; text-align: left;
            font-size: 11px; font-weight: 600; color: var(--gray-400);
            text-transform: uppercase; letter-spacing: 0.5px;
            border-bottom: 1px solid var(--gray-200);
        }
        tbody td { padding: 14px 16px; border-bottom: 1px solid var(--gray-100); vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover td { background: var(--gray-50); }

        /* ── ROLE TAG ── like the category pills in the screenshot ── */
        .role-pill {
            display: inline-flex; align-items: center; gap: 4px;
            font-size: 10px; font-weight: 700; padding: 3px 8px; border-radius: 50px;
            text-transform: uppercase; letter-spacing: 0.3px;
        }
        .role-pill.mechanic    { background: #dbeafe; color: #1d4ed8; }
        .role-pill.repair-shop { background: #fef3c7; color: #92400e; }
        .role-pill.towing      { background: #fce7f3; color: #9d174d; }
        .role-pill.home-garage { background: #dcfce7; color: #166534; }
        .role-pill.owner       { background: #f1f5f9; color: var(--gray-700); }
        .role-pill.admin       { background: var(--red-light); color: var(--red); }

        /* ── STATUS BADGE ── */
        .badge { display: inline-block; padding: 3px 9px; border-radius: 50px; font-size: 11px; font-weight: 600; }
        .badge-pending     { background: #fef3c7; color: #d97706; }
        .badge-accepted    { background: #dbeafe; color: #1d4ed8; }
        .badge-inprogress  { background: #f3e8ff; color: #7c3aed; }
        .badge-completed   { background: #dcfce7; color: var(--green); }
        .badge-declined    { background: #fee2e2; color: #dc2626; }
        .badge-active      { background: #dcfce7; color: var(--green); }

        /* ── BUTTONS ── */
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: var(--radius-sm); font-size: 12px; font-weight: 600; border: none; cursor: pointer; font-family: inherit; transition: opacity .15s; }
        .btn:hover { opacity: .85; }
        .btn-primary  { background: var(--red); color: white; }
        .btn-success  { background: #16a34a; color: white; }
        .btn-danger   { background: #dc2626; color: white; }
        .btn-outline  { background: white; color: var(--gray-700); border: 1px solid var(--gray-200); }
        .btn-sm       { padding: 5px 10px; font-size: 11px; }
        .btn-full     { width: 100%; justify-content: center; }

        /* ── PROVIDER CARDS (matches marketplace screenshot) ── */
        .provider-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }
        .provider-card {
            background: var(--white); border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-sm);
            transition: box-shadow .2s, transform .2s;
        }
        .provider-card:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }
        .provider-card-banner {
            height: 130px; position: relative; display: flex;
            align-items: center; justify-content: center;
        }
        .provider-card-banner .banner-icon { font-size: 42px; opacity: .18; color: white; }
        .provider-card-banner .open-badge {
            position: absolute; top: 10px; left: 10px;
            display: flex; align-items: center; gap: 4px;
            font-size: 11px; font-weight: 600; background: rgba(0,0,0,.28);
            color: white; padding: 3px 9px; border-radius: 50px;
        }
        .open-badge .dot { width: 6px; height: 6px; border-radius: 50%; background: #4ade80; }
        .open-badge .dot.closed { background: #94a3b8; }
        .provider-card-banner .cat-pill {
            position: absolute; bottom: 10px; left: 10px;
            font-size: 10px; font-weight: 700; padding: 3px 8px; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.4px;
        }
        .provider-card-body { padding: 14px; }
        .provider-card-price { font-size: 15px; font-weight: 800; color: var(--red); margin-bottom: 2px; }
        .provider-card-name  { font-size: 13px; font-weight: 700; color: var(--gray-900); margin-bottom: 6px; }
        .provider-card-meta  { display: flex; align-items: center; gap: 10px; font-size: 11px; color: var(--gray-500); margin-bottom: 12px; }
        .provider-card-meta .stars { color: #f59e0b; }
        .banner-gradient-red    { background: linear-gradient(135deg, #c81a40 0%, #e11d48 100%); }
        .banner-gradient-orange { background: linear-gradient(135deg, #b45309 0%, #d97706 100%); }
        .banner-gradient-blue   { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); }
        .banner-gradient-teal   { background: linear-gradient(135deg, #0f766e 0%, #14b8a6 100%); }

        /* ── TWO-COL GRID ── */
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

        /* ── CATEGORY ITEM ── */
        .cat-item {
            display: flex; align-items: center; gap: 12px; padding: 12px 14px;
            background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: var(--radius-sm); margin-bottom: 8px;
        }
        .cat-item-icon { width: 34px; height: 34px; border-radius: 8px; background: var(--red-light); color: var(--red); display: flex; align-items: center; justify-content: center; font-size: 14px; }
        .cat-item-label { font-size: 13px; font-weight: 600; color: var(--gray-700); }

        /* ── CHAT ── */
        .chat-wrap { border: 1px solid var(--gray-200); border-radius: var(--radius-md); overflow: hidden; }
        .chat-body { height: 220px; overflow-y: auto; padding: 14px; background: var(--gray-50); display: flex; flex-direction: column; gap: 10px; }
        .chat-bubble { max-width: 78%; padding: 9px 13px; border-radius: 10px; font-size: 12px; line-height: 1.5; }
        .chat-in  { background: var(--white); border: 1px solid var(--gray-200); color: var(--gray-700); align-self: flex-start; border-bottom-left-radius: 2px; }
        .chat-out { background: var(--red); color: white; align-self: flex-end; border-bottom-right-radius: 2px; }
        .chat-footer { display: flex; gap: 8px; padding: 10px; background: var(--white); border-top: 1px solid var(--gray-200); }
        .chat-footer input { flex: 1; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 8px 12px; font-size: 12px; outline: none; font-family: inherit; color: var(--gray-400); }

        /* ── NOTIFICATION ── */
        .notif-item {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 12px 14px; border-radius: var(--radius-sm); margin-bottom: 8px; font-size: 12px;
        }
        .notif-item i { margin-top: 2px; }
        .notif-green { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
        .notif-blue  { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }

        /* ── MOCK MAP ── */
        .mock-map {
            height: 260px; background: linear-gradient(135deg, #e2e8f0 0%, #f1f5f9 100%);
            border-radius: var(--radius-md); border: 2px dashed var(--gray-200);
            display: flex; align-items: center; justify-content: center; position: relative;
        }
        .mock-map-pin { position: absolute; color: var(--red); font-size: 22px; }

        /* ── FILTER BAR ── */
        .filter-bar {
            display: flex; flex-wrap: wrap; gap: 10px; align-items: center;
            background: var(--white); border: 1px solid var(--gray-200);
            border-radius: var(--radius-md); padding: 14px 16px; margin-bottom: 20px;
        }
        .filter-bar input, .filter-bar select {
            border: 1px solid var(--gray-200); border-radius: var(--radius-sm);
            padding: 8px 12px; font-size: 12px; outline: none; font-family: inherit;
            color: var(--gray-700); background: var(--gray-50);
        }
        .filter-bar input { flex: 1; min-width: 180px; }

        /* ── PROMOTIONS ── */
        .promo-slot {
            display: flex; align-items: center; gap: 12px; padding: 12px;
            border: 1px solid var(--gray-200); border-radius: var(--radius-sm); margin-bottom: 8px; background: var(--white);
        }
        .promo-num { width: 28px; height: 28px; border-radius: 50%; background: var(--red); color: white; font-size: 12px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .promo-info { flex: 1; }
        .promo-name { font-size: 13px; font-weight: 600; color: var(--gray-800); }
        .promo-type { font-size: 11px; color: var(--gray-400); }

        /* ── SETTINGS ROW ── */
        .setting-row {
            display: flex; align-items: center; justify-content: space-between;
            padding: 16px 0; border-bottom: 1px solid var(--gray-100);
        }
        .setting-row:last-child { border-bottom: none; }
        .setting-label { font-size: 13px; font-weight: 600; color: var(--gray-800); margin-bottom: 2px; }
        .setting-desc  { font-size: 11px; color: var(--gray-400); }

        /* ── ANALYTICS METRICS ── */
        .metric-row { display: flex; gap: 20px; margin-bottom: 16px; flex-wrap: wrap; }
        .metric-box {
            flex: 1; min-width: 160px; background: var(--gray-50); border: 1px solid var(--gray-200);
            border-radius: var(--radius-md); padding: 16px;
        }
        .metric-box-label { font-size: 11px; color: var(--gray-500); margin-bottom: 4px; font-weight: 500; }
        .metric-box-value { font-size: 18px; font-weight: 800; color: var(--gray-900); }

        /* ── ROLE DASHBOARD CARDS ── */
        .role-card { border: 1px solid var(--gray-200); border-radius: var(--radius-md); overflow: hidden; }
        .role-card-header { padding: 14px 16px; font-size: 13px; font-weight: 700; color: white; display: flex; align-items: center; gap: 8px; }
        .role-card-body { padding: 14px 16px; font-size: 12px; color: var(--gray-500); line-height: 1.6; background: var(--white); }

        /* ── EMPTY ── */
        .empty { text-align: center; padding: 40px; color: var(--gray-400); font-size: 13px; }
        .empty i { font-size: 28px; display: block; margin-bottom: 10px; opacity: .4; }

        /* ── VIEW PANELS ── */
        .view-panel { display: none; }
        .view-panel.active { display: block; }

        /* ── RESPONSIVE ── */
        @media (max-width: 900px) {
            .sidebar { display: none; }
            .main { margin-left: 0; }
            .stats-row, .two-col { grid-template-columns: 1fr; }
            .provider-grid { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>

<!-- TOPBAR -->
<header class="topbar">
    <a href="#" class="topbar-logo">
        <div class="logo-icon"><i class="fa-solid fa-bolt"></i></div>
        VERESC
    </a>
    <div class="topbar-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" placeholder="Search by business name...">
    </div>
    <div class="topbar-right">
        <div class="topbar-notif">
            <i class="fa-regular fa-bell"></i>
            <span class="notif-dot"></span>
        </div>
        <div class="topbar-avatar">PO</div>
    </div>
</header>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar">PO</div>
            <div>
                <div class="sidebar-user-name"><?= htmlspecialchars($_SESSION['fullname']) ?></div>
                <div class="sidebar-user-role">Platform Admin</div>
            </div>
        </div>

        <div class="nav-section">Dashboard</div>
        <div class="nav-item active" onclick="switchView('pane-users', this)">
            <i class="fa-solid fa-users-gear"></i> Users & Providers
        </div>
        <div class="nav-item" onclick="switchView('pane-bookings', this)">
            <i class="fa-solid fa-receipt"></i> Bookings & Transactions
        </div>

        <div class="nav-section">Discover</div>
        <div class="nav-item" onclick="switchView('pane-categories', this)">
            <i class="fa-solid fa-folder-tree"></i> Service Categories
        </div>
        <div class="nav-item" onclick="switchView('pane-promotions', this)">
            <i class="fa-solid fa-rectangle-ad"></i> Ads & Featured Providers
        </div>
        <div class="nav-item" onclick="switchView('pane-reports', this)">
            <i class="fa-solid fa-chart-line"></i> Reports & Analytics
        </div>

        <div class="nav-section">Services</div>
        <div class="nav-item" onclick="switchView('pane-marketplace', this)">
            <i class="fa-solid fa-shop"></i> Marketplace
        </div>
        <div class="nav-item" onclick="switchView('pane-map', this)">
            <i class="fa-solid fa-map-location-dot"></i> Nearby Providers
        </div>
        <div class="nav-item" onclick="switchView('pane-communication', this)">
            <i class="fa-solid fa-comments"></i> Live Chat & Alerts
        </div>
        <div class="nav-item" onclick="switchView('pane-dashboards', this)">
            <i class="fa-solid fa-id-card-clip"></i> Role UI Matrix
        </div>

        <div class="nav-section">Platform</div>
        <div class="nav-item" onclick="switchView('pane-settings', this)">
            <i class="fa-solid fa-sliders"></i> System Settings
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main">

        <?php if(isset($_GET['msg'])): ?>
        <div class="flash">
            <i class="fa-solid fa-circle-check"></i>
            <?= htmlspecialchars($_GET['msg']) ?>
        </div>
        <?php endif; ?>

        <!-- STAT CARDS -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-icon red"><i class="fa-solid fa-users"></i></div>
                <div>
                    <div class="stat-label">Total Accounts</div>
                    <div class="stat-value"><?= $total_users ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fa-solid fa-file-invoice"></i></div>
                <div>
                    <div class="stat-label">Active Bookings</div>
                    <div class="stat-value"><?= $total_bookings ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fa-solid fa-wallet"></i></div>
                <div>
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-value green">₱<?= number_format($total_revenue, 0) ?></div>
                </div>
            </div>
        </div>

        <!-- ═══════════ USERS & PROVIDERS ═══════════ -->
        <div id="pane-users" class="view-panel active">
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <div class="panel-title"><i class="fa-solid fa-user-shield"></i> Users & Service Providers</div>
                        <div class="panel-sub">Verify and approve provider registrations, or reject accounts.</div>
                    </div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $role_class_map = [
                            'mechanic'      => 'mechanic',
                            'repair_shop'   => 'repair-shop',
                            'home_garage'   => 'home-garage',
                            'towing_company'=> 'towing',
                            'owner'         => 'owner',
                            'admin'         => 'admin',
                        ];
                        while($u = $all_accounts->fetch_assoc()):
                            $rc = $role_class_map[$u['role']] ?? 'owner';
                        ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div style="width:34px; height:34px; border-radius:50%; background:var(--red-light); color:var(--red); font-weight:700; font-size:12px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                        <?= strtoupper(substr($u['fullname'], 0, 1)) ?>
                                    </div>
                                    <strong style="font-size:13px;"><?= htmlspecialchars($u['fullname']) ?></strong>
                                </div>
                            </td>
                            <td style="color:var(--gray-500); font-size:12px; font-family:monospace;"><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="role-pill <?= $rc ?>"><?= str_replace('_', ' ', $u['role']) ?></span></td>
                            <td style="text-align:right;">
                                <?php if($u['role'] !== 'admin'): ?>
                                    <?php if($u['role'] !== 'owner'): ?>
                                        <form method="POST" action="" style="display:inline-block;">
                                            <input type="hidden" name="action_approve_registration" value="1">
                                            <input type="hidden" name="target_user_id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="btn btn-success btn-sm"><i class="fa-solid fa-certificate"></i> Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" action="" style="display:inline-block; margin-left:6px;">
                                        <input type="hidden" name="action_reject_user" value="1">
                                        <input type="hidden" name="target_user_id" value="<?= $u['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Remove this account permanently?')"><i class="fa-solid fa-user-xmark"></i> Reject</button>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size:11px; color:var(--gray-400); font-weight:600;">Admin — Protected</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ═══════════ BOOKINGS ═══════════ -->
        <div id="pane-bookings" class="view-panel">
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <div class="panel-title"><i class="fa-solid fa-clock-rotate-left"></i> Bookings & Transactions</div>
                        <div class="panel-sub">Monitor booking statuses, payments, and resolve disputes.</div>
                    </div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Ticket</th>
                            <th>Client</th>
                            <th>Provider</th>
                            <th>Service</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th style="text-align:right;">Override</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($bookings_history->num_rows === 0): ?>
                            <tr><td colspan="7"><div class="empty"><i class="fa-solid fa-inbox"></i>No bookings found.</div></td></tr>
                        <?php endif; ?>
                        <?php while($b = $bookings_history->fetch_assoc()):
                            $st_class = match(str_replace(' ', '', $b['status'])) {
                                'Pending'      => 'badge-pending',
                                'Accepted'     => 'badge-accepted',
                                'InProgress'   => 'badge-inprogress',
                                'JobCompleted' => 'badge-completed',
                                'Declined'     => 'badge-declined',
                                default        => 'badge-pending'
                            };
                        ?>
                        <tr>
                            <td style="font-weight:700; color:var(--red);">#VR-00<?= $b['id'] ?></td>
                            <td><strong style="font-size:13px;"><?= htmlspecialchars($b['client']) ?></strong></td>
                            <td style="color:var(--gray-500); font-size:12px;"><?= htmlspecialchars($b['merchant']) ?></td>
                            <td style="font-size:12px;"><?= htmlspecialchars($b['service_type']) ?></td>
                            <td><span class="badge <?= $st_class ?>"><?= $b['status'] ?></span></td>
                            <td>
                                <?php if($b['payment_status'] === 'Paid'): ?>
                                    <span style="color:var(--green); font-weight:600; font-size:12px;"><i class="fa-solid fa-credit-card"></i> <?= htmlspecialchars($b['payment_method']) ?></span>
                                <?php else: ?>
                                    <span style="color:var(--orange); font-size:12px; font-weight:500;"><i class="fa-solid fa-hourglass-start"></i> Pending</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:right;">
                                <?php if($b['status'] !== 'Job Completed' && $b['status'] !== 'Declined'): ?>
                                    <form method="POST" style="display:inline-flex; gap:6px; align-items:center;">
                                        <input type="hidden" name="action_override_booking" value="1">
                                        <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                        <select name="forced_status" style="padding:5px 8px; font-size:11px; border:1px solid var(--gray-200); border-radius:6px; font-weight:600; outline:none; background:var(--gray-50);">
                                            <option value="Job Completed">Force Complete</option>
                                            <option value="Declined">Force Cancel</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                                    </form>
                                <?php else: ?>
                                    <span style="color:var(--gray-400); font-size:11px;">Resolved</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ═══════════ SERVICE CATEGORIES ═══════════ -->
        <div id="pane-categories" class="view-panel">
            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fa-solid fa-sitemap"></i> Service Categories</div>
                </div>
                <div class="panel-body">
                    <div class="two-col">
                        <div>
                            <div style="font-size:12px; font-weight:600; color:var(--gray-500); margin-bottom:12px; text-transform:uppercase; letter-spacing:.5px;">Active Categories</div>
                            <div class="cat-item"><div class="cat-item-icon"><i class="fa-solid fa-wrench"></i></div><div class="cat-item-label">Mechanics</div><span class="role-pill mechanic" style="margin-left:auto;">Active</span></div>
                            <div class="cat-item"><div class="cat-item-icon"><i class="fa-solid fa-warehouse"></i></div><div class="cat-item-label">Home Garages</div><span class="role-pill home-garage" style="margin-left:auto;">Active</span></div>
                            <div class="cat-item"><div class="cat-item-icon"><i class="fa-solid fa-car-burst"></i></div><div class="cat-item-label">Auto Repair Shops</div><span class="role-pill repair-shop" style="margin-left:auto;">Active</span></div>
                            <div class="cat-item"><div class="cat-item-icon"><i class="fa-solid fa-truck-pickup"></i></div><div class="cat-item-label">Towing Companies</div><span class="role-pill towing" style="margin-left:auto;">Active</span></div>
                        </div>
                        <div style="background:var(--gray-50); border:1px dashed var(--gray-200); border-radius:var(--radius-md); padding:20px;">
                            <div style="font-size:13px; font-weight:700; color:var(--gray-800); margin-bottom:4px;">Add New Category</div>
                            <div style="font-size:12px; color:var(--gray-400); margin-bottom:14px;">New category will appear in the marketplace filters.</div>
                            <label style="font-size:11px; font-weight:600; color:var(--gray-500); display:block; margin-bottom:6px;">Category Name</label>
                            <input type="text" value="EV Battery & Hybrid Specialty" style="width:100%; padding:9px 12px; border:1px solid var(--gray-200); border-radius:var(--radius-sm); font-size:13px; outline:none; font-family:inherit; background:white; margin-bottom:14px;" readonly>
                            <button type="button" class="btn btn-primary btn-full" onclick="alert('Category deployed.')"><i class="fa-solid fa-circle-plus"></i> Deploy Category</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════ ADS & PROMOTIONS ═══════════ -->
        <div id="pane-promotions" class="view-panel">
            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fa-solid fa-rectangle-ad"></i> Ads & Featured Providers</div>
                </div>
                <div class="panel-body">
                    <div class="two-col">
                        <div>
                            <div style="font-size:12px; font-weight:600; color:var(--gray-500); margin-bottom:12px; text-transform:uppercase; letter-spacing:.5px;">Active Featured Slots</div>
                            <div class="promo-slot">
                                <div class="promo-num">1</div>
                                <div class="promo-info">
                                    <div class="promo-name">Cebu Auto Care Central</div>
                                    <div class="promo-type">Repair Shop · Boosted</div>
                                </div>
                                <span class="badge badge-active">Live</span>
                            </div>
                            <div class="promo-slot">
                                <div class="promo-num">2</div>
                                <div class="promo-info">
                                    <div class="promo-name">Alex Pro Mobile Mechanics</div>
                                    <div class="promo-type">Mechanic · Boosted</div>
                                </div>
                                <span class="badge badge-active">Live</span>
                            </div>
                            <div class="promo-slot">
                                <div class="promo-num">3</div>
                                <div class="promo-info">
                                    <div class="promo-name">Express Towing & Roadside</div>
                                    <div class="promo-type">Towing · Boosted</div>
                                </div>
                                <span class="badge badge-active">Live</span>
                            </div>
                        </div>
                        <div style="background:var(--gray-50); border:1px dashed var(--gray-200); border-radius:var(--radius-md); padding:20px;">
                            <div style="font-size:13px; font-weight:700; margin-bottom:4px;">Boost a Provider</div>
                            <div style="font-size:12px; color:var(--gray-400); margin-bottom:14px;">Elevate a provider to the top of the marketplace feed.</div>
                            <label style="font-size:11px; font-weight:600; color:var(--gray-500); display:block; margin-bottom:6px;">Select Provider</label>
                            <select style="width:100%; padding:9px 12px; border:1px solid var(--gray-200); border-radius:var(--radius-sm); font-size:13px; outline:none; font-family:inherit; background:white; margin-bottom:14px; color:var(--gray-700);">
                                <option>Select a verified provider...</option>
                                <option selected>Santos Home Garage Hub</option>
                            </select>
                            <button type="button" class="btn btn-primary btn-full" onclick="alert('Boost applied.')"><i class="fa-solid fa-rocket"></i> Apply Boost</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════ REPORTS ═══════════ -->
        <div id="pane-reports" class="view-panel">
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <div class="panel-title"><i class="fa-solid fa-chart-line"></i> Reports & Analytics</div>
                        <div class="panel-sub">Platform volume metrics, revenue streams, and performance data.</div>
                    </div>
                    <button type="button" class="btn btn-primary" onclick="alert('Exporting report...')"><i class="fa-solid fa-file-pdf"></i> Export Report</button>
                </div>
                <div class="panel-body">
                    <div class="metric-row">
                        <div class="metric-box"><div class="metric-box-label">Mechanic & Garage Searches</div><div class="metric-box-value">68%</div></div>
                        <div class="metric-box"><div class="metric-box-label">Towing Inbound Demand</div><div class="metric-box-value">32%</div></div>
                        <div class="metric-box"><div class="metric-box-label">Escrow Success Rate</div><div class="metric-box-value" style="color:var(--green);">100%</div></div>
                        <div class="metric-box"><div class="metric-box-label">Notification Latency</div><div class="metric-box-value">&lt;1.8s</div></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════ MARKETPLACE ═══════════ -->
        <div id="pane-marketplace" class="view-panel">
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <div class="panel-title"><i class="fa-solid fa-shop"></i> Marketplace Preview</div>
                        <div class="panel-sub">Consumer-facing provider discovery with filters and ratings.</div>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="filter-bar">
                        <input type="text" value="Brake Repair near Cebu City" readonly>
                        <select><option>All</option><option>Mechanic</option><option>Repair Shop</option><option>Towing</option><option>Home Garage</option></select>
                        <select><option>Sort by: Relevance</option><option>Rating</option><option>Price</option></select>
                        <button type="button" class="btn btn-primary"><i class="fa-solid fa-sliders"></i> Filter</button>
                    </div>

                    <div class="provider-grid">
                        <!-- Card 1 -->
                        <div class="provider-card">
                            <div class="provider-card-banner banner-gradient-blue">
                                <i class="fa-solid fa-wrench banner-icon"></i>
                                <div class="open-badge"><span class="dot closed"></span> Closed</div>
                                <span class="cat-pill role-pill mechanic">Mechanic</span>
                            </div>
                            <div class="provider-card-body">
                                <div class="provider-card-price">₱350/hr est.</div>
                                <div class="provider-card-name">My New Home Garage</div>
                                <div class="provider-card-meta">
                                    <span class="stars"><i class="fa-solid fa-star"></i> 4.6</span>
                                    <span><i class="fa-solid fa-location-dot"></i> Update Address</span>
                                </div>
                                <button type="button" class="btn btn-primary btn-full btn-sm">Book Service</button>
                            </div>
                        </div>
                        <!-- Card 2 -->
                        <div class="provider-card">
                            <div class="provider-card-banner banner-gradient-red">
                                <i class="fa-solid fa-truck-pickup banner-icon"></i>
                                <div class="open-badge"><span class="dot"></span> Open</div>
                                <span class="cat-pill role-pill towing">Towing</span>
                            </div>
                            <div class="provider-card-body">
                                <div class="provider-card-price">From ₱500</div>
                                <div class="provider-card-name">CebuFast Towing 24/7</div>
                                <div class="provider-card-meta">
                                    <span class="stars"><i class="fa-solid fa-star"></i> 4.9</span>
                                    <span><i class="fa-solid fa-location-dot"></i> Cebu City</span>
                                </div>
                                <button type="button" class="btn btn-primary btn-full btn-sm">Book Service</button>
                            </div>
                        </div>
                        <!-- Card 3 -->
                        <div class="provider-card">
                            <div class="provider-card-banner banner-gradient-orange">
                                <i class="fa-solid fa-car-burst banner-icon"></i>
                                <div class="open-badge"><span class="dot"></span> Open</div>
                                <span class="cat-pill role-pill repair-shop">Repair Shop</span>
                            </div>
                            <div class="provider-card-body">
                                <div class="provider-card-price">From ₱350</div>
                                <div class="provider-card-name">AutoCare Experts</div>
                                <div class="provider-card-meta">
                                    <span class="stars"><i class="fa-solid fa-star"></i> 4.7</span>
                                    <span><i class="fa-solid fa-location-dot"></i> Cebu City</span>
                                </div>
                                <button type="button" class="btn btn-primary btn-full btn-sm">Book Service</button>
                            </div>
                        </div>
                        <!-- Card 4 -->
                        <div class="provider-card">
                            <div class="provider-card-banner banner-gradient-blue">
                                <i class="fa-solid fa-wrench banner-icon"></i>
                                <div class="open-badge"><span class="dot"></span> Open</div>
                                <span class="cat-pill role-pill mechanic">Mechanic</span>
                            </div>
                            <div class="provider-card-body">
                                <div class="provider-card-price">From ₱250</div>
                                <div class="provider-card-name">Mandaue Motor Works</div>
                                <div class="provider-card-meta">
                                    <span class="stars"><i class="fa-solid fa-star"></i> 4.6</span>
                                    <span><i class="fa-solid fa-location-dot"></i> Mandaue City</span>
                                </div>
                                <button type="button" class="btn btn-primary btn-full btn-sm">Book Service</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════ MAP ═══════════ -->
        <div id="pane-map" class="view-panel">
            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fa-solid fa-map-location-dot"></i> Nearby Providers Map</div>
                </div>
                <div class="panel-body">
                    <div class="mock-map">
                        <div style="text-align:center;">
                            <i class="fa-solid fa-location-dot" style="color:var(--red); font-size:42px; display:block; margin-bottom:10px;"></i>
                            <div style="font-size:14px; font-weight:700;">Interactive Map Active</div>
                            <div style="font-size:12px; color:var(--gray-500); margin-top:4px;">4 verified providers near your location</div>
                        </div>
                        <i class="mock-map-pin fa-solid fa-truck-pickup" style="top:35px; left:22%;"></i>
                        <i class="mock-map-pin fa-solid fa-wrench" style="bottom:50px; right:28%;"></i>
                        <i class="mock-map-pin fa-solid fa-car-burst" style="top:55px; right:18%;"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════ COMMUNICATION ═══════════ -->
        <div id="pane-communication" class="view-panel">
            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fa-solid fa-comments"></i> Live Chat & Notifications</div>
                </div>
                <div class="panel-body">
                    <div class="two-col">
                        <div>
                            <div style="font-size:12px; font-weight:600; color:var(--gray-500); margin-bottom:10px; text-transform:uppercase; letter-spacing:.5px;">Live Chat</div>
                            <div class="chat-wrap">
                                <div class="chat-body">
                                    <div class="chat-bubble chat-in"><b>Client:</b> My engine broke down near the highway — are you available?</div>
                                    <div class="chat-bubble chat-out"><b>Provider:</b> Yes, our mobile mechanic is on the way. Tracking your location now!</div>
                                </div>
                                <div class="chat-footer">
                                    <input type="text" value="System connection active..." readonly>
                                    <button class="btn btn-primary btn-sm" type="button">Send</button>
                                </div>
                            </div>
                        </div>
                        <div>
                            <div style="font-size:12px; font-weight:600; color:var(--gray-500); margin-bottom:10px; text-transform:uppercase; letter-spacing:.5px;">Broadcast Notifications</div>
                            <div class="notif-item notif-green"><i class="fa-solid fa-bell"></i><div><b>Ticket #VR-002</b> shifted to Job Completed — payment released.</div></div>
                            <div class="notif-item notif-blue"><i class="fa-solid fa-bell"></i><div><b>New booking</b> requested for flatbed towing dispatch.</div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════ ROLE DASHBOARDS ═══════════ -->
        <div id="pane-dashboards" class="view-panel">
            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fa-solid fa-id-card-clip"></i> Role-Based UI Matrix</div>
                </div>
                <div class="panel-body">
                    <div class="two-col">
                        <div class="role-card">
                            <div class="role-card-header" style="background:var(--red);"><i class="fa-solid fa-user"></i> Vehicle Owner Dashboard</div>
                            <div class="role-card-body">Search & filter providers, view the discovery map, track ongoing bookings, manage payments, and submit reviews.</div>
                        </div>
                        <div class="role-card">
                            <div class="role-card-header" style="background:var(--gray-700);"><i class="fa-solid fa-warehouse"></i> Service Provider Workspace</div>
                            <div class="role-card-body">Manage inbound booking requests, respond to live chats, edit business profiles, and view verification status.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════ SETTINGS ═══════════ -->
        <div id="pane-settings" class="view-panel">
            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fa-solid fa-gears"></i> System Settings</div>
                </div>
                <div class="panel-body">
                    <div class="setting-row">
                        <div>
                            <div class="setting-label">Payment Tokenizer</div>
                            <div class="setting-desc">Secure payment card tokenization via AES-256 endpoint vault.</div>
                        </div>
                        <span class="badge badge-completed">AES-256 Active</span>
                    </div>
                    <div class="setting-row">
                        <div>
                            <div class="setting-label">Real-Time WebSockets</div>
                            <div class="setting-desc">Background sync for map tracking and messaging channels.</div>
                        </div>
                        <span class="badge badge-completed">Online</span>
                    </div>
                    <div class="setting-row">
                        <div>
                            <div class="setting-label">CORS Protection</div>
                            <div class="setting-desc">Shields role sessions and admin endpoints from external injection.</div>
                        </div>
                        <span class="badge badge-completed">Active</span>
                    </div>
                </div>
            </div>
        </div>

    </main>
</div>

<script>
function switchView(targetId, el) {
    document.querySelectorAll('.view-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    document.getElementById(targetId).classList.add('active');
    el.classList.add('active');
}
</script>
</body>
</html>