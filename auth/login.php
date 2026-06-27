<?php
session_start();
include("../config/db.php");

$message = "";
$message_type = "";

if (isset($_SESSION['register_success'])) {
    $message = $_SESSION['register_success'];
    $message_type = "success";
    unset($_SESSION['register_success']);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($email) && !empty($password)) {
        try {
            // No role filter — just find by email
            $stmt = $conn->prepare("SELECT id, email, password, role FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email']   = $user['email'];
                $_SESSION['role']    = strtolower($user['role']);

                $role = strtolower($user['role']);

                // All service providers go to one dashboard
                $providerRoles = ['repair', 'garage', 'towing', 'mechanic'];

                if (in_array($role, $providerRoles)) {
                    header("Location: ../serv-prov/pages/dashboard.php");
                } elseif ($role === 'owner') {
                    header("Location: ../customer/pages/marketplace.php");
                } elseif ($role === 'admin') {
                    header("Location: ../admin/admin_dashboard.php");
                } else {
                    header("Location: ../dashboard.php");
                }
                exit();

            } else {
                $message = "Invalid email or password.";
                $message_type = "error";
            }
        } catch (PDOException $e) {
            $message = "Database Error: " . $e->getMessage();
            $message_type = "error";
        }
    } else {
        $message = "Please fill in your email and password.";
        $message_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VERESC LOGIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }

        html, body {
            width:100%; height:100%; background:#f0f0f0;
            display:flex; align-items:center; justify-content:center; min-height:100vh;
        }

        .alert-box {
            padding:12px 16px; margin-bottom:16px; border-radius:12px;
            font-size:13px; font-weight:500; text-align:center;
        }
        .alert-box.success { background:#e6f4ea; color:#137333; border:1px solid #ceead6; }
        .alert-box.error   { background:#fde8e8; color:#e53e3e; border:1px solid #fecaca; }

        .split-wrapper {
            display:flex; width:860px; min-height:560px; max-height:92vh;
            border-radius:28px; overflow:hidden;
            box-shadow:0 30px 80px rgba(198,31,45,0.18);
        }

        /* Left panel */
        .left-panel {
            width:42%; flex-shrink:0; background:#1a0005;
            position:relative; display:flex; flex-direction:column;
            justify-content:flex-end; padding:44px 38px; overflow:hidden;
        }
        .left-panel::before {
            content:''; position:absolute; inset:0;
            background:linear-gradient(160deg,rgba(198,31,45,.55) 0%,rgba(100,0,10,.75) 50%,rgba(10,0,2,.92) 100%);
            z-index:1;
        }
        .left-panel-bg {
            position:absolute; inset:0; z-index:0;
            background:
                radial-gradient(ellipse at 20% 30%,rgba(198,31,45,.4) 0%,transparent 60%),
                radial-gradient(ellipse at 80% 70%,rgba(120,0,15,.6) 0%,transparent 60%),
                radial-gradient(ellipse at 50% 50%,rgba(60,0,8,.8) 0%,transparent 80%);
            background-color:#0d0003;
        }
        .left-watermark {
            position:absolute; top:50%; left:50%;
            transform:translate(-50%,-50%) rotate(-30deg);
            font-size:130px; font-weight:900; color:rgba(198,31,45,.08);
            letter-spacing:10px; white-space:nowrap; z-index:1;
            pointer-events:none; user-select:none;
        }
        .left-brand {
            position:absolute; top:36px; left:38px; z-index:2;
            color:#fff; letter-spacing:8px; font-size:13px; font-weight:700;
        }
        .left-brand span { color:#c61f2d; }
        .left-content { position:relative; z-index:2; }
        .left-content .eyebrow {
            font-size:11px; font-weight:600; letter-spacing:5px;
            color:rgba(255,255,255,.55); text-transform:uppercase; margin-bottom:14px;
        }
        .left-content h1 { font-size:38px; font-weight:800; color:#fff; line-height:1.15; margin-bottom:18px; }
        .left-content h1 span { color:#c61f2d; }
        .left-content p  { font-size:13.5px; color:rgba(255,255,255,.55); line-height:1.7; max-width:260px; }
        .corner-accent { position:absolute; width:80px; height:80px; border-color:rgba(198,31,45,.35); border-style:solid; z-index:2; }
        .corner-accent.tl { top:22px; left:22px; border-width:2px 0 0 2px; border-radius:6px 0 0 0; }
        .corner-accent.br { bottom:22px; right:22px; border-width:0 2px 2px 0; border-radius:0 0 6px 0; }

        /* Right panel */
        .right-panel {
            flex:1; background:#fff; display:flex; flex-direction:column;
            padding:44px 42px 36px; overflow-y:auto;
        }
        .right-panel::-webkit-scrollbar { width:6px; }
        .right-panel::-webkit-scrollbar-thumb { background:#c61f2d; border-radius:20px; }

        .login-title {
            margin-bottom:28px;
        }
        .login-title h2 { font-size:22px; font-weight:800; color:#2d0a0e; margin-bottom:4px; }
        .login-title p  { font-size:13px; color:rgba(45,10,14,.5); }

        label {
            display:block; margin-bottom:8px;
            font-weight:600; font-size:13px; color:#c61f2d;
        }
        .field-group { margin-bottom:16px; }

        input[type="email"], input[type="password"], input[type="text"] {
            width:100%; padding:13px 16px;
            border:2px solid rgba(198,31,45,.15); border-radius:12px;
            background:#fff; font-size:14px; transition:.3s; color:#2d0a0e;
        }
        input:focus { outline:none; border-color:#c61f2d; box-shadow:0 0 0 3px rgba(198,31,45,.1); }
        ::placeholder { color:rgba(198,31,45,.38); }

        .password-wrapper { position:relative; }
        .password-wrapper input { padding-right:45px; }
        .password-toggle {
            position:absolute; right:16px; top:50%; transform:translateY(-50%);
            color:#c61f2d; cursor:pointer; opacity:.7; transition:.2s; font-size:14px;
        }
        .password-toggle:hover { opacity:1; }

        .forgot-link {
            display:block; text-align:right; margin-top:8px;
            font-size:12px; color:#c61f2d; text-decoration:none; font-weight:500;
        }
        .forgot-link:hover { text-decoration:underline; }

        button[type="submit"] {
            width:100%; padding:15px; margin-top:6px;
            border:2px solid #c61f2d; border-radius:50px;
            background:#c61f2d; color:#fff;
            font-size:14px; letter-spacing:2px; font-weight:700;
            cursor:pointer; transition:.3s;
        }
        button[type="submit"]:hover {
            background:#fff; color:#c61f2d;
            transform:translateY(-2px); box-shadow:0 8px 20px rgba(198,31,45,.2);
        }

        .bottom-text { margin-top:22px; text-align:center; font-size:13px; color:rgba(198,31,45,.7); }
        .bottom-text a { color:#c61f2d; text-decoration:none; font-weight:700; }
        .bottom-text a:hover { text-decoration:underline; }

        /* Responsive */
        @media (max-width:860px) {
            .split-wrapper { flex-direction:column; width:94%; max-height:none; border-radius:22px; }
            .left-panel { width:100%; min-height:180px; padding:32px 30px; }
            .left-content h1 { font-size:26px; }
            .left-watermark  { font-size:80px; }
            .right-panel { padding:32px 28px 28px; overflow-y:visible; }
        }
    </style>
</head>
<body>

<div class="split-wrapper">

    <!-- Left -->
    <div class="left-panel">
        <div class="left-panel-bg"></div>
        <div class="left-watermark">VERESC</div>
        <div class="corner-accent tl"></div>
        <div class="corner-accent br"></div>
        <div class="left-brand">VE<span>R</span>ESC</div>
        <div class="left-content">
            <p class="eyebrow">Vehicle Services Platform</p>
            <h1>Welcome<br><span>Back!</span></h1>
            <p>Sign in to your VERESC account and continue managing your vehicle services, repairs, and more.</p>
        </div>
    </div>

    <!-- Right -->
    <div class="right-panel">

        <div class="login-title">
            <h2>Sign In</h2>
            <p>Enter your credentials to access your dashboard.</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert-box <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">

            <div class="field-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                       placeholder="Enter your email" required
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>

            <div class="field-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password"
                           placeholder="Enter your password" required>
                    <i class="fa-solid fa-eye password-toggle" id="toggleIcon"
                       onclick="togglePw()"></i>
                </div>
                <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
            </div>

            <button type="submit">LOGIN</button>
        </form>

        <div class="bottom-text">
            Don't have an account? <a href="register.php">Sign Up</a>
        </div>

    </div>
</div>

<script>
function togglePw() {
    const input = document.getElementById('password');
    const icon  = document.getElementById('toggleIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>

</body>
</html>