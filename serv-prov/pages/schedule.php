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
                <h2 class="page-title">Schedule</h2>
                <p class="page-sub">Your upcoming appointments and bookings.</p>
            </div>
            <a href="#" class="btn-primary"><i class="fa-solid fa-plus"></i> Add Appointment</a>
        </div>

        <!-- Week strip -->
        <div class="week-strip">
            <?php
            $days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
            $today = (int)date('w');
            for ($i = 0; $i < 7; $i++):
                $date = date('j', strtotime("+$i days"));
                $active = $i === 0 ? 'week-day active' : 'week-day';
            ?>
            <div class="<?= $active ?>">
                <span class="wd-name"><?= $days[($today + $i) % 7] ?></span>
                <span class="wd-num"><?= $date ?></span>
            </div>
            <?php endfor; ?>
        </div>

        <!-- Schedule list -->
        <div class="panel">
            <div class="panel-head"><h3>Today's Schedule — <?= date('F j, Y') ?></h3></div>

            <?php
            $slots = [
                ['time'=>'8:00 AM',  'customer'=>'John Dela Cruz',  'service'=>'Oil Change',          'badge'=>'active'],
                ['time'=>'10:00 AM', 'customer'=>'Maria Santos',    'service'=>'Brake Inspection',    'badge'=>'pending'],
                ['time'=>'1:00 PM',  'customer'=>'Carlos Mendoza',  'service'=>'Engine Diagnostic',   'badge'=>'pending'],
                ['time'=>'3:30 PM',  'customer'=>'Ana Reyes',       'service'=>'Tire Rotation',       'badge'=>'done'],
            ];
            foreach ($slots as $s): ?>
            <div class="activity-item">
                <div class="sched-time"><?= $s['time'] ?></div>
                <div class="activity-dot dot-red"><i class="fa-solid fa-calendar-check"></i></div>
                <div class="activity-text">
                    <strong><?= htmlspecialchars($s['customer']) ?></strong>
                    <br><small><?= htmlspecialchars($s['service']) ?></small>
                </div>
                <span class="badge badge-<?= $s['badge'] ?>"><?= strtoupper($s['badge']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
