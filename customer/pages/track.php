<?php
require_once '../config/auth.php';
require_once '../config/db.php';

$current_page  = 'track';
$page_title    = 'Live Tracking';
$hero_title    = 'Live Tracking';
$hero_subtitle = 'Real-time status of your active service.';
require_once '../layout/header.php';
?>

<div class="sec-hd"><h2>📡 Live Tracking</h2></div>
<div style="background:#fff; padding:20px; border-radius:12px; border:1px solid var(--border);">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <div>
            <strong>Ticket #VR-98412</strong>
            <div id="track-type-label" style="font-size:11px; color:var(--muted);">Type: Standard</div>
        </div>
        <span id="track-status-pill" style="background:#e8f5e9; color:#2e7d32; padding:4px 10px; border-radius:20px; font-size:11px; font-weight:700;">
            Mechanic En Route
        </span>
    </div>
    <div style="height:8px; background:#eee; border-radius:4px; overflow:hidden; margin-bottom:10px;">
        <div style="width:65%; height:100%; background:var(--red);"></div>
    </div>
    <p style="font-size:12px; color:#555;">
        <i class="fa-solid fa-spinner fa-spin"></i> Tracking provider location in real time...
    </p>
</div>

<?php require_once '../layout/footer.php'; ?>