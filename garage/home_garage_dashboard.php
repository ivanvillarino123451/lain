<?php
session_start();

// 1. Session Security Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'garage') {
    header("Location: login.php");
    exit();
}

// Database Connection Configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'mss';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Database Connection Failure: " . $conn->connect_error);
}

$current_user_id = $_SESSION['user_id'];
$user_email = $_SESSION['email'] ?? 'homegarage@vesesc.com';

// 2. Fetch or Lazy-Create Garage Business Entity Profile (Requirements 1, 2, 4)
$garage_query = $conn->prepare("SELECT id, business_name, operating_hours, physical_address, listing_bio, is_published FROM garages WHERE user_id = ?");
$garage_query->bind_param("i", $current_user_id);
$garage_query->execute();
$garage_result = $garage_query->get_result();

if ($garage_result->num_rows === 0) {
    // Lazy-Initialization for new Home Operators
    $init_stmt = $conn->prepare("INSERT INTO garages (user_id, business_name, physical_address) VALUES (?, 'My New Home Garage', 'Update Address')");
    $init_stmt->bind_param("i", $current_user_id);
    $init_stmt->execute();
    $garage_id = $init_stmt->insert_id;
    
    $garage_business_name = "My New Home Garage";
    $operating_hours = "7:00 AM - 6:00 PM (Mon-Sun)";
    $physical_address = "Update Address";
    $listing_bio = "";
    $is_published = 0;
} else {
    $garage_profile = $garage_result->fetch_assoc();
    $garage_id = $garage_profile['id'];
    $garage_business_name = $garage_profile['business_name'];
    $operating_hours = $garage_profile['operating_hours'];
    $physical_address = $garage_profile['physical_address'];
    $listing_bio = $garage_profile['listing_bio'];
    $is_published = $garage_profile['is_published'];
}

// 3. Form Submission Handling: Profile Updates (Requirements 1, 2, 4)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_update_profile'])) {
    $form_name = $_POST['business_name'];
    $form_hours = $_POST['operating_hours'];
    $form_address = $_POST['physical_address'];
    $form_bio = $_POST['listing_bio'];
    $form_publish = isset($_POST['is_published']) ? 1 : 0;

    $update_stmt = $conn->prepare("UPDATE garages SET business_name = ?, operating_hours = ?, physical_address = ?, listing_bio = ?, is_published = ? WHERE id = ?");
    $update_stmt->bind_param("ssssii", $form_name, $form_hours, $form_address, $form_bio, $form_publish, $garage_id);
    $update_stmt->execute();
    
    // Refresh variable contexts
    $garage_business_name = $form_name;
    $operating_hours = $form_hours;
    $physical_address = $form_address;
    $listing_bio = $form_bio;
    $is_published = $form_publish;
    echo "<script>alert('Marketplace Profile Successfully Updated!');</script>";
}

// 4. Form Submission Handling: Portfolio Image Uploads (Requirement 3)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['garage_photo_file'])) {
    $target_dir = "uploads/garages/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    $file_ext = pathinfo($_FILES["garage_photo_file"]["name"], PATHINFO_EXTENSION);
    $new_filename = "garage_" . $garage_id . "_" . time() . "." . $file_ext;
    $target_file = $target_dir . $new_filename;

    if (move_uploaded_file($_FILES["garage_photo_file"]["tmp_name"], $target_file)) {
        $img_stmt = $conn->prepare("INSERT INTO garage_photos (garage_id, image_url) VALUES (?, ?)");
        $img_stmt->bind_param("is", $garage_id, $target_file);
        $img_stmt->execute();
        echo "<script>alert('Photo Asset Staged & Saved Securely.');</script>";
    }
}

// 5. Form Submission Handling: Adding New Services (Requirement 5)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_add_service'])) {
    $srv_name = $_POST['service_name'];
    $srv_time = $_POST['estimated_time'];
    $srv_price = $_POST['flat_price'];

    $srv_stmt = $conn->prepare("INSERT INTO garage_services (garage_id, service_name, estimated_time, flat_price) VALUES (?, ?, ?, ?)");
    $srv_stmt->bind_param("issd", $garage_id, $srv_name, $srv_time, $srv_price);
    $srv_stmt->execute();
    echo "<script>alert('New Service Added Successfully!');</script>";
}

// 6. Metrics Aggregation Pipeline Counters
$count_pending = $conn->query("SELECT COUNT(*) as total FROM appointments WHERE garage_id = $garage_id AND status = 'Pending Approval'")->fetch_assoc()['total'];
$count_active = $conn->query("SELECT COUNT(*) as total FROM appointments WHERE garage_id = $garage_id AND status = 'In Progress'")->fetch_assoc()['total'];
$count_completed = $conn->query("SELECT COUNT(*) as total FROM appointments WHERE garage_id = $garage_id AND status = 'Completed'")->fetch_assoc()['total'];

// Daily Revenue Sum calculation 
$revenue_today = $conn->query("SELECT SUM(s.flat_price) as total FROM appointments a 
    JOIN garage_services s ON a.garage_id = s.garage_id 
    WHERE a.garage_id = $garage_id AND a.status = 'Completed' AND DATE(a.updated_at) = CURRENT_DATE()")->fetch_assoc()['total'] ?? 0.00;

// Gather Array Records for Frontend Dynamic Execution Loops (Requirements 6, 7, 8)
$appointments_array = [];
$appointments_query = $conn->query("SELECT id, vehicle_model, diagnosis_issue, status, progress_percent, (SELECT email FROM users WHERE id = customer_id) as client_email FROM appointments WHERE garage_id = $garage_id ORDER BY id DESC");
while ($row = $appointments_query->fetch_assoc()) {
    $appointments_array[] = [
        'id' => (int)$row['id'],
        'client' => $row['client_email'],
        'vehicle' => $row['vehicle_model'],
        'diagnosis' => $row['diagnosis_issue'],
        'status' => $row['status'],
        'progress' => (int)$row['progress_percent']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home Garage Dashboard | VESESC</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght=400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: #f8fafc; color: #0f172a; display: flex; min-height: 100vh; overflow-x: hidden; }

        /* SIDEBAR NAVIGATION CONTROL */
        .sidebar { width: 270px; background: #ffffff; padding: 32px 20px; display: flex; flex-direction: column; position: fixed; height: 100vh; border-right: 1px solid #e2e8f0; z-index: 10; }
        .sidebar .brand { font-size: 22px; font-weight: 800; margin-bottom: 36px; padding-left: 12px; color: #0f172a; text-transform: uppercase; }
        .sidebar .brand span.logo-text { color: #dc2626; font-weight: 900; }
        .sidebar .sub-brand { display: block; font-size: 10px; font-weight: 800; letter-spacing: 1.5px; color: #64748b; margin-top: 4px; }
        .sidebar-menu { list-style: none; display: flex; flex-direction: column; gap: 4px; }
        .sidebar-menu li button { width: 100%; background: none; border: none; cursor: pointer; text-align: left; color: #475569; padding: 12px 16px; border-radius: 12px; display: flex; align-items: center; gap: 12px; font-size: 14px; font-weight: 600; transition: all 0.2s ease; }
        .sidebar-menu li button:hover { background: #f1f5f9; color: #dc2626; }
        .sidebar-menu li.active button { background: #dc2626; color: #ffffff; box-shadow: 0 8px 20px rgba(220, 38, 38, 0.15); }
        .sidebar-menu li button i { font-size: 16px; width: 20px; text-align: center; }
        .logout-container { margin-top: auto; border-top: 1px solid #e2e8f0; padding-top: 20px; }
        .authenticated-lbl { font-size: 10px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px; padding-left: 12px; }
        .logout-btn { width: 100%; background: #ffffff; color: #0f172a !important; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px; display: flex; align-items: center; justify-content: center; gap: 10px; font-size: 14px; font-weight: 700; text-decoration: none; transition: all 0.2s ease; }
        .logout-btn:hover { background: #fef2f2 !important; border-color: #fca5a5 !important; color: #dc2626 !important; }

        /* WORKSPACE DISPLAY STRUCTURES */
        .main-content { margin-left: 270px; flex: 1; padding: 40px 48px; min-height: 100vh; }
        .header-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; }
        .header-bar h1 { font-size: 26px; font-weight: 800; color: #0f172a; }
        .user-profile-info { display: flex; align-items: center; gap: 10px; background: #ffffff; padding: 10px 18px; border-radius: 12px; border: 1px solid #e2e8f0; }
        .user-profile-info i { color: #dc2626; }
        .user-profile-info span { font-size: 13px; font-weight: 700; color: #334155; }
        .view-tab { display: none; }
        .view-tab.tab-active { display: block; animation: tabFadeIn 0.25s ease-out; }
        @keyframes tabFadeIn { from { opacity: 0; transform: translateY(3px); } to { opacity: 1; transform: translateY(0); } }

        /* METRICS PANELS STRIPS */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 32px; }
        .stat-card { background: #ffffff; padding: 24px; border-radius: 16px; display: flex; justify-content: space-between; align-items: center; border: 1px solid #e2e8f0; }
        .stat-card.featured-pending { background: #fff5f5; border-color: #fee2e2; }
        .stat-info h3 { font-size: 28px; font-weight: 800; color: #0f172a; }
        .stat-card.featured-pending .stat-info h3 { color: #b91c1c; }
        .stat-info p { font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase; }
        .stat-icon { width: 44px; height: 44px; background: #f8fafc; color: #64748b; border-radius: 12px; display: flex; align-items: center; justify-content: center; }
        .stat-card.featured-pending .stat-icon { background: #dc2626; color: #ffffff; }

        /* CORE GRID AND CARD STRUCTURES */
        .dashboard-layout { display: grid; grid-template-columns: 2fr 1fr; gap: 24px; }
        .content-card { background: #ffffff; border-radius: 16px; padding: 28px; border: 1px solid #e2e8f0; margin-bottom: 24px; }
        .content-card h2 { font-size: 13px; color: #0f172a; font-weight: 800; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; text-transform: uppercase; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; }
        .content-card h2 i { color: #dc2626; }
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; white-space: nowrap; }
        th { font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; padding: 12px 16px; border-bottom: 1px solid #e2e8f0; background: #f8fafc; }
        td { padding: 16px; font-size: 14px; border-bottom: 1px solid #f1f5f9; color: #334155; }
        
        /* ALERTS AND BADGES */
        .badge { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .badge.pending { background: #fef2f2; color: #b91c1c; }
        .badge.progress { background: #f0f9ff; color: #0369a1; }
        .badge.completed { background: #f0fdf4; color: #16a34a; }

        /* BUTTON LAYOUT CONTROLS */
        .action-flex { display: flex; gap: 6px; align-items: center; }
        .action-btn { padding: 8px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; border: 1px solid transparent; display: inline-flex; align-items: center; gap: 6px; }
        .btn-view { background: #dc2626; color: #ffffff; }
        .btn-black { background: #0f172a; color: #ffffff; }
        .btn-secondary { background: #ffffff; color: #475569; border-color: #cbd5e1; }
        .job-list { display: flex; flex-direction: column; gap: 12px; }
        .job-item { display: flex; flex-direction: column; gap: 8px; padding: 16px; border-radius: 12px; background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #dc2626; }

        /* FORMS DESIGN SYSTEM */
        .form-section-title { font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 800; margin: 24px 0 12px 0; display: block; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 12px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px; }
        .form-control { width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background: #ffffff; outline: none; }
        .form-control:focus { border-color: #dc2626; box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.08); }
        .grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
        .chat-box { border: 1px solid #e2e8f0; border-radius: 12px; height: 320px; overflow-y: auto; padding: 16px; background: #f8fafc; display: flex; flex-direction: column; }
        .chat-msg { margin-bottom: 12px; max-width: 75%; padding: 10px 14px; border-radius: 12px; font-size: 13px; line-height: 1.5; }
        .chat-msg.incoming { background: #ffffff; color: #0f172a; border: 1px solid #e2e8f0; align-self: flex-start; }
        .chat-msg.outgoing { background: #dc2626; color: #ffffff; align-self: flex-end; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="brand">
            <div>VES<span class="logo-text">ESC</span></div>
            <span class="sub-brand">GARAGE HUB</span>
        </div>
        <ul class="sidebar-menu">
            <li id="menu-dashboard" class="active"><button onclick="switchView('dashboard', 'Home Dashboard')"><i class="fa-solid fa-chart-pie"></i> <span>Dashboard</span></button></li>
            <li id="menu-registration"><button onclick="switchView('registration', 'Garage Listing Profile')"><i class="fa-solid fa-warehouse"></i> <span>Business Register</span></button></li>
            <li id="menu-services"><button onclick="switchView('services', 'Manage Services & Pricing')"><i class="fa-solid fa-tags"></i> <span>Rates & Pricing</span></button></li>
            <li id="menu-bookings"><button onclick="switchView('bookings', 'Job Bookings Management')"><i class="fa-solid fa-calendar-check"></i> <span>Bookings & Jobs</span></button></li>
            <li id="menu-comms"><button onclick="switchView('comms', 'Customer Messaging Console')"><i class="fa-solid fa-comments"></i> <span>Communications</span></button></li>
            <li id="menu-reviews"><button onclick="switchView('reviews', 'Ratings & Feedback Audit')"><i class="fa-solid fa-star"></i> <span>Reviews Audit</span></button></li>
        </ul>
        <div class="logout-container">
            <p class="authenticated-lbl">Authenticated</p>
            <p style="font-size: 11px; font-weight: 700; color: #475569; padding-left: 12px; margin-bottom: 12px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars($user_email); ?></p>
            <a href="logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> <span>Sign Out</span></a>
        </div>
    </div>

    <div class="main-content">
        <div class="header-bar">
            <div>
                <h1 id="main-view-title">Home Dashboard</h1>
                <p id="main-view-desc" style="font-size: 13px; color: #64748b; font-weight: 500; margin-top: 2px;">Track your service requests, tools, and ongoing garage operations.</p>
            </div>
            <div class="user-profile-info"><i class="fa-solid fa-house-chimney"></i> <span>Home Operator Node</span></div>
        </div>

        <div id="view-dashboard" class="view-tab tab-active">
            <div class="stats-grid">
                <div class="stat-card featured-pending">
                    <div class="stat-info"><h3 id="stat-pending"><?= $count_pending; ?></h3><p>Pending Tickets</p></div>
                    <div class="stat-icon"><i class="fa-solid fa-envelope-open-text"></i></div>
                </div>
                <div class="stat-card">
                    <div class="stat-info"><h3 id="stat-active"><?= $count_active; ?></h3><p>Active Repairs</p></div>
                    <div class="stat-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                </div>
                <div class="stat-card">
                    <div class="stat-info"><h3 id="stat-completed"><?= $count_completed; ?></h3><p>Completed Jobs</p></div>
                    <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
                </div>
                <div class="stat-card">
                    <div class="stat-info"><h3>₱<?= number_format($revenue_today, 2); ?></h3><p>Today's Total</p></div>
                    <div class="stat-icon"><i class="fa-solid fa-wallet"></i></div>
                </div>
            </div>

            <div class="dashboard-layout">
                <div class="content-card">
                    <h2><i class="fa-solid fa-list-check"></i> Live Repair Registry</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr><th>Client Name</th><th>Vehicle Model</th><th>Issue Diagnosis</th><th>Status</th><th>Action Control</th></tr>
                            </thead>
                            <tbody id="repair-table-body"></tbody>
                        </table>
                    </div>
                </div>
                <div class="content-card">
                    <h2><i class="fa-solid fa-calendar-day"></i> Active Jobs Progress</h2>
                    <div id="active-tasks-list" class="job-list"></div>
                </div>
            </div>
        </div>

        <div id="view-registration" class="view-tab">
            <div class="content-card">
                <h2><i class="fa-solid fa-id-card"></i> Register & Edit Marketplace Listing</h2>
                <form method="POST" action="">
                    <input type="hidden" name="action_update_profile" value="1">
                    <span class="form-section-title">Garage Business Core Identity</span>
                    <div class="grid-2">
                        <div class="form-group">
                            <label>Garage Business Name</label>
                            <input type="text" name="business_name" class="form-control" value="<?= htmlspecialchars($garage_business_name); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Set Operating Hours</label>
                            <input type="text" name="operating_hours" class="form-control" value="<?= htmlspecialchars($operating_hours); ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Residential Physical Address</label>
                        <input type="text" name="physical_address" class="form-control" value="<?= htmlspecialchars($physical_address); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Marketplace Public Listing Bio Description</label>
                        <textarea name="listing_bio" rows="3" class="form-control"><?= htmlspecialchars($listing_bio); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label style="display:flex; align-items:center; gap:8px;">
                            <input type="checkbox" name="is_published" value="1" <?= $is_published ? 'checked' : ''; ?> style="width:16px; height:16px;"> 
                            Publish Profile to Public Marketplace Listing Engine
                        </label>
                    </div>
                    <button type="submit" class="action-btn btn-view" style="width:100%; justify-content:center; padding:12px;"><i class="fa-solid fa-floppy-disk"></i> Save Marketplace Listing Data</button>
                </form>

                <span class="form-section-title">Visual Branding Portfolios</span>
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Upload Garage Photos Layout</label>
                        <div style="border: 2px dashed #cbd5e1; padding: 24px; text-align: center; border-radius: 12px; background: #f8fafc;">
                            <i class="fa-solid fa-cloud-arrow-up" style="font-size: 28px; color: #dc2626; margin-bottom: 8px;"></i>
                            <p style="font-size: 13px; font-weight: 600; color: #475569;">Select workshop layout files to append to profile portfolio</p>
                            <input type="file" name="garage_photo_file" required style="margin-top: 10px; font-size:12px;">
                            <button type="submit" class="action-btn btn-black" style="margin-top:14px; width:100%; justify-content:center;">Upload Selected Asset</button>
                        </div>
                    </div>
                </form>
                
                <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:12px; margin-top:16px;">
                    <?php
                    $photos_query = $conn->query("SELECT image_url FROM garage_photos WHERE garage_id = $garage_id");
                    while($photo = $photos_query->fetch_assoc()) {
                        echo '<div style="border-radius:8px; height:100px; background:url(\''.$photo['image_url'].'\') center/cover; border:1px solid #cbd5e1;"></div>';
                    }
                    ?>
                </div>
            </div>
        </div>

        <div id="view-services" class="view-tab">
            <div class="content-card">
                <h2><i class="fa-solid fa-hand-holding-dollar"></i> List Services & Pricing Matrix</h2>
                <div class="table-responsive" style="margin-bottom:24px;">
                    <table>
                        <thead>
                            <tr><th>Service Entity Name</th><th>Estimated Labor Time</th><th>Flat Price Rate</th></tr>
                        </thead>
                        <tbody>
                            <?php
                            $services_query = $conn->query("SELECT service_name, estimated_time, flat_price FROM garage_services WHERE garage_id = $garage_id");
                            if($services_query->num_rows === 0) {
                                echo '<tr><td colspan="3" style="text-align:center; color:#94a3b8;">No specific services defined yet. Append a variant below.</td></tr>';
                            }
                            while($srv = $services_query->fetch_assoc()) {
                                echo '<tr>';
                                echo '<td style="font-weight:700; color:#0f172a;">'.htmlspecialchars($srv['service_name']).'</td>';
                                echo '<td>'.htmlspecialchars($srv['estimated_time']).'</td>';
                                echo '<td style="color:#dc2626; font-weight:700;">₱'.number_format($srv['flat_price'], 2).'</td>';
                                echo '</tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <span class="form-section-title">Append New Service Variant</span>
                <form method="POST" action="">
                    <input type="hidden" name="action_add_service" value="1">
                    <div style="display:grid; grid-template-columns: 2fr 1fr 1fr auto; gap:12px; align-items:end;">
                        <div class="form-group" style="margin:0;">
                            <label>Service Description Name</label>
                            <input type="text" name="service_name" class="form-control" placeholder="e.g. Engine Flushing Check" required>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Labor Time Estimation</label>
                            <input type="text" name="estimated_time" class="form-control" placeholder="e.g. 2 Hours" required>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Flat Rate Price (PHP)</label>
                            <input type="number" step="0.01" name="flat_price" class="form-control" placeholder="1500.00" required>
                        </div>
                        <button type="submit" class="action-btn btn-black" style="padding:11px 16px;"><i class="fa-solid fa-plus"></i> Append Row</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="view-bookings" class="view-tab">
            <div class="content-card">
                <h2><i class="fa-solid fa-calendar-check"></i> Accept Customer Bookings & Manage Appointments</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>Customer Log ID</th><th>Vehicle Specification</th><th>Operation Target</th><th>Status Pipeline</th></tr>
                        </thead>
                        <tbody id="bookings-management-body"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="view-comms" class="view-tab">
            <div class="content-card">
                <h2><i class="fa-solid fa-comments"></i> Communicate with Customers</h2>
                <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;">
                    <div style="border-right: 1px solid #e2e8f0; padding-right: 16px;" id="chat-threads-target">
                        </div>
                    <div>
                        <div class="chat-box" id="active-chat-conversation-canvas">
                            <div style="text-align:center; color:#94a3b8; margin:auto; font-size:13px;">Select a thread from the workspace panel to open the conversation interface.</div>
                        </div>
                        <div style="display:none; gap:10px;" id="comms-input-rack">
                            <input type="hidden" id="comms-hidden-appointment-id">
                            <input type="text" id="comms-text-payload" class="form-control" placeholder="Type message response payload...">
                            <button class="action-btn btn-view" onclick="submitMessagePacket()">Send</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="view-reviews" class="view-tab">
            <div class="content-card">
                <h2><i class="fa-solid fa-star"></i> Receive Ratings & Marketplace Customer Reviews</h2>
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <?php
                    $reviews_query = $conn->query("SELECT r.rating_score, r.review_comment, r.created_at, (SELECT email FROM users WHERE id = r.customer_id) as client_name FROM reviews r WHERE r.garage_id = $garage_id ORDER BY r.id DESC");
                    if($reviews_query->num_rows === 0) {
                        echo '<div style="text-align:center; padding:30px; color:#94a3b8; font-size:13px;">No feedback logs published on the marketplace for this operator node yet.</div>';
                    }
                    while($rev = $reviews_query->fetch_assoc()) {
                        echo '<div style="padding: 20px; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff; border-left: 4px solid #f59e0b;">';
                        echo '<div style="display: flex; justify-content: space-between; margin-bottom: 8px;">';
                        echo '<h4 style="font-size: 14px; font-weight: 700; color:#0f172a;">'.htmlspecialchars($rev['client_name']).'</h4>';
                        echo '<span style="color: #f59e0b; font-size: 12px;"><i class="fa-solid fa-star"></i> ('.number_format($rev['rating_score'],1).')</span>';
                        echo '</div>';
                        echo '<p style="font-size: 13px; color: #475569; font-style: italic; line-height: 1.5;">"'.htmlspecialchars($rev['review_comment']).'"</p>';
                        echo '<small style="color:#94a3b8; font-size:10px; display:block; margin-top:6px;">Logged at: '.$rev['created_at'].'</small>';
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>
        </div>

    </div>

    <script>
        // Directly maps row entities from your SQL table array structure securely
        let repairRecords = <?= json_encode($appointments_array); ?>;

        function renderPipeline() {
            const tbody = document.getElementById('repair-table-body');
            const bookingsBody = document.getElementById('bookings-management-body');
            const tasksList = document.getElementById('active-tasks-list');
            const chatThreads = document.getElementById('chat-threads-target');
            
            if(tbody) tbody.innerHTML = '';
            if(bookingsBody) bookingsBody.innerHTML = '';
            if(tasksList) tasksList.innerHTML = '';
            if(chatThreads) chatThreads.innerHTML = '';

            let addedChatTracker = {};

            repairRecords.forEach(record => {
                let badgeClass = 'pending';
                let actionMarkup = '';

                // Generate active message sidebar loops on the fly
                if(!addedChatTracker[record.client]) {
                    addedChatTracker[record.client] = true;
                    const threadItem = document.createElement('div');
                    threadItem.style = "padding:12px; background:#fff5f5; border-radius:10px; border-left:4px solid #dc2626; cursor:pointer; margin-bottom:8px;";
                    threadItem.onclick = () => initChatCanvas(record.id, record.client);
                    threadItem.innerHTML = `<h4 style="font-size:13px; font-weight:700;">${record.client}</h4><p style="font-size:11px; color:#64748b;">Job Ticket Ref: #${record.id}</p>`;
                    if(chatThreads) chatThreads.appendChild(threadItem);
                }

                if (record.status === "Pending Approval") {
                    badgeClass = 'pending';
                    actionMarkup = `
                        <div class="action-flex">
                            <button onclick="commitDatabaseState(${record.id}, 'In Progress', ${record.progress})" class="action-btn btn-view">Accept</button>
                            <button onclick="commitDatabaseState(${record.id}, 'Declined', ${record.progress})" class="action-btn btn-secondary">Decline</button>
                        </div>
                    `;
                } else if (record.status === "In Progress") {
                    badgeClass = 'progress';
                    actionMarkup = `
                        <button onclick="commitDatabaseState(${record.id}, 'Completed', 100)" class="action-btn btn-black"><i class="fa-solid fa-circle-check"></i> Complete Task</button>
                    `;
                    
                    // Requirements 8: Service Milestone Percentage Adjustments
                    const taskItem = document.createElement('div');
                    taskItem.className = 'job-item';
                    taskItem.innerHTML = `
                        <div class="job-details">
                            <h4 style="display:flex; justify-content:space-between; align-items:center;">${record.diagnosis} <span style="color:#dc2626;">${record.progress}%</span></h4>
                            <p>${record.vehicle} • Milestone Progress Tracking</p>
                        </div>
                        <div style="display:flex; gap:6px; margin-top:8px;">
                            <button class="action-btn btn-secondary" style="padding:4px 10px; font-size:11px;" onclick="commitDatabaseState(${record.id}, 'In Progress', 25)">25%</button>
                            <button class="action-btn btn-secondary" style="padding:4px 10px; font-size:11px;" onclick="commitDatabaseState(${record.id}, 'In Progress', 50)">50%</button>
                            <button class="action-btn btn-secondary" style="padding:4px 10px; font-size:11px;" onclick="commitDatabaseState(${record.id}, 'In Progress', 75)">75%</button>
                        </div>
                    `;
                    if(tasksList) tasksList.appendChild(taskItem);
                } else {
                    badgeClass = 'completed';
                    actionMarkup = `<span style="font-size: 13px; font-weight:700; color:#16a34a;"><i class="fa-solid fa-check-double"></i> Archived Log</span>`;
                }

                if(tbody) {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `<td><b>${record.client}</b></td><td>${record.vehicle}</td><td style="font-style:italic;">${record.diagnosis}</td><td><span class="badge ${badgeClass}">${record.status}</span></td><td>${actionMarkup}</td>`;
                    tbody.appendChild(tr);
                }

                if(bookingsBody) {
                    const trMng = document.createElement('tr');
                    trMng.innerHTML = `<td><b>${record.client}</b></td><td>${record.vehicle}</td><td>${record.diagnosis}</td><td><span class="badge ${badgeClass}">${record.status} (${record.progress}%)</span></td>`;
                    bookingsBody.appendChild(trMng);
                }
            });
        }

        // Handles asynchronous execution transitions using fetch loops (Requirements 6, 8)
        function commitDatabaseState(appointmentId, statusTarget, progressTarget) {
            fetch('update_pipeline.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=${appointmentId}&status=${encodeURIComponent(statusTarget)}&progress=${progressTarget}`
            })
            .then(res => res.text())
            .then(() => {
                const targetIdx = repairRecords.findIndex(r => r.id === appointmentId);
                if(targetIdx !== -1) {
                    repairRecords[targetIdx].status = statusTarget;
                    repairRecords[targetIdx].progress = progressTarget;
                    renderPipeline();
                }
            });
        }

        // Requirements 9: Load Chat payload parameters dynamically via async intervals
        function initChatCanvas(appointmentId, clientEmail) {
            document.getElementById('comms-input-rack').style.display = 'flex';
            document.getElementById('comms-hidden-appointment-id').value = appointmentId;
            
            const canvas = document.getElementById('active-chat-conversation-canvas');
            canvas.innerHTML = '<div style="margin:auto; color:#94a3b8;">Fetching message streams...</div>';

            fetch(`get_messages.php?appointment_id=${appointmentId}`)
            .then(res => res.json())
            .then(messages => {
                canvas.innerHTML = '';
                messages.forEach(msg => {
                    const div = document.createElement('div');
                    // Check if sender ID corresponds to the logged user context
                    div.className = (msg.sender_id == <?= $current_user_id; ?>) ? 'chat-msg outgoing' : 'chat-msg incoming';
                    div.innerText = msg.message_text;
                    canvas.appendChild(div);
                });
                canvas.scrollTop = canvas.scrollHeight;
            });
        }

        function submitMessagePacket() {
            const appointmentId = document.getElementById('comms-hidden-appointment-id').value;
            const input = document.getElementById('comms-text-payload');
            if(!input.value.trim()) return;

            fetch('submit_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `appointment_id=${appointmentId}&message_text=${encodeURIComponent(input.value)}`
            })
            .then(() => {
                const canvas = document.getElementById('active-chat-conversation-canvas');
                const div = document.createElement('div');
                div.className = 'chat-msg outgoing';
                div.innerText = input.value;
                canvas.appendChild(div);
                input.value = '';
                canvas.scrollTop = canvas.scrollHeight;
            });
        }

        function switchView(tabKey, displayTitle) {
            document.querySelectorAll('.sidebar-menu li').forEach(item => item.classList.remove('active'));
            const currentItem = document.getElementById(`menu-${tabKey}`);
            if (currentItem) currentItem.classList.add('active');

            document.getElementById('main-view-title').innerText = displayTitle;
            
            const subTitleDesc = document.getElementById('main-view-desc');
            const subTitleDescriptions = {
                'dashboard': 'Track your service requests, tools, and ongoing garage operations.',
                'registration': 'Configure listing availability details, create descriptions, and upload portfolio pictures.',
                'services': 'Modify operational price thresholds, list core services, and establish labor timelines.',
                'bookings': 'Accept customer bookings, monitor scheduler timelines, and manage appointments live.',
                'comms': 'Communicate with customers directly through the marketplace messaging portal.',
                'reviews': 'Monitor feedback parameters and receive verified marketplace performance ratings.'
            };
            if(subTitleDesc) subTitleDesc.innerText = subTitleDescriptions[tabKey] || 'System Context Module.';

            ['dashboard', 'registration', 'services', 'bookings', 'comms', 'reviews'].forEach(key => {
                const element = document.getElementById(`view-${key}`);
                if(element) element.classList.remove('tab-active');
            });

            const targetedTabElement = document.getElementById(`view-${tabKey}`);
            if(targetedTabElement) targetedTabElement.classList.add('tab-active');
        }

        window.onload = renderPipeline;
    </script>
</body>
</html>