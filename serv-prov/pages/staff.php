<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/role_meta.php';

$email    = $_SESSION['email'] ?? 'provider@veresc.com';
$name     = explode('@', $email)[0];
$uid      = $_SESSION['user_id'];
$initials = strtoupper(substr($name, 0, 2));

if ($role === 'mechanic') {
    header("Location: dashboard.php"); exit();
}

$pageTitle = $role === 'towing' ? 'Drivers' : 'Staff';
?>
<?php require_once __DIR__ . '/../layout/header.php'; ?>
<?php require_once __DIR__ . '/../layout/sidebar.php'; ?>

<div class="main">
    <?php require_once __DIR__ . '/../layout/topbar.php'; ?>
    <div class="content">

        <div class="page-hero">
            <div>
                <h2 class="page-title"><?= $pageTitle ?></h2>
                <p class="page-sub">Manage your team members and their availability.</p>
            </div>
            <a href="#" class="btn-primary"><i class="fa-solid fa-user-plus"></i> Add <?= $pageTitle === 'Drivers' ? 'Driver' : 'Staff' ?></a>
        </div>

        <div class="stats-grid" style="grid-template-columns: repeat(3,1fr); margin-bottom:24px;">
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                <div><div class="stat-value">8</div><div class="stat-label">Total <?= $pageTitle ?></div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
                <div><div class="stat-value">6</div><div class="stat-label">On Duty</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-moon"></i></div>
                <div><div class="stat-value">2</div><div class="stat-label">Off Duty</div></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><h3><?= $pageTitle ?> List</h3></div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Jobs Today</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $staffList = [
                        ['name'=>'Miguel Torres',   'role'=> $role==='towing'?'Driver':'Lead Mechanic', 'status'=>'active',  'jobs'=>4],
                        ['name'=>'Rosa Villanueva', 'role'=> $role==='towing'?'Driver':'Mechanic',      'status'=>'active',  'jobs'=>3],
                        ['name'=>'Ben Aquino',      'role'=> $role==='towing'?'Driver':'Mechanic',      'status'=>'pending', 'jobs'=>2],
                        ['name'=>'Liza Fernandez',  'role'=> $role==='towing'?'Dispatcher':'Service Advisor', 'status'=>'done','jobs'=>0],
                    ];
                    foreach ($staffList as $s): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div class="role-avatar" style="width:30px;height:30px;font-size:11px;flex-shrink:0;">
                                    <?= strtoupper(substr($s['name'],0,2)) ?>
                                </div>
                                <?= htmlspecialchars($s['name']) ?>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($s['role']) ?></td>
                        <td><span class="badge badge-<?= $s['status'] ?>"><?= strtoupper($s['status']) ?></span></td>
                        <td><?= $s['jobs'] ?></td>
                        <td><a href="#" class="tbl-link">Manage</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
