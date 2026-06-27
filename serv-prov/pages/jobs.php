<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/role_meta.php';

$email    = $_SESSION['email'] ?? 'provider@veresc.com';
$name     = explode('@', $email)[0];
$uid      = $_SESSION['user_id'];
$initials = strtoupper(substr($name, 0, 2));

$pageTitle = $role === 'towing' ? 'Dispatch Board' : ($role === 'mechanic' ? 'My Jobs' : 'Job Queue');
?>
<?php require_once __DIR__ . '/../layout/header.php'; ?>
<?php require_once __DIR__ . '/../layout/sidebar.php'; ?>

<div class="main">
    <?php require_once __DIR__ . '/../layout/topbar.php'; ?>
    <div class="content">

        <div class="page-hero">
            <div>
                <h2 class="page-title"><?= $pageTitle ?></h2>
                <p class="page-sub">All active and pending jobs assigned to you.</p>
            </div>
            <a href="#" class="btn-primary"><i class="fa-solid fa-plus"></i> New Job</a>
        </div>

        <!-- Filter bar -->
        <div class="filter-bar">
            <button class="filter-btn active">All</button>
            <button class="filter-btn">Pending</button>
            <button class="filter-btn">Active</button>
            <button class="filter-btn">Done</button>
        </div>

        <!-- Jobs table -->
        <div class="panel">
            <div class="panel-head">
                <h3><?= $pageTitle ?></h3>
                <span class="badge badge-active">Live</span>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>#1042</td>
                        <td>John Dela Cruz</td>
                        <td><?= $role === 'towing' ? 'Tow — Mandaue City' : 'Oil Change + Filter' ?></td>
                        <td><?= date('M j, Y') ?></td>
                        <td><span class="badge badge-active">ACTIVE</span></td>
                        <td><a href="#" class="tbl-link">View</a></td>
                    </tr>
                    <tr>
                        <td>#1041</td>
                        <td>Maria Santos</td>
                        <td><?= $role === 'towing' ? 'Tow — Cebu City' : 'Brake Pad Replacement' ?></td>
                        <td><?= date('M j, Y') ?></td>
                        <td><span class="badge badge-pending">PENDING</span></td>
                        <td><a href="#" class="tbl-link">View</a></td>
                    </tr>
                    <tr>
                        <td>#1040</td>
                        <td>Carlos Mendoza</td>
                        <td><?= $role === 'towing' ? 'Tow — Lapu-Lapu' : 'Engine Diagnostic' ?></td>
                        <td><?= date('M j, Y', strtotime('-1 day')) ?></td>
                        <td><span class="badge badge-done">DONE</span></td>
                        <td><a href="#" class="tbl-link">View</a></td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
