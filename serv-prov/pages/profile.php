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
                <h2 class="page-title">Profile</h2>
                <p class="page-sub">Manage your account information.</p>
            </div>
            <button class="btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
        </div>

        <div class="two-col">

            <!-- Profile card -->
            <div class="panel" style="padding:30px; display:flex; flex-direction:column; align-items:center; gap:14px;">
                <div style="width:72px;height:72px;border-radius:50%;background:var(--red);color:#fff;
                            display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:800;">
                    <?= $initials ?>
                </div>
                <div style="text-align:center;">
                    <h3 style="font-size:16px;font-weight:700;"><?= htmlspecialchars(ucfirst($name)) ?></h3>
                    <p style="font-size:12px;color:var(--sub);"><?= htmlspecialchars($meta['label']) ?></p>
                    <p style="font-size:12px;color:var(--sub);"><?= htmlspecialchars($email) ?></p>
                </div>
                <div style="display:flex;gap:10px;margin-top:4px;">
                    <span class="badge badge-active">VERIFIED</span>
                    <span class="badge badge-active">ACTIVE</span>
                </div>
            </div>

            <!-- Edit form -->
            <div class="panel" style="padding:24px;">
                <h3 style="font-size:14px;font-weight:700;margin-bottom:20px;">Edit Information</h3>
                <div style="display:flex;flex-direction:column;gap:14px;">
                    <?php
                    $fields = [
                        ['label'=>'Full Name',     'type'=>'text',  'val'=>ucfirst($name)],
                        ['label'=>'Email Address', 'type'=>'email', 'val'=>$email],
                        ['label'=>'Phone Number',  'type'=>'tel',   'val'=>'+63 912 345 6789'],
                        ['label'=>'Business Name', 'type'=>'text',  'val'=>ucfirst($name)."'s ".htmlspecialchars($meta['label'])],
                        ['label'=>'Address',       'type'=>'text',  'val'=>'Cebu City, Philippines'],
                    ];
                    foreach ($fields as $f): ?>
                    <div>
                        <label style="font-size:11px;font-weight:600;color:var(--sub);display:block;margin-bottom:5px;">
                            <?= $f['label'] ?>
                        </label>
                        <input type="<?= $f['type'] ?>" value="<?= htmlspecialchars($f['val']) ?>"
                               style="width:100%;padding:10px 13px;border-radius:10px;border:1px solid var(--border);
                                      font-family:Poppins,sans-serif;font-size:13px;background:var(--bg);color:var(--text);outline:none;">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
