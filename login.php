<?php
session_start();
require_once 'config/database.php';
require_once 'config/mail.php';

$error = '';
$login_msg = $_SESSION['login_msg'] ?? '';
unset($_SESSION['login_msg']);

$is_admin_view = (isset($_GET['role']) && $_GET['role'] === 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Strict Email Format Validation
    $email_pattern = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } elseif (!preg_match($email_pattern, $email)) {
        $error = "Please enter a valid email address.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $actual_role = strtolower(trim($user['role'] ?? 'user'));
            $is_admin_account = in_array($actual_role, ['admin', 'super_admin']);

            // Enforce strict login portal separation
            if (!$is_admin_view && $is_admin_account) {
                $error = "Access Denied: Admin accounts must sign in through the Admin Portal.";
            } elseif ($is_admin_view && !$is_admin_account) {
                $error = "Access Denied: Reader accounts cannot sign in through the Admin Portal.";
            } elseif ($actual_role === 'super_admin') {
                // Bypass OTP for Super Admin and login directly
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $actual_role;

                header("Location: admin/admin_dashboard.php");
                exit;
            } else {
                // Generate fresh OTP for regular Admin and Reader on every Sign In
                $otp = strval(random_int(100000, 999999));
                $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

                $upd = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?");
                $upd->execute([$otp, $expires, $user['id']]);

                // Send OTP via EmailJS
                sendOtpViaEmailJS($user['email'], $user['name'], $otp);

                // Set pending session for verify_otp.php
                $_SESSION['pending_user_id'] = $user['id'];
                $_SESSION['pending_email'] = $user['email'];
                $_SESSION['temp_otp_debug'] = $otp;
                $_SESSION['otp_last_sent'] = time();

                header("Location: verify_otp.php");
                exit;
            }
        } else {
            $error = "Invalid email address or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - DigitalLibrary</title>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        input[type="password"]::-ms-reveal,
        input[type="password"]::-ms-clear {
            display: none !important;
        }
    </style>
</head>
<body class="admin-full-page position-relative min-vh-100 m-0 p-0 overflow-hidden">

<div class="position-absolute top-50 start-50 translate-middle w-100 px-3" style="max-width: 440px;">
    <div class="auth-card w-100">
        
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center gap-2 mb-1">
                <span class="brand-bolt" style="font-size: 1.5rem; line-height: 1;">⚡</span>
                <span class="brand-text-gradient" style="font-size: 1.75rem; font-weight: 700; letter-spacing: -0.2px;">DigitalLibrary</span>
            </div>
            <p class="text-white-50 small mb-0"><?= $is_admin_view ? 'Sign in to Admin Workspace' : 'Sign in to Member Workspace' ?></p>
        </div>

        <?php if (!empty($login_msg)): ?>
            <div class="alert alert-success py-2 small text-center"><?= htmlspecialchars($login_msg) ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small text-center"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php<?= $is_admin_view ? '?role=admin' : '' ?>" novalidate>
            <!-- Email Address -->
            <div class="mb-3">
                <label class="form-label text-white-50 small mb-1">EMAIL ADDRESS</label>
                <input type="email" name="email" class="form-control text-light bg-dark bg-opacity-50 border-secondary" placeholder="name@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>

            <!-- Password -->
            <div class="mb-4">
                <label class="form-label text-white-50 small mb-1">PASSWORD</label>
                <input type="password" name="password" class="form-control text-light bg-dark bg-opacity-50 border-secondary" placeholder="Enter password" required>
            </div>

            <button type="submit" class="btn btn-primary-glow w-100 py-2 fw-semibold">
                <?= $is_admin_view ? 'Sign In as Admin' : 'Sign In as Reader' ?>
            </button>
        </form>

        <div class="text-center mt-4">
            <small class="text-white-50">New reader? <a href="register.php" class="text-info text-decoration-none">Create an Account</a></small>
            <div class="mt-2">
                <a href="index.php" class="text-white-50 small text-decoration-none">← Back to Storefront</a>
            </div>
        </div>

    </div>
</div>

</body>
</html>