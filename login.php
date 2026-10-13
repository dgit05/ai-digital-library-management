<?php
session_start();
require_once 'config/database.php';

$error = '';
$login_msg = $_SESSION['login_msg'] ?? '';
unset($_SESSION['login_msg']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $selected_role = trim($_POST['role'] ?? 'reader');

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $actual_role = strtolower(trim($user['role'] ?? 'user'));
            $is_admin_tier = in_array($actual_role, ['admin', 'super_admin']);

            // Role Verification Logic
            if ($selected_role === 'admin') {
                if (!$is_admin_tier) {
                    $error = "Access Denied: This account is registered as Reader, not Admin.";
                }
            } else { // selected_role === 'reader'
                if ($is_admin_tier) {
                    $error = "Access Denied: Administrative accounts must log in via Admin Panel.";
                }
            }

            if (empty($error)) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $actual_role;

                // Admin & Super Admin both redirect to admin console
                if ($is_admin_tier) {
                    header("Location: admin/admin_dashboard.php");
                } else {
                    header("Location: user/dashboard.php");
                }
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
</head>
<body class="admin-full-page position-relative min-vh-100 m-0 p-0 overflow-hidden">

<div class="position-absolute top-50 start-50 translate-middle w-100 px-3" style="max-width: 440px;">
    <div class="auth-card w-100">
        
        <!-- Glowing Lightning Bolt Header -->
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center gap-2 mb-1">
                <span class="brand-bolt" style="font-size: 1.5rem; line-height: 1;">⚡</span>
                <span class="brand-text-gradient" style="font-size: 1.75rem; font-weight: 700; letter-spacing: -0.2px;">DigitalLibrary</span>
            </div>
            <p class="text-white-50 small mb-0" id="headerSubtitle">Sign in to Member Workspace</p>
        </div>

        <?php if (!empty($login_msg)): ?>
            <div class="alert alert-success py-2 small text-center"><?= htmlspecialchars($login_msg) ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small text-center"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <!-- Role Toggle Switcher -->
            <div class="d-flex gap-2 mb-4">
                <input type="radio" class="btn-check" name="role" id="loginRoleReader" value="reader" checked autocomplete="off" onchange="toggleLoginRole('reader')">
                <label class="btn btn-primary-glow btn-sm w-50 py-2 d-inline-flex align-items-center justify-content-center gap-2 text-nowrap" for="loginRoleReader" id="readerLabel">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0zm4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4zm-1-.004c-.001-.246-.154-.986-.832-1.664C11.516 10.68 10.289 10 8 10c-2.29 0-3.516.68-4.168 1.332-.678.678-.83 1.418-.832 1.664h10z"/>
                    </svg>
                    <span>Reader / Member</span>
                </label>

                <input type="radio" class="btn-check" name="role" id="loginRoleAdmin" value="admin" autocomplete="off" onchange="toggleLoginRole('admin')">
                <label class="btn btn-glass btn-sm w-50 py-2 d-inline-flex align-items-center justify-content-center gap-2 text-nowrap" for="loginRoleAdmin" id="adminLabel">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M8 4.754a3.246 3.246 0 1 0 0 6.492 3.246 3.246 0 0 0 0-6.492zM5.754 8a2.246 2.246 0 1 1 4.492 0 2.246 2.246 0 0 1-4.492 0z"/>
                        <path d="M9.796 1.343c-.527-1.79-3.065-1.79-3.592 0l-.094.319a.873.873 0 0 1-1.255.52l-.292-.16c-1.64-.892-3.433.902-2.54 2.541l.159.292a.873.873 0 0 1-.52 1.255l-.319.094c-1.79.527-1.79 3.065 0 3.592l.319.094a.873.873 0 0 1 .52 1.255l-.16.292c-.892 1.64.901 3.434 2.541 2.54l.292-.159a.873.873 0 0 1 1.255.52l.094.319c.527 1.79 3.065 1.79 3.592 0l.094-.319a.873.873 0 0 1 1.255-.52l.292.16c1.64.893 3.434-.902 2.54-2.541l-.159-.292a.873.873 0 0 1 .52-1.255l.319-.094c1.79-.527 1.79-3.065 0-3.592l-.319-.094a.873.873 0 0 1-.52-1.255l.16-.292c.893-1.64-.902-3.433-2.541-2.54l-.292.159a.873.873 0 0 1-1.255-.52l-.094-.319z"/>
                    </svg>
                    <span>Admin Panel</span>
                </label>
            </div>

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

            <!-- Action Button -->
            <button type="submit" id="submitBtn" class="btn btn-primary-glow w-100 py-2 fw-semibold">
                Sign In as Reader
            </button>
        </form>

        <!-- Footer Redirects -->
        <div class="text-center mt-4">
            <small class="text-white-50">New reader? <a href="register.php" class="text-info text-decoration-none">Create an Account</a></small>
            <div class="mt-2">
                <a href="index.php" class="text-white-50 small text-decoration-none">← Back to Storefront</a>
            </div>
        </div>

    </div>
</div>

<script>
function toggleLoginRole(role) {
    const rLabel = document.getElementById('readerLabel');
    const aLabel = document.getElementById('adminLabel');
    const sBtn = document.getElementById('submitBtn');
    const subTitle = document.getElementById('headerSubtitle');

    if (role === 'admin') {
        rLabel.classList.remove('btn-primary-glow');
        rLabel.classList.add('btn-glass');
        aLabel.classList.remove('btn-glass');
        aLabel.classList.add('btn-primary-glow');
        sBtn.innerText = 'Sign In to Admin Console';
        subTitle.innerText = 'Access Administrator Control Center';
    } else {
        rLabel.classList.remove('btn-glass');
        rLabel.classList.add('btn-primary-glow');
        aLabel.classList.remove('btn-primary-glow');
        aLabel.classList.add('btn-glass');
        sBtn.innerText = 'Sign In as Reader';
        subTitle.innerText = 'Sign in to Member Workspace';
    }
}
</script>

</body>
</html>