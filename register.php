<?php
session_start();
require_once 'database.php';

if (isset($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? 'member') === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

$msg = '';
$msg_type = 'danger';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if (!empty($name) && !empty($email) && !empty($password)) {
        if ($password !== $confirm_password) {
            $msg = 'Passwords do not match!';
        } elseif (strlen($password) < 6) {
            $msg = 'Password must be at least 6 characters long.';
        } else {
            try {
                $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $chk->execute([$email]);
                if ($chk->fetch()) {
                    $msg = 'An account with this email already exists!';
                } else {
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

                    // Insert with role 'member'
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'member')");
                    $stmt->execute([$name, $email, $hashed_password]);

                    $new_id = $pdo->lastInsertId();

                    // Session set
                    $_SESSION['user_id'] = $new_id;
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['role'] = 'member';

                    header("Location: dashboard.php");
                    exit;
                }
            } catch (PDOException $e) {
                $msg = 'Registration error: ' . $e->getMessage();
            }
        }
    } else {
        $msg = 'Please fill in all required fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Reader Account - Digital Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=390">
</head>
<body class="auth-body d-flex align-items-center justify-content-center" style="min-height: 100vh;">

<div class="col-11 col-sm-8 col-md-5 col-lg-4">
    <div class="glass-card p-4 p-md-5">
        <div class="text-center mb-4">
            <a href="index.php" class="brand-text text-decoration-none fs-3 fw-bold d-block mb-1">⚡ DigitalLibrary</a>
            <p class="text-white-50 small">Create your account to access library & workspace</p>
        </div>

        <?php if (!empty($msg)): ?>
            <div class="alert alert-<?= $msg_type ?> py-2 small" role="alert">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <div class="mb-3">
                <label class="form-label text-white-50 small">Full Name</label>
                <input type="text" name="name" class="bms-search-box" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required placeholder="e.g. Diya Sinha">
            </div>
            <div class="mb-3">
                <label class="form-label text-white-50 small">Email Address</label>
                <input type="email" name="email" class="bms-search-box" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required placeholder="name@example.com">
            </div>
            <div class="mb-3">
                <label class="form-label text-white-50 small">Password</label>
                <input type="password" name="password" class="bms-search-box" required placeholder="Minimum 6 characters">
            </div>
            <div class="mb-4">
                <label class="form-label text-white-50 small">Confirm Password</label>
                <input type="password" name="confirm_password" class="bms-search-box" required placeholder="Re-enter password">
            </div>
            <button type="submit" class="btn btn-primary-glow w-100 py-2">Create Account</button>
        </form>

        <div class="text-center mt-4">
            <p class="text-white-50 small mb-2">
                Already registered? <a href="login.php" class="text-info fw-semibold text-decoration-none">Sign In here</a>
            </p>
            <a href="index.php" class="text-white-50 small text-decoration-none">← Back to Storefront</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>