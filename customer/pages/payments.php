<?php
require_once '../config/auth.php';
require_once '../config/db.php';

$current_page  = 'payments';
$page_title    = 'Payments';
$hero_title    = 'Payments';
$hero_subtitle = 'Settle your outstanding balances.';
require_once '../layout/header.php';
?>

<div class="sec-hd"><h2>💳 Payments</h2></div>
<div style="background:#fff; padding:20px; border-radius:12px; border:1px solid var(--border); max-width:500px;">
    <h3 style="font-size:14px; margin-bottom:12px;">Outstanding Balance</h3>
    <div style="display:flex; justify-content:space-between; font-size:13px; border-bottom:1px solid var(--border); padding-bottom:10px; margin-bottom:15px;">
        <span>Diagnostics — #VR-98412</span>
        <strong>₱1,200.00</strong>
    </div>
    <div class="form-group">
        <label>Payment Method</label>
        <select id="pay-method">
            <option>GCash</option>
            <option>Maya</option>
            <option>Credit / Debit Card</option>
        </select>
    </div>
    <button class="btn-submit" style="width:100%;" onclick="toast('Processing payment...')">Pay Now</button>
</div>

<?php require_once '../layout/footer.php'; ?>