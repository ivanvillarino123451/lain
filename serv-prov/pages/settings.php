<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/role_meta.php';

$email    = $_SESSION['email'] ?? 'provider@veresc.com';
$name     = explode('@', $email)[0];
$uid      = $_SESSION['user_id'];
$initials = strtoupper(substr($name, 0, 2));
?>
<?php require_once __DIR__ . '/../layout/header.php'; ?>
<?php require_once __DIR__ . '/../layout/sidebar.php'; ?>

<div class="main">
    <?php require_once __DIR__ . '/../layout/topbar.php'; ?>
    <div class="content">

        <div class="page-hero">
            <div>
                <h2 class="page-title">Settings</h2>
                <p class="page-sub">Configure your preferences and account options.</p>
            </div>
        </div>

        <div class="two-col">

            <!-- Notifications -->
            <div class="panel">
                <div class="panel-head"><h3>Notifications</h3></div>
                <div style="padding:16px 22px;display:flex;flex-direction:column;gap:0;">
                    <?php
                    $notifs = [
                        ['label'=>'New job requests',         'on'=>true],
                        ['label'=>'Job status updates',       'on'=>true],
                        ['label'=>'Customer messages',        'on'=>true],
                        ['label'=>'Payment received',         'on'=>true],
                        ['label'=>'Weekly summary email',     'on'=>false],
                        ['label'=>'Promotional notifications','on'=>false],
                    ];
                    foreach ($notifs as $n): ?>
                    <div class="activity-item" style="padding:12px 0;">
                        <div class="activity-text"><?= htmlspecialchars($n['label']) ?></div>
                        <label style="display:flex;align-items:center;cursor:pointer;">
                            <input type="checkbox" <?= $n['on'] ? 'checked' : '' ?>
                                   style="width:16px;height:16px;accent-color:var(--red);cursor:pointer;">
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Security -->
            <div class="panel">
                <div class="panel-head"><h3>Security</h3></div>
                <div style="padding:20px 22px;display:flex;flex-direction:column;gap:14px;">
                    <?php
                    $pwFields = ['Current Password','New Password','Confirm New Password'];
                    foreach ($pwFields as $pw): ?>
                    <div>
                        <label style="font-size:11px;font-weight:600;color:var(--sub);display:block;margin-bottom:5px;">
                            <?= $pw ?>
                        </label>
                        <input type="password" placeholder="••••••••"
                               style="width:100%;padding:10px 13px;border-radius:10px;border:1px solid var(--border);
                                      font-family:Poppins,sans-serif;font-size:13px;background:var(--bg);color:var(--text);outline:none;">
                    </div>
                    <?php endforeach; ?>
                    <button class="btn-primary" style="margin-top:4px;">Update Password</button>
                </div>
            </div>

            <!-- Preferences -->
            <div class="panel">
                <div class="panel-head"><h3>Preferences</h3></div>
                <div style="padding:16px 22px;display:flex;flex-direction:column;gap:0;">
                    <?php
                    $prefs = [
                        ['label'=>'Show dashboard on login', 'on'=>true],
                        ['label'=>'Auto-accept job requests','on'=>false],
                        ['label'=>'Dark mode (coming soon)', 'on'=>false],
                    ];
                    foreach ($prefs as $p): ?>
                    <div class="activity-item" style="padding:12px 0;">
                        <div class="activity-text"><?= htmlspecialchars($p['label']) ?></div>
                        <label style="display:flex;align-items:center;cursor:pointer;">
                            <input type="checkbox" <?= $p['on'] ? 'checked' : '' ?>
                                   style="width:16px;height:16px;accent-color:var(--red);cursor:pointer;">
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Danger zone -->
            <div class="panel">
                <div class="panel-head"><h3 style="color:var(--red);">Danger Zone</h3></div>
                <div style="padding:20px 22px;display:flex;flex-direction:column;gap:10px;">
                    <p style="font-size:12px;color:var(--sub);">These actions are irreversible. Please proceed with caution.</p>
                    <button style="padding:10px 16px;border-radius:10px;border:1.5px solid var(--border);
                                   background:#fff;color:var(--text);font-size:12px;font-weight:600;cursor:pointer;
                                   font-family:Poppins,sans-serif;text-align:left;">
                        <i class="fa-solid fa-eye-slash" style="color:var(--red);margin-right:8px;"></i>
                        Deactivate Account
                    </button>
                    <button style="padding:10px 16px;border-radius:10px;border:1.5px solid var(--red);
                                   background:rgba(198,31,45,0.06);color:var(--red);font-size:12px;font-weight:600;
                                   cursor:pointer;font-family:Poppins,sans-serif;text-align:left;">
                        <i class="fa-solid fa-trash" style="margin-right:8px;"></i>
                        Delete Account
                    </button>
                </div>
            </div>

        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
