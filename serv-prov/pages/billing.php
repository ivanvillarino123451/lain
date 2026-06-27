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
?>
<?php require_once __DIR__ . '/../layout/header.php'; ?>
<?php require_once __DIR__ . '/../layout/sidebar.php'; ?>

<div class="main">
    <?php require_once __DIR__ . '/../layout/topbar.php'; ?>
    <div class="content">

        <div class="page-hero">
            <div>
                <h2 class="page-title">Billing</h2>
                <p class="page-sub">Track invoices, payments, and revenue.</p>
            </div>
            <a href="#" class="btn-primary"><i class="fa-solid fa-file-invoice"></i> New Invoice</a>
        </div>

        <div class="stats-grid" style="margin-bottom:24px;">
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-peso-sign"></i></div>
                <div><div class="stat-value">₱48,200</div><div class="stat-label">Revenue This Month</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                <div><div class="stat-value">24</div><div class="stat-label">Invoices Sent</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
                <div><div class="stat-value">19</div><div class="stat-label">Paid</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-clock"></i></div>
                <div><div class="stat-value">5</div><div class="stat-label">Unpaid</div></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><h3>Recent Invoices</h3><a href="#">View all</a></div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $invoices = [
                        ['inv'=>'INV-2024-024','cust'=>'John Dela Cruz', 'svc'=>'Oil Change',        'amt'=>'₱850',  'status'=>'done'],
                        ['inv'=>'INV-2024-023','cust'=>'Maria Santos',   'svc'=>'Brake Replacement', 'amt'=>'₱3,200','status'=>'pending'],
                        ['inv'=>'INV-2024-022','cust'=>'Carlos Mendoza', 'svc'=>'Engine Diagnostic', 'amt'=>'₱1,500','status'=>'done'],
                        ['inv'=>'INV-2024-021','cust'=>'Ana Reyes',      'svc'=>'Tire Rotation',     'amt'=>'₱600',  'status'=>'active'],
                    ];
                    foreach ($invoices as $inv): ?>
                    <tr>
                        <td><strong><?= $inv['inv'] ?></strong></td>
                        <td><?= htmlspecialchars($inv['cust']) ?></td>
                        <td><?= htmlspecialchars($inv['svc']) ?></td>
                        <td><?= $inv['amt'] ?></td>
                        <td><span class="badge badge-<?= $inv['status'] ?>"><?= strtoupper($inv['status']==='done'?'PAID':($inv['status']==='pending'?'UNPAID':'PARTIAL')) ?></span></td>
                        <td><a href="#" class="tbl-link">Download</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
