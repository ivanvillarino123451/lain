    <?php
    // mechanic/index.php — Main Dashboard Entry
    session_start();

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mechanic') {
        header("Location: ../auth/login.php");
        exit;
    }   

    require_once __DIR__ . '/../config/db.php';
    include 'includes/header.php';
    // $mechanic, $mechanic_id, $isOnline are set in header.php
    ?>

        <div class="page-content">

            <!-- Stats Row -->
            <?php include 'includes/stats.php'; ?>

            <!-- Active Job Banner (if any) -->
            <?php include 'includes/active_job.php'; ?>

            <!-- Main grid: Pending requests + Earnings -->
            <div class="section-grid">
                <?php include 'includes/pending_requests.php'; ?>
                <div>
                    <?php include 'includes/earnings_summary.php'; ?>

                    <!-- Quick Profile Card -->
                    <div class="card fade-in" style="margin-top:1.25rem;">
                        <div class="card-header">
                            <div class="card-title"><i class="fas fa-id-card"></i> My Profile</div>
                            <a href="pages/profile.php" class="card-action">Edit →</a>
                        </div>
                        <div class="profile-card">
                            <div class="profile-avatar">
                                <?php if ($mechanic['profile_photo']): ?>
                                    <img src="../<?= htmlspecialchars($mechanic['profile_photo']) ?>" alt="avatar">
                                <?php else: ?>
                                    <?= $initials ?>
                                <?php endif; ?>
                            </div>
                            <div class="profile-meta">
                                <div class="p-name"><?= htmlspecialchars($mechanic['full_name']) ?></div>
                                <div class="p-role">
                                    <?= htmlspecialchars($mechanic['workshop_name'] ?: 'Independent Mechanic') ?>
                                    <?php if ($isVerified): ?> · <span style="color:var(--green);">✓ Verified</span><?php endif; ?>
                                </div>
                                <div class="p-info">
                                    <i class="fas fa-phone"></i>
                                    <?= htmlspecialchars($mechanic['phone'] ?: 'No phone') ?>
                                </div>
                                <div class="p-info">
                                    <i class="fas fa-briefcase"></i>
                                    <?= $mechanic['experience_years'] ?> year<?= $mechanic['experience_years'] != 1 ? 's' : '' ?> experience
                                </div>
                            </div>
                        </div>

                        <!-- Specialties -->
                        <?php
                        $sStmt = $conn->prepare("SELECT specialty_name FROM mechanic_specialties WHERE mechanic_id = ?");
                        $sStmt->execute([$mechanic_id]);
                        $specialties = $sStmt->fetchAll(PDO::FETCH_COLUMN);
                        ?>
                        <?php if ($specialties): ?>
                        <div class="specialty-tags" style="padding-top:0;border-top:1px solid var(--border);">
                            <?php foreach ($specialties as $s): ?>
                                <span class="specialty-tag">⚙️ <?= htmlspecialchars($s) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent jobs full width -->
            <div class="section-grid full">
                <?php include 'includes/recent_history.php'; ?>
            </div>

        </div><!-- /.page-content -->

    <?php include 'includes/footer.php'; ?>
