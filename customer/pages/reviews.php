<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../actions/form_handlers.php';
require_once '../data/fetch_shops.php';

$current_page  = 'reviews';
$page_title    = 'Leave a Review';
$hero_title    = 'Leave a Review';
$hero_subtitle = 'Share your experience with a provider.';
require_once '../layout/header.php';
?>

<div class="sec-hd"><h2>⭐ Leave a Review</h2></div>
<div style="background:#fff; padding:20px; border-radius:12px; border:1px solid var(--border); max-width:500px;">
    <form method="POST" action="">
        <input type="hidden" name="action_submit_review" value="1">
        <div class="form-group">
            <label>Provider</label>
            <select name="review_garage_id">
                <?php foreach ($shops as $s): ?>
                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Rating</label>
            <select name="rating_score">
                <option value="5">5 Stars — Excellent</option>
                <option value="4">4 Stars — Good</option>
                <option value="3">3 Stars — Average</option>
                <option value="2">2 Stars — Poor</option>
                <option value="1">1 Star — Very Poor</option>
            </select>
        </div>
        <div class="form-group">
            <label>Your Review</label>
            <textarea name="review_text" rows="3" placeholder="Share your experience..."></textarea>
        </div>
        <button type="submit" class="btn-submit" style="width:100%;">Submit Review</button>
    </form>
</div>

<?php require_once '../layout/footer.php'; ?>