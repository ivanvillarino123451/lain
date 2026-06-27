<?php
require_once '../config/auth.php';
require_once '../config/db.php';

$current_page  = 'history';
$page_title    = 'Booking History';
$hero_title    = 'Booking History';
$hero_subtitle = 'A record of all your past services.';
require_once '../layout/header.php';
?>

<div class="sec-hd"><h2>⏳ Booking History</h2></div>
<div class="comp-table-wrap">
    <table class="comp-table">
        <thead>
            <tr><th>Date</th><th>Provider</th><th>Service</th><th>Total</th><th>Status</th></tr>
        </thead>
        <tbody>
            <?php
            // TODO: Replace with real DB query
            // $history = $conn->query("SELECT * FROM bookings WHERE user_id = $current_user_id ORDER BY created_at DESC");
            ?>
            <tr>
                <td>June 10, 2026</td>
                <td>Classic Car Repair</td>
                <td>Engine Tune-up</td>
                <td>₱750.00</td>
                <td><span style="color:#22c55e;">Completed</span></td>
            </tr>
        </tbody>
    </table>
</div>

<?php require_once '../layout/footer.php'; ?>