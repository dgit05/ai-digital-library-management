<?php
session_start();
require_once 'database.php';

// Already login thakle role onujayi dashboard-e pathabe
if (isset($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? 'member') === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

$error = $_GET['error'] ?? '';
$msg = '';

if ($error === 'unauthorized') {
    $msg = 'Please sign in to access that portal.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role'] = $user['role'] ?? 'member';

            // Role onujayi redirect
            if ($_SESSION['role'] === 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit;
        } else {
            $msg = 'Invalid email address or password.';
        }
    } else {
        $msg = 'Please enter both email and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Digital Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=360">
</head>
<body class="auth-body d-flex align-items-center justify-content-center" style="min-height: 100vh;">

<div class="col-11 col-sm-8 col-md-5 col-lg-4">
    <div class="glass-card p-4 p-md-5">
        <div class="text-center mb-4">
            <a href="index.php" class="brand-text text-decoration-none fs-3 fw-bold d-block mb-1">⚡ DigitalLibrary</a>
            <p class="text-white-50 small">Access Member Workspace or Admin Console</p>
        </div>

        <?php if (!empty($msg)): ?>
            <div class="alert alert-danger py-2 small" role="alert">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="mb-3">
                <label class="form-label text-white-50 small">Email Address</label>
                <input type="email" name="email" class="bms-search-box" required placeholder="name@example.com">
            </div>
            <div class="mb-4">
                <label class="form-label text-white-50 small">Password</label>
                <input type="password" name="password" class="bms-search-box" required placeholder="Enter password">
            </div>
            <button type="submit" class="btn btn-primary-glow w-100 py-2">Sign In</button>
        </form>

        <div class="text-center mt-4">
            <p class="text-white-50 small mb-2">
                New reader? <a href="register.php" class="text-info fw-semibold text-decoration-none">Create an Account</a>
            </p>
            <a href="index.php" class="text-white-50 small text-decoration-none">← Back to Storefront</a>
        </div>
    </div>
</div>

</body>
</html>