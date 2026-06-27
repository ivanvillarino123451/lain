<?php
session_start();
include("../config/db.php"); 
$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $role = $_POST['role'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $fullname = $_POST['fullname'] ?? '';

    if (!empty($role) && !empty($email) && !empty($password)) {
        
       
        $uppercase = preg_match('@[A-Z]@', $password);
        $lowercase = preg_match('@[a-z]@', $password);
        $number    = preg_match('@[0-9]@', $password);
        $special   = preg_match('@[^\w]@', $password);

        if(!$uppercase || !$lowercase || !$number || !$special || strlen($password) < 8) {
            $message = "Password does not meet strength requirements.";
            $message_type = "error";
        } else {
            try {
             
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
                $check_stmt->execute([':email' => $email]);

                if ($check_stmt->fetch()) {
                    $message = "This email address is already registered.";
                    $message_type = "error";
                } else {
                   
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            
                    $vehicle_type = $_POST['vehicle_type'] ?? null;
                    $brand = $_POST['brand'] ?? null;

                 
                    $sql = "INSERT INTO users (role, email, password, fullname, vehicle_type, brand) 
                            VALUES (:role, :email, :password, :fullname, :vehicle_type, :brand)";
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([
                        ':role'         => $role,
                        ':email'        => $email,
                        ':password'     => $hashed_password,
                        ':fullname'     => $fullname,
                        ':vehicle_type' => $vehicle_type,
                        ':brand'        => $brand
                    ]);

                  
                    $_SESSION['register_success'] = "Registration successful! You can now log in.";
                    header("Location: login.php");
                    exit();
                }
            } catch (PDOException $e) {
                $message = "Database Error: " . $e->getMessage();
                $message_type = "error";
            }
        }
    } else {
        $message = "Please fill up all required fields.";
        $message_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VERESC REGISTRATION</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>

    <div class="split-wrapper">

        <div class="left-panel">
            <div class="left-panel-bg"></div>
            <div class="left-watermark">VERESC</div>

            <div class="corner-accent tl"></div>
            <div class="corner-accent br"></div>

            <div class="left-brand">VE<span>R</span>ESC</div>

            <div class="left-content">
                <p class="eyebrow">Vehicle Service Platform</p>
                <h1>Create your<br><span>Account</span></h1>
                <p>Join VERESC and connect with vehicle owners, mechanics, repair shops, and towing services near you.</p>
            </div>
        </div>

        <div class="right-panel">
            <div class="header">
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert-box <?php echo $message_type; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form id="registerForm" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" enctype="multipart/form-data">
                <div class="input-group">
                    <label>Select Role</label>
                    <div class="role-grid">
                        <div class="role-card" onclick="selectRole(this,'owner')">
                            <i class="fa-solid fa-car"></i>
                            <span>Vehicle Owner</span>
                        </div>
                        <div class="role-card" onclick="selectRole(this,'repair')">
                            <i class="fa-solid fa-screwdriver-wrench"></i>
                            <span>Repair Shop</span>
                        </div>
                        <div class="role-card" onclick="selectRole(this,'garage')">
                            <i class="fa-solid fa-warehouse"></i>
                            <span>Home Garage</span>
                        </div>
                        <div class="role-card" onclick="selectRole(this,'towing')">
                            <i class="fa-solid fa-truck"></i>
                            <span>Towing</span>
                        </div>
                        <div class="role-card" onclick="selectRole(this,'mechanic')">
                            <i class="fa-solid fa-user-gear"></i>
                            <span>Mechanic</span>
                        </div>
                        <div class="role-card" onclick="selectRole(this,'admin')">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span>Admin</span>
                        </div>
                    </div>
                    <input type="hidden" id="role" name="role">
                </div>

                <div id="dynamicFields">
                    <div class="placeholder-box">
                        <i class="fa-solid fa-hand-pointer"></i>
                        <p>Your registration form will appear here.</p>
                    </div>
                </div>

                <button type="submit">CREATE ACCOUNT</button>
            </form>

            <div class="bottom-text">
                Already have an account? <a href="login.php">Sign In</a>
            </div>
        </div>

    </div>

    <script>
        function selectRole(card, role) {
            document.querySelectorAll(".role-card").forEach(item => item.classList.remove("selected"));
            card.classList.add("selected");
            document.getElementById("role").value = role;
            showFields();
        }

        function togglePasswordVisibility() {
            const passwordInput = document.getElementById("passwordField");
            const toggleIcon = document.getElementById("passwordToggleIcon");
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                toggleIcon.classList.remove("fa-eye");
                toggleIcon.classList.add("fa-eye-slash");
            } else {
                passwordInput.type = "password";
                toggleIcon.classList.remove("fa-eye-slash");
                toggleIcon.classList.add("fa-eye");
            }
        }

        function validatePassword() {
            const password = document.getElementById("passwordField").value;
            
            const criteria = {
                length: password.length >= 8,
                uppercase: /[A-Z]/.test(password),
                lowercase: /[a-z]/.test(password),
                number: /[0-9]/.test(password),
                symbol: /[^A-Za-z0-9]/.test(password)
            };

            updateCriterionDisplay("req-length", criteria.length);
            updateCriterionDisplay("req-upper", criteria.uppercase);
            updateCriterionDisplay("req-lower", criteria.lowercase);
            updateCriterionDisplay("req-number", criteria.number);
            updateCriterionDisplay("req-symbol", criteria.symbol);

            return criteria.length && criteria.uppercase && criteria.lowercase && criteria.number && criteria.symbol;
        }

        function updateCriterionDisplay(elementId, isValid) {
            const element = document.getElementById(elementId);
            if (!element) return;
            
            const icon = element.querySelector("i");
            if (isValid) {
                element.classList.add("valid");
                icon.className = "fa-solid fa-circle-check";
            } else {
                element.classList.remove("valid");
                icon.className = "fa-solid fa-circle-xmark";
            }
        }

        function showFields() {
            const role = document.getElementById("role").value;
            const container = document.getElementById("dynamicFields");
            let html = "";

            const passwordHTML = `
                <div class="password-wrapper">
                    <input type="password" id="passwordField" name="password" placeholder="Password" oninput="validatePassword()" required>
                    <i class="fa-solid fa-eye password-toggle" id="passwordToggleIcon" onclick="togglePasswordVisibility()"></i>
                </div>
                <div class="password-strength-checklist">
                    <div class="requirement" id="req-length"><i class="fa-solid fa-circle-xmark"></i> At least 8 characters</div>
                    <div class="requirement" id="req-upper"><i class="fa-solid fa-circle-xmark"></i> At least 1 uppercase letter</div>
                    <div class="requirement" id="req-lower"><i class="fa-solid fa-circle-xmark"></i> At least 1 lowercase letter</div>
                    <div class="requirement" id="req-number"><i class="fa-solid fa-circle-xmark"></i> At least 1 number</div>
                    <div class="requirement" id="req-symbol"><i class="fa-solid fa-circle-xmark"></i> At least 1 special character (@, #, $, etc.)</div>
                </div>
            `;

            switch (role) {
                case "owner":
                    html = `
                    <input type="text" name="fullname" placeholder="Full Name" required>
                    <input type="email" name="email" placeholder="Email Address" required>
                    ${passwordHTML}
                    <input type="text" name="vehicle_type" placeholder="Vehicle Type (e.g., Sedan, SUV)" required>
                    <input type="text" name="brand" placeholder="Brand (e.g., Toyota, Honda)" required>
                    `;
                    break;
                case "repair":
                    html = `
                    <input type="text" name="business_name" placeholder="Registered Business Name" required>
                    <input type="email" name="email" placeholder="Business Email" required>
                    ${passwordHTML}
                    <textarea name="address" placeholder="Complete Address" required></textarea>
                    <input type="text" name="specializations" placeholder="List of Specializations (e.g., Engine, Transmission, Electrical)" required>
                    <span class="field-label">Legalities (Upload Business Permit / License)</span>
                    <input type="file" name="legalities_doc" required>
                    `;
                    break;
                case "garage":
                    html = `
                    <input type="text" name="garage_name" placeholder="Home Garage Name" required>
                    <input type="email" name="email" placeholder="Email" required>
                    ${passwordHTML}
                    <textarea name="address" placeholder="Complete Residential Address" required></textarea>
                    <input type="number" name="capacity" placeholder="Capacity / Number of service slots" min="1" required>
                    <span class="field-label">Permit Document</span>
                    <input type="file" name="permit_doc" required>
                    `;
                    break;
                case "towing":
                    html = `
                    <input type="text" name="company_name" placeholder="Company Name" required>
                    <input type="email" name="email" placeholder="Company Email" required>
                    ${passwordHTML}
                    <select name="towing_type" required>
                        <option selected disabled value="">Select Towing Type</option>
                        <option value="flat-bed">Flat Bed</option>
                        <option value="wheel-lift">Wheel Lift</option>
                    </select>
                    <input type="text" name="max_weight" placeholder="Maximum Weight Capacity (e.g., 4 Tons)" required>
                    <span class="field-label">Permit Document</span>
                    <input type="file" name="permit_doc" required>
                    `;
                    break;
                case "mechanic":
                    html = `
                    <input type="text" name="fullname" placeholder="Full Name" required>
                    <input type="email" name="email" placeholder="Email" required>
                    ${passwordHTML}
                    <input type="text" name="specialties" placeholder="Skill Specialties (e.g., Brake Systems, Tuning)" required>
                    <input type="number" name="experience_years" placeholder="Years of Experience" min="0" required>
                    <span class="field-label">Trust & Safety (Upload Certification)</span>
                    <input type="file" name="certification_doc" required>
                    `;
                    break;
                case "admin":
                    html = `
                    <input type="email" name="email" placeholder="Admin Email" required>
                    ${passwordHTML}
                    <input type="password" name="secret_key" placeholder="Secret Key" required>
                    `;
                    break;
            }

            container.innerHTML = html;
            if(role !== "") validatePassword();
        }

        document.getElementById("registerForm").addEventListener("submit", function(e) {
            const role = document.getElementById("role").value;
            if (role === "") {
                e.preventDefault();
                alert("Please select a role first.");
                return;
            }

            if (!validatePassword()) {
                e.preventDefault();
                alert("Please satisfy all password criteria to create a secure strong account.");
                return;
            }
        });

        showFields();

        document.querySelectorAll(".role-card").forEach((card, index) => {
            card.style.opacity = "0";
            card.style.transform = "translateY(20px)";
            setTimeout(() => {
                card.style.transition = "all .45s ease";
                card.style.opacity = "1";
                card.style.transform = "translateY(0px)";
            }, index * 90);
        });
    </script>

</body>
</html>

<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        html, body {
            width: 100%;
            height: 100%;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .alert-box {
            padding: 12px 16px;
            margin-bottom: 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 500;
            text-align: center;
        }
        .alert-box.error {
            background-color: #fde8e8;
            color: #e53e3e;
            border: 1px solid #fecaca;
        }

        .password-wrapper {
            position: relative;
            width: 100%;
        }
        .password-wrapper input {
            padding-right: 45px;
            margin-bottom: 6px;
        }
        .password-toggle {
            position: absolute;
            right: 16px;
            top: 20px;
            color: #c61f2d;
            cursor: pointer;
            opacity: 0.7;
            transition: 0.2s;
        }
        .password-toggle:hover {
            opacity: 1;
        }

        .password-strength-checklist {
            background: rgba(198, 31, 45, 0.03);
            border: 1px solid rgba(198, 31, 45, 0.1);
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 14px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            text-align: left;
        }
        .requirement {
            font-size: 11.5px;
            color: #e53e3e;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        .requirement i {
            font-size: 13px;
        }
        .requirement.valid {
            color: #137333;
        }

        .split-wrapper {
            display: flex;
            width: 960px;
            min-height: 600px;
            max-height: 92vh;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 30px 80px rgba(198, 31, 45, 0.18);
        }

        .left-panel {
            width: 42%;
            flex-shrink: 0;
            background: #1a0005;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 44px 38px;
            overflow: hidden;
        }

        .left-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(
                160deg,
                rgba(198, 31, 45, 0.55) 0%,
                rgba(100, 0, 10, 0.75) 50%,
                rgba(10, 0, 2, 0.92) 100%
            );
            z-index: 1;
        }

        .left-panel-bg {
            position: absolute;
            inset: 0;
            z-index: 0;
            background:
                radial-gradient(ellipse at 20% 30%, rgba(198,31,45,0.4) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 70%, rgba(120,0,15,0.6) 0%, transparent 60%),
                radial-gradient(ellipse at 50% 50%, rgba(60,0,8,0.8) 0%, transparent 80%);
            background-color: #0d0003;
        }

        .left-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 130px;
            font-weight: 900;
            color: rgba(198, 31, 45, 0.08);
            letter-spacing: 10px;
            white-space: nowrap;
            z-index: 1;
            pointer-events: none;
            user-select: none;
        }

        .left-brand {
            position: absolute;
            top: 36px;
            left: 38px;
            z-index: 2;
            color: #ffffff;
            letter-spacing: 8px;
            font-size: 13px;
            font-weight: 700;
        }

        .left-brand span { color: #c61f2d; }

        .left-content { position: relative; z-index: 2; }

        .left-content .eyebrow {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 5px;
            color: rgba(255,255,255,0.55);
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .left-content h1 {
            font-size: 38px;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.15;
            margin-bottom: 18px;
        }

        .left-content h1 span { color: #c61f2d; }

        .left-content p {
            font-size: 13.5px;
            color: rgba(255,255,255,0.55);
            line-height: 1.7;
            max-width: 260px;
        }

        .corner-accent {
            position: absolute;
            width: 80px;
            height: 80px;
            border-color: rgba(198,31,45,0.35);
            border-style: solid;
            z-index: 2;
        }
        .corner-accent.tl { top: 22px; left: 22px; border-width: 2px 0 0 2px; border-radius: 6px 0 0 0; }
        .corner-accent.br { bottom: 22px; right: 22px; border-width: 0 2px 2px 0; border-radius: 0 0 6px 0; }

        .right-panel {
            flex: 1;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            padding: 44px 42px 36px;
        }

        .right-panel::-webkit-scrollbar { width: 6px; }
        .right-panel::-webkit-scrollbar-thumb { background: #c61f2d; border-radius: 20px; }

        .header { margin-bottom: 26px; }

        label {
            display: block;
            margin-bottom: 12px;
            font-weight: 600;
            font-size: 13px;
            color: #c61f2d;
        }

        .field-label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 500;
            color: #c61f2d;
        }

        .input-group { margin-bottom: 4px; }

        .role-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 22px;
        }

        .role-card {
            background: #ffffff;
            border: 2px solid rgba(198, 31, 45, 0.2);
            border-radius: 13px;
            padding: 12px 8px;
            cursor: pointer;
            transition: .3s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 8px;
            color: #c61f2d;
        }

        .role-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(198, 31, 45, 0.14);
            border-color: #c61f2d;
        }

        .role-card.selected {
            background: #c61f2d;
            color: #ffffff;
            border-color: #c61f2d;
        }

        .role-card i { font-size: 20px; }
        .role-card span { font-size: 11px; font-weight: 600; line-height: 1.2; }

        input, textarea, select {
            width: 100%;
            padding: 13px 16px;
            margin-bottom: 14px;
            border: 2px solid rgba(198, 31, 45, 0.15);
            border-radius: 12px;
            background: #ffffff;
            font-size: 14px;
            transition: .3s;
            color: #c61f2d;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #c61f2d;
            box-shadow: 0 0 0 3px rgba(198, 31, 45, 0.1);
        }

        textarea { resize: none; min-height: 90px; }

        input[type="file"] {
            background: #ffffff;
            color: #c61f2d;
            padding: 10px;
            cursor: pointer;
            border: 2px dashed rgba(198,31,45,0.3);
        }

        input[type="file"]::file-selector-button {
            background: #c61f2d;
            color: #ffffff;
            border: none;
            padding: 5px 10px;
            border-radius: 7px;
            margin-right: 10px;
            cursor: pointer;
            font-weight: 500;
            font-size: 13px;
        }

        ::placeholder { color: rgba(198, 31, 45, 0.38); }

        .placeholder-box {
            padding: 32px;
            text-align: center;
            border: 2px dashed rgba(198, 31, 45, 0.3);
            border-radius: 16px;
            background: rgba(198, 31, 45, 0.02);
        }

        .placeholder-box i {
            font-size: 38px;
            color: #c61f2d;
            margin-bottom: 12px;
        }

        .placeholder-box p {
            color: #c61f2d;
            font-size: 14px;
            font-weight: 500;
        }

        button[type="submit"] {
            width: 100%;
            padding: 15px;
            margin-top: 16px;
            border: 2px solid #c61f2d;
            border-radius: 50px;
            background: #c61f2d;
            color: #ffffff;
            font-size: 14px;
            letter-spacing: 2px;
            font-weight: 700;
            cursor: pointer;
            transition: .3s;
        }

        button[type="submit"]:hover {
            background: #ffffff;
            color: #c61f2d;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(198, 31, 45, 0.2);
        }

        .bottom-text {
            margin-top: 22px;
            text-align: center;
            font-size: 13px;
            color: rgba(198, 31, 45, 0.7);
        }

        .bottom-text a {
            color: #c61f2d;
            text-decoration: none;
            font-weight: 700;
        }

        .bottom-text a:hover { text-decoration: underline; }

        @media (max-width: 900px) {
            .split-wrapper {
                flex-direction: column;
                width: 94%;
                max-height: none;
                border-radius: 22px;
            }

            .left-panel {
                width: 100%;
                min-height: 220px;
                padding: 32px 30px;
                justify-content: flex-end;
            }

            .left-content h1 { font-size: 28px; }
            .left-watermark { font-size: 80px; }

            .right-panel {
                padding: 32px 28px 28px;
                overflow-y: visible;
            }
        }

        @media (max-width: 480px) {
            .role-grid { grid-template-columns: repeat(2, 1fr); }
            .left-content h1 { font-size: 24px; }
        }
    </style>