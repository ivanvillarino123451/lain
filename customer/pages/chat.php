<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../data/fetch_shops.php';

$current_page  = 'chat';
$page_title    = 'Messages';
$hero_title    = 'Messages';
$hero_subtitle = 'Chat directly with service providers.';
require_once '../layout/header.php';
?>

<div class="sec-hd"><h2>💬 Messages</h2></div>
<div class="chat-box">
    <div class="chat-sidebar">
        <?php foreach ($shops as $s): ?>
        <div class="chat-user" onclick="switchChat('<?= htmlspecialchars($s['name']) ?>')">
            <i class="fa-solid fa-circle" style="color:#22c55e; font-size:8px;"></i>
            <?= htmlspecialchars($s['name']) ?>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="chat-main">
        <div class="chat-msgs" id="chat-messages-container">
            <div class="msg in">Hello! How can we help you today?</div>
        </div>
        <div class="chat-input">
            <input type="text" id="chat-input-text" placeholder="Type a message...">
            <button class="btn-submit" style="padding:6px 14px;" onclick="sendMessage()">Send</button>
        </div>
    </div>
</div>

<script>
function switchChat(name) {
    document.getElementById('chat-messages-container').innerHTML =
        `<div class="msg in">You're now chatting with ${name}. How can we help?</div>`;
}
function sendMessage() {
    const inp = document.getElementById('chat-input-text');
    if (!inp.value.trim()) return;
    document.getElementById('chat-messages-container').innerHTML +=
        `<div class="msg out">${inp.value}</div>`;
    inp.value = '';
}
</script>

<?php require_once '../layout/footer.php'; ?>