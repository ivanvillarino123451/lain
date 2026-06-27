<?php
// serv-prov/pages/dashboard.php
// ─────────────────────────────────────────────────────────────
// Bootstrap: auth guard → role meta → user vars → DB stats
// ─────────────────────────────────────────────────────────────
require_once __DIR__ . '/../config/auth.php';       // session, db, role validation
require_once __DIR__ . '/../config/role_meta.php';  // $roleMeta, $meta

$email    = $_SESSION['email'] ?? 'provider@veresc.com';
$name     = explode('@', $email)[0];
$uid      = $_SESSION['user_id'];
$initials = strtoupper(substr($name, 0, 2));

require_once __DIR__ . '/../data/stats.php';         // $stats[]
require_once __DIR__ . '/../data/activity.php';      // $activities[]
require_once __DIR__ . '/../data/quick_actions.php'; // $actions[]
?>

<?php require_once __DIR__ . '/../layout/header.php'; ?>
<?php require_once __DIR__ . '/../layout/sidebar.php'; ?>

    <!-- ── Main ── -->
    <div class="main">

        <?php require_once __DIR__ . '/../layout/topbar.php'; ?>

        <div class="content">

            <!-- Greeting banner -->
            <div class="greeting">
                <p class="greeting-eye">VERESC Vehicle Services Platform</p>
                <h1>Hello, <span><?= htmlspecialchars(ucfirst($name)) ?>!</span></h1>
                <p><?= htmlspecialchars($meta['greeting']) ?></p>
            </div>

            <!-- Stat cards -->
            <div class="stats-grid">
                <?php foreach ($meta['cards'] as $card):
                    $val = $stats[$card['key']] ?? 0;
                ?>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fa-solid <?= $card['icon'] ?>"></i></div>
                    <div>
                        <div class="stat-value"><?= htmlspecialchars((string)$val) ?></div>
                        <div class="stat-label"><?= htmlspecialchars($card['label']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Two-column panels -->
            <div class="two-col">

                <!-- Recent Activity -->
                <div class="panel">
                    <div class="panel-head">
                        <h3>Recent Activity</h3>
                        <a href="#">View all</a>
                    </div>
                    <?php foreach ($activities as $a): ?>
                    <div class="activity-item">
                        <div class="activity-dot <?= $a['dot'] ?>">
                            <i class="fa-solid <?= $a['icon'] ?>"></i>
                        </div>
                        <div class="activity-text"><?= htmlspecialchars($a['text']) ?></div>
                        <?php if ($a['badge']): ?>
                            <span class="badge badge-<?= $a['badge'] ?>"><?= strtoupper($a['badge']) ?></span>
                        <?php endif; ?>
                        <div class="activity-time"><?= $a['time'] ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Quick Actions -->
                <div class="panel">
                    <div class="panel-head"><h3>Quick Actions</h3></div>
                    <div class="quick-grid">
                        <?php foreach ($actions as $a): ?>
                        <a class="quick-btn" href="<?= $a['href'] ?>">
                            <i class="fa-solid <?= $a['icon'] ?>"></i>
                            <?= htmlspecialchars($a['label']) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div><!-- /.two-col -->

        </div><!-- /.content -->
    </div><!-- /.main -->

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
