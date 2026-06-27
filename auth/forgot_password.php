<?php
session_start();
require_once "../config/db.php";

$step = isset($_GET['step']) ? $_GET['step'] : 'request';
$token = isset($_GET['token']) ? $_GET['token'] : '';
$message = "";
$error = "";

// ── STEP 1: User submits their email ──────────────────────────────────────────
if ($_SERVER["REQUEST_METHOD"] == "POST" && $step === 'request') {
    $email = trim($_POST['email']);

    $stmt = $conn->prepare(
        "SELECT * FROM users WHERE email = ? AND status = 'active' AND role IN ('customer','mechanic')"
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Generate a secure token and expiry (1 hour from now)
        $resetToken  = bin2hex(random_bytes(32));
        $tokenExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Store token in session (replace with DB column in production)
        // In production: ALTER TABLE users ADD reset_token VARCHAR(64), ADD reset_token_expiry DATETIME;
        // Then: UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?
        $_SESSION['reset_token']        = $resetToken;
        $_SESSION['reset_token_expiry'] = $tokenExpiry;
        $_SESSION['reset_user_id']      = $user['id'];

        // In production, send this link via email (PHPMailer / mail())
        // For demo, we redirect directly with the token
        $resetLink = "forgot_password.php?step=reset&token=" . $resetToken;

        // ── Uncomment below to send a real email ────────────────────────────
        // $subject = "Password Reset – Auto Repair Service";
        // $body    = "Click the link to reset your password (valid 1 hour):\n\n$resetLink";
        // mail($email, $subject, $body);
        // ────────────────────────────────────────────────────────────────────

        $message = "A password reset link has been generated. 
                    <a href='$resetLink' style='color:#667eea;font-weight:600;'>Click here to reset</a> 
                    (In production this would be sent to your email.)";
    } else {
        // Vague message on purpose to prevent email enumeration
        $message = "If that email is registered, a reset link has been sent.";
    }
}

// ── STEP 2: User lands on reset form via token ────────────────────────────────
if ($step === 'reset' && $token) {
    if (
        !isset($_SESSION['reset_token']) ||
        $_SESSION['reset_token'] !== $token ||
        strtotime($_SESSION['reset_token_expiry']) < time()
    ) {
        $error = "This reset link is invalid or has expired. Please request a new one.";
        $step  = 'expired';
    }
}

// ── STEP 3: User submits new password ────────────────────────────────────────
if ($_SERVER["REQUEST_METHOD"] == "POST" && $step === 'reset') {
    $token         = trim($_POST['token']);
    $newPassword   = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];

    if (
        !isset($_SESSION['reset_token']) ||
        $_SESSION['reset_token'] !== $token ||
        strtotime($_SESSION['reset_token_expiry']) < time()
    ) {
        $error = "Invalid or expired token. Please request a new reset link.";
    } elseif (strlen($newPassword) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif ($newPassword !== $confirmPassword) {
        $error = "Passwords do not match.";
    } else {
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $userId         = $_SESSION['reset_user_id'];

        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashedPassword, $userId]);

        // Invalidate the token
        unset($_SESSION['reset_token'], $_SESSION['reset_token_expiry'], $_SESSION['reset_user_id']);

        $step    = 'success';
        $message = "Your password has been reset successfully!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password – Auto Repair Service</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 450px;
            width: 100%;
            overflow: hidden;
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── Header ── */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }

        .header .icon-wrap {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
        }

        .header i { font-size: 36px; }
        .header h2 { font-size: 26px; margin-bottom: 8px; }
        .header p  { font-size: 14px; opacity: 0.9; }

        /* ── Progress steps ── */
        .steps {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
        }

        .step-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: rgba(255,255,255,0.4);
            transition: background 0.3s;
        }

        .step-dot.active { background: white; }

        /* ── Form area ── */
        .form-container { padding: 40px 30px; }

        /* ── Alerts ── */
        .alert {
            padding: 14px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            align-items: flex-start;
            font-size: 14px;
            line-height: 1.5;
        }

        .alert-error {
            background: #fff0f0;
            color: #c0392b;
            border-left: 4px solid #c0392b;
        }

        .alert-success {
            background: #f0fff4;
            color: #27ae60;
            border-left: 4px solid #27ae60;
        }

        .alert-info {
            background: #f0f4ff;
            color: #3a56c5;
            border-left: 4px solid #667eea;
        }

        /* ── Form fields ── */
        .form-group { margin-bottom: 20px; }

        label {
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 6px;
            display: block;
            color: #333;
        }

        .input-wrapper { position: relative; }

        .input-wrapper i.field-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #667eea;
        }

        input[type="email"],
        input[type="password"],
        input[type="text"] {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border-radius: 10px;
            border: 2px solid #e0e0e0;
            font-size: 15px;
            transition: border-color 0.25s;
        }

        input:focus {
            outline: none;
            border-color: #667eea;
        }

        /* ── Password strength ── */
        .strength-bar {
            height: 4px;
            border-radius: 2px;
            margin-top: 6px;
            background: #e0e0e0;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            border-radius: 2px;
            width: 0%;
            transition: width 0.4s, background 0.4s;
        }

        .strength-label {
            font-size: 12px;
            margin-top: 4px;
            color: #888;
        }

        /* ── Toggle password eye ── */
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
        }

        /* ── Submit button ── */
        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: box-shadow 0.25s, transform 0.15s;
        }

        .btn-submit:hover {
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
            transform: translateY(-1px);
        }

        .btn-submit:active { transform: translateY(0); }

        /* ── Success icon animation ── */
        .success-icon {
            text-align: center;
            margin-bottom: 20px;
        }

        .success-icon i {
            font-size: 64px;
            color: #27ae60;
            animation: popIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        @keyframes popIn {
            from { transform: scale(0); opacity: 0; }
            to   { transform: scale(1); opacity: 1; }
        }

        /* ── Footer link ── */
        .footer-link {
            text-align: center;
            margin-top: 25px;
            font-size: 14px;
            color: #666;
        }

        .footer-link a {
            color: #667eea;
            font-weight: 600;
            text-decoration: none;
        }

        .footer-link a:hover { text-decoration: underline; }

        /* ── Hint text ── */
        .hint {
            font-size: 13px;
            color: #888;
            margin-top: 6px;
        }
    </style>
</head>

<body>
<div class="container">

    <!-- ═══════════════════════════════════════════════ HEADER -->
    <div class="header">
        <div class="icon-wrap">
            <?php if ($step === 'success'): ?>
                <i class="fas fa-check-circle"></i>
            <?php elseif ($step === 'reset'): ?>
                <i class="fas fa-key"></i>
            <?php else: ?>
                <i class="fas fa-lock-open"></i>
            <?php endif; ?>
        </div>

        <?php if ($step === 'request' || $step === 'expired'): ?>
            <h2>Forgot Password?</h2>
            <p>No worries, we'll get you back in.</p>
        <?php elseif ($step === 'reset'): ?>
            <h2>Set New Password</h2>
            <p>Choose a strong password for your account.</p>
        <?php else: ?>
            <h2>All Done!</h2>
            <p>Your password has been updated.</p>
        <?php endif; ?>

        <!-- Progress dots -->
        <div class="steps">
            <div class="step-dot <?= in_array($step, ['request','expired']) ? 'active' : '' ?>"></div>
            <div class="step-dot <?= $step === 'reset' ? 'active' : '' ?>"></div>
            <div class="step-dot <?= $step === 'success' ? 'active' : '' ?>"></div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════ FORM AREA -->
    <div class="form-container">

        <!-- ── REQUEST STEP ────────────────────────────────── -->
        <?php if ($step === 'request'): ?>

            <?php if ($message): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle" style="margin-top:2px;flex-shrink:0;"></i>
                    <span><?= $message ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="forgot_password.php?step=request">
                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope field-icon"></i>
                        <input type="email" name="email"
                               placeholder="Enter your registered email"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               required>
                    </div>
                    <p class="hint">We'll generate a reset link for your account.</p>
                </div>

                <button class="btn-submit" type="submit">
                    <i class="fas fa-paper-plane"></i> Send Reset Link
                </button>
            </form>

            <div class="footer-link">
                Remembered it?
                <a href="login.php"><i class="fas fa-arrow-left" style="font-size:12px;"></i> Back to Login</a>
            </div>

        <!-- ── RESET STEP ──────────────────────────────────── -->
        <?php elseif ($step === 'reset'): ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;flex-shrink:0;"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="forgot_password.php?step=reset" id="resetForm">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="form-group">
                    <label>New Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock field-icon"></i>
                        <input type="password" name="new_password" id="new_password"
                               placeholder="At least 8 characters" required minlength="8">
                        <i class="fas fa-eye toggle-password" id="toggleNew"></i>
                    </div>
                    <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                    <p class="strength-label" id="strengthLabel">Enter a password</p>
                </div>

                <div class="form-group">
                    <label>Confirm New Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock field-icon"></i>
                        <input type="password" name="confirm_password" id="confirm_password"
                               placeholder="Re-enter password" required>
                        <i class="fas fa-eye toggle-password" id="toggleConfirm"></i>
                    </div>
                    <p class="hint" id="matchHint" style="color:#888;"></p>
                </div>

                <button class="btn-submit" type="submit">
                    <i class="fas fa-shield-alt"></i> Reset Password
                </button>
            </form>

            <div class="footer-link">
                <a href="forgot_password.php"><i class="fas fa-arrow-left" style="font-size:12px;"></i> Request a new link</a>
            </div>

        <!-- ── EXPIRED STEP ────────────────────────────────── -->
        <?php elseif ($step === 'expired'): ?>

            <div class="alert alert-error">
                <i class="fas fa-clock" style="margin-top:2px;flex-shrink:0;"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>

            <a href="forgot_password.php" class="btn-submit" style="text-decoration:none;display:flex;">
                <i class="fas fa-redo"></i> Request New Link
            </a>

            <div class="footer-link">
                <a href="login.php"><i class="fas fa-arrow-left" style="font-size:12px;"></i> Back to Login</a>
            </div>

        <!-- ── SUCCESS STEP ────────────────────────────────── -->
        <?php elseif ($step === 'success'): ?>

            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>

            <div class="alert alert-success">
                <i class="fas fa-check" style="margin-top:2px;flex-shrink:0;"></i>
                <span>Your password has been reset successfully. You can now sign in with your new password.</span>
            </div>

            <a href="login.php" class="btn-submit" style="text-decoration:none;display:flex;">
                <i class="fas fa-sign-in-alt"></i> Go to Login
            </a>

        <?php endif; ?>

    </div><!-- /.form-container -->
</div><!-- /.container -->

<script>
// ── Toggle password visibility ────────────────────────────────────────────────
function makeToggle(toggleId, inputId) {
    const btn   = document.getElementById(toggleId);
    const input = document.getElementById(inputId);
    if (!btn || !input) return;
    btn.addEventListener('click', () => {
        input.type = input.type === 'password' ? 'text' : 'password';
        btn.classList.toggle('fa-eye-slash');
    });
}
makeToggle('toggleNew',     'new_password');
makeToggle('toggleConfirm', 'confirm_password');

// ── Password strength meter ───────────────────────────────────────────────────
const pwInput      = document.getElementById('new_password');
const strengthFill = document.getElementById('strengthFill');
const strengthLabel = document.getElementById('strengthLabel');

if (pwInput) {
    pwInput.addEventListener('input', function () {
        const val = this.value;
        let score = 0;
        if (val.length >= 8)               score++;
        if (/[A-Z]/.test(val))             score++;
        if (/[0-9]/.test(val))             score++;
        if (/[^A-Za-z0-9]/.test(val))      score++;

        const levels = [
            { pct: '0%',   color: '#e0e0e0', label: 'Enter a password' },
            { pct: '25%',  color: '#e74c3c', label: 'Weak' },
            { pct: '50%',  color: '#e67e22', label: 'Fair' },
            { pct: '75%',  color: '#f1c40f', label: 'Good' },
            { pct: '100%', color: '#27ae60', label: 'Strong 💪' },
        ];

        const lvl = val.length === 0 ? levels[0] : levels[score] || levels[1];
        strengthFill.style.width      = lvl.pct;
        strengthFill.style.background = lvl.color;
        strengthLabel.textContent     = lvl.label;
        strengthLabel.style.color     = lvl.color;
    });
}

// ── Password match hint ───────────────────────────────────────────────────────
const confirmInput = document.getElementById('confirm_password');
const matchHint    = document.getElementById('matchHint');

if (confirmInput) {
    confirmInput.addEventListener('input', function () {
        if (!this.value) { matchHint.textContent = ''; return; }
        if (this.value === pwInput.value) {
            matchHint.textContent = '✓ Passwords match';
            matchHint.style.color = '#27ae60';
        } else {
            matchHint.textContent = '✗ Passwords do not match';
            matchHint.style.color = '#e74c3c';
        }
    });
}
</script>

</body>
</html>