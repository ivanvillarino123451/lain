<?php
require_once '../config/auth.php';
require_once '../config/db.php';

$current_page  = 'favorites';
$page_title    = 'Repair History';
$hero_title    = 'Repair History';
$hero_subtitle = 'Providers you\'ve bookmarked.';
require_once '../layout/header.php';
?>

<div class="sec-hd"><h2>❤️ Repair History</h2></div>
<div class="providers-grid" id="favorites-grid">
    <p style="font-size:13px; color:var(--muted);">No favorites saved yet.</p>
</div>

<?php require_once '../layout/footer.php'; ?>