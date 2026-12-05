<?php
session_start();
require_once 'config/database.php';
require_once 'config/mail.php';

// Auto-check and create required verification columns if missing
try {
    $columns = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('is_verified', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN is_verified TINYINT(1) DEFAULT 0");
    }
    if (!in_array('otp_code', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN otp_code VARCHAR(6) NULL");
    }
    if (!in_array('otp_expires_at', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN otp_expires_at DATETIME NULL");
    }
} catch (\PDOException $e) {
    // Suppress inspection errors
}

$error = '';
$success = '';

// Define master admin secret key
define('ADMIN_SECRET_KEY', 'DIGITAL_ADMIN_PASS_2026');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $selected_role = trim($_POST['role'] ?? 'reader');
    $admin_passcode = trim($_POST['admin_passcode'] ?? '');

    // Strict Email Format Validation Pattern
    $email_pattern = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';

    if (empty($name) || empty($email) || empty($password)) {
        $error = "Please fill in all required fields.";
    } elseif (!preg_match($email_pattern, $email)) {
        $error = "Please enter a valid email address (e.g., name@example.com).";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if email already exists and whether it is verified
        $stmt = $pdo->prepare("SELECT id, is_verified FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $existing = $stmt->fetch();

        if ($existing && (int)($existing['is_verified'] ?? 0) === 1) {
            $error = "An account with this email address already exists. Please sign in.";
        } else {
            // Role Enforcement: Default is user unless valid admin passcode is provided
            $assigned_role = 'user';

            if ($selected_role === 'admin') {
                if ($admin_passcode !== ADMIN_SECRET_KEY) {
                    $error = "Access Denied: Invalid Admin Authorization Passcode.";
                } else {
                    $assigned_role = 'admin';
                }
            }

            if (empty($error)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $otp = strval(random_int(100000, 999999));
                $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

                if ($existing) {
                    // Update unverified existing record
                    $upd = $pdo->prepare("UPDATE users SET name = ?, password = ?, role = ?, otp_code = ?, otp_expires_at = ?, is_verified = 0 WHERE id = ?");
                    $upd->execute([$name, $hashed_password, $assigned_role, $otp, $expires, $existing['id']]);
                    $user_id = $existing['id'];
                } else {
                    // Insert new unverified user
                    $ins = $pdo->prepare("INSERT INTO users (name, email, password, role, is_verified, otp_code, otp_expires_at) VALUES (?, ?, ?, ?, 0, ?, ?)");
                    $ins->execute([$name, $email, $hashed_password, $assigned_role, $otp, $expires]);
                    $user_id = $pdo->lastInsertId();
                }

                // Send OTP to email
                sendOtpViaEmailJS($email, $name, $otp);

                // Setup session
                $_SESSION['pending_user_id'] = $user_id;
                $_SESSION['pending_email'] = $email;
                $_SESSION['temp_otp_debug'] = $otp;
                $_SESSION['otp_last_sent'] = time();

                header("Location: verify_otp.php");
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - DigitalLibrary</title>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        /* Hide browser default password reveal icons (Edge, Chrome, Safari) */
        input[type="password"]::-ms-reveal,
        input[type="password"]::-ms-clear {
            display: none !important;
        }
        input[type="password"]::-webkit-contacts-auto-fill-button,
        input[type="password"]::-webkit-credentials-auto-fill-button {
            visibility: hidden;
            pointer-events: none;
            position: absolute;
            right: 0;
        }
        .password-toggle-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s ease;
        }
        .password-toggle-btn:hover {
            color: #38bdf8;
        }
    </style>
</head>
<body class="admin-full-page position-relative min-vh-100 m-0 p-0 overflow-auto py-5">

<div class="position-relative top-0 start-50 translate-middle-x w-100 px-3" style="max-width: 460px;">
    <div class="auth-card w-100">
        
        <!-- Header -->
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center gap-2 mb-1">
                <span class="brand-bolt" style="font-size: 1.5rem; line-height: 1;">⚡</span>
                <span class="brand-text-gradient" style="font-size: 1.75rem; font-weight: 700; letter-spacing: -0.2px;">DigitalLibrary</span>
            </div>
            <p class="text-white-50 small mb-0" id="headerSubtitle">Choose account type to get started</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small text-center"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php" novalidate>
            <!-- Role Toggle Switcher -->
            <div class="d-flex gap-2 mb-3">
                <input type="radio" class="btn-check" name="role" id="regRoleReader" value="reader" <?= (!isset($_POST['role']) || $_POST['role'] === 'reader') ? 'checked' : '' ?> autocomplete="off" onchange="toggleAccountRole('reader')">
                <label class="btn btn-primary-glow btn-sm w-50 py-2 d-inline-flex align-items-center justify-content-center gap-2 text-nowrap" for="regRoleReader" id="readerLabel">
                    Reader / Member
                </label>

                <input type="radio" class="btn-check" name="role" id="regRoleAdmin" value="admin" <?= (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'checked' : '' ?> autocomplete="off" onchange="toggleAccountRole('admin')">
                <label class="btn btn-glass btn-sm w-50 py-2 d-inline-flex align-items-center justify-content-center gap-2 text-nowrap" for="regRoleAdmin" id="adminLabel">
                    Admin Panel
                </label>
            </div>

            <!-- Secret Admin Passcode (Revealed only when Admin Panel is selected) -->
            <div class="mb-3 <?= (isset($_POST['role']) && $_POST['role'] === 'admin') ? '' : 'd-none' ?>" id="adminPasscodeField">
                <label class="form-label text-warning small mb-1 fw-bold">ADMIN AUTHORIZATION PASSCODE</label>
                <div class="position-relative">
                    <input type="password" name="admin_passcode" id="adminPasscodeInput" class="form-control text-light bg-dark bg-opacity-50 border-warning pe-5" placeholder="DIGITAL_ADMIN_PASS_2026">
                    <button type="button" class="password-toggle-btn position-absolute top-50 end-0 translate-middle-y" onclick="togglePasswordVisibility('adminPasscodeInput', this)" aria-label="Toggle passcode visibility">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
                <small class="text-white-50" style="font-size: 0.75rem;">Only authorized library staff can register as admin.</small>
            </div>

            <!-- Full Name -->
            <div class="mb-3">
                <label class="form-label text-white-50 small mb-1">FULL NAME</label>
                <input type="text" name="name" class="form-control text-light bg-dark bg-opacity-50 border-secondary" placeholder="John Doe" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
            </div>

            <!-- Email Address -->
            <div class="mb-3">
                <label class="form-label text-white-50 small mb-1">EMAIL ADDRESS</label>
                <input type="email" name="email" class="form-control text-light bg-dark bg-opacity-50 border-secondary" placeholder="name@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}" required>
            </div>

            <!-- Password -->
            <div class="mb-3">
                <label class="form-label text-white-50 small mb-1">PASSWORD</label>
                <div class="position-relative">
                    <input type="password" name="password" id="regPassword" minlength="6" class="form-control text-light bg-dark bg-opacity-50 border-secondary pe-5" placeholder="Enter password (min 6 characters)" required>
                    <button type="button" class="password-toggle-btn position-absolute top-50 end-0 translate-middle-y" onclick="togglePasswordVisibility('regPassword', this)" aria-label="Toggle password visibility">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <!-- Confirm Password -->
            <div class="mb-4">
                <label class="form-label text-white-50 small mb-1">CONFIRM PASSWORD</label>
                <div class="position-relative">
                    <input type="password" name="confirm_password" id="regConfirmPassword" minlength="6" class="form-control text-light bg-dark bg-opacity-50 border-secondary pe-5" placeholder="Re-enter password" required>
                    <button type="button" class="password-toggle-btn position-absolute top-50 end-0 translate-middle-y" onclick="togglePasswordVisibility('regConfirmPassword', this)" aria-label="Toggle confirm password visibility">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" id="submitBtn" class="btn btn-primary-glow w-100 py-2 fw-semibold">
                Create Reader Account
            </button>
        </form>

        <div class="text-center mt-4">
            <small class="text-white-50">Already registered? <a href="<?= (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'login.php?role=admin' : 'login.php' ?>" id="signInLink" class="text-info text-decoration-none">Sign In here</a></small>
            <div class="mt-2">
                <a href="index.php" class="text-white-50 small text-decoration-none">← Back to Storefront</a>
            </div>
        </div>

    </div>
</div>

<script>
const eyeOpenSVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
const eyeClosedSVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = eyeClosedSVG;
    } else {
        input.type = 'password';
        btn.innerHTML = eyeOpenSVG;
    }
}

function toggleAccountRole(role) {
    const rLabel = document.getElementById('readerLabel');
    const aLabel = document.getElementById('adminLabel');
    const sBtn = document.getElementById('submitBtn');
    const subTitle = document.getElementById('headerSubtitle');
    const passBox = document.getElementById('adminPasscodeField');
    const passInput = document.getElementById('adminPasscodeInput');
    const signInLink = document.getElementById('signInLink');

    if (role === 'admin') {
        rLabel.classList.remove('btn-primary-glow');
        rLabel.classList.add('btn-glass');
        aLabel.classList.remove('btn-glass');
        aLabel.classList.add('btn-primary-glow');
        sBtn.innerText = 'Verify Passcode & Create Admin';
        subTitle.innerText = 'Register Administrator Account';
        passBox.classList.remove('d-none');
        passInput.required = true;
        signInLink.href = 'login.php?role=admin';
    } else {
        rLabel.classList.remove('btn-glass');
        rLabel.classList.add('btn-primary-glow');
        aLabel.classList.remove('btn-primary-glow');
        aLabel.classList.add('btn-glass');
        sBtn.innerText = 'Create Reader Account';
        subTitle.innerText = 'Create your Member Workspace Account';
        passBox.classList.add('d-none');
        passInput.required = false;
        passInput.value = '';
        signInLink.href = 'login.php';
    }
}
</script>

</body>
</html>