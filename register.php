<?php
session_start();
require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = trim($_POST['role'] ?? 'reader');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = "Email is already registered. Please sign in.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$name, $email, $hashed, $role])) {
                $_SESSION['login_msg'] = "Registration successful! Please login.";
                header("Location: login.php");
                exit;
            } else {
                $error = "Something went wrong. Please try again.";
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
    <title>Registration - DigitalLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        /* Force dark purple theme & kill browser white autofill */
        .auth-card input.form-control,
        .auth-card .custom-pass-wrap input {
            background-color: rgba(22, 17, 39, 0.75) !important;
            border: 1px solid rgba(168, 85, 247, 0.28) !important;
            color: #f1f5f9 !important;
            border-radius: 10px !important;
            padding: 10px 14px;
        }

        .auth-card input.form-control:focus,
        .auth-card .custom-pass-wrap input:focus {
            background-color: rgba(30, 23, 54, 0.9) !important;
            border-color: #a855f7 !important;
            box-shadow: 0 0 12px rgba(168, 85, 247, 0.35) !important;
            color: #ffffff !important;
        }

        /* Prevent Chrome from making fields white on autofill */
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 1000px #171128 inset !important;
            -webkit-text-fill-color: #ffffff !important;
            border: 1px solid rgba(168, 85, 247, 0.3) !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        /* Seamless inside eye-toggle */
        .custom-pass-wrap {
            position: relative;
        }
        .custom-pass-wrap input {
            padding-right: 44px !important;
        }
        .pass-eye-icon {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: rgba(216, 180, 254, 0.6);
            cursor: pointer;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10;
        }
        .pass-eye-icon:hover {
            color: #ffffff;
        }
    </style>
</head>
<body class="admin-full-page position-relative min-vh-100 m-0 p-0 overflow-hidden">

<div class="position-absolute top-50 start-50 translate-middle w-100 px-3" style="max-width: 440px;">
    <div class="auth-card w-100">
        
        <!-- Glowing Lightning Bolt Header -->
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center gap-2 mb-1">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16" style="color: #f3e8ff; filter: drop-shadow(0 0 6px rgba(216, 180, 254, 0.7));">
                    <path d="M5.52.359A.5.5 0 0 1 6 0h4a.5.5 0 0 1 .474.658L8.694 6H12.5a.5.5 0 0 1 .395.807l-7 9a.5.5 0 0 1-.873-.454L6.823 9.5H3.5a.5.5 0 0 1-.48-.641l2.5-8.5z"/>
                </svg>
                <span style="font-size: 1.75rem; font-weight: 700; color: #d8b4fe; letter-spacing: -0.2px; text-shadow: 0 0 14px rgba(192, 132, 252, 0.45);">DigitalLibrary</span>
            </div>
            <p class="text-white-50 small mb-0">Choose account type to get started</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small text-center"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <!-- Account Role Selection Switcher -->
            <div class="d-flex gap-2 mb-4">
                <input type="radio" class="btn-check" name="role" id="roleReader" value="reader" checked autocomplete="off" onchange="toggleRole('reader')">
                <label class="btn btn-primary-glow btn-sm w-50 py-2 d-inline-flex align-items-center justify-content-center gap-2 text-nowrap" for="roleReader" id="readerLabel">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0zm4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4zm-1-.004c-.001-.246-.154-.986-.832-1.664C11.516 10.68 10.289 10 8 10c-2.29 0-3.516.68-4.168 1.332-.678.678-.83 1.418-.832 1.664h10z"/>
                    </svg>
                    <span>Reader / Member</span>
                </label>

                <input type="radio" class="btn-check" name="role" id="roleAdmin" value="admin" autocomplete="off" onchange="toggleRole('admin')">
                <label class="btn btn-glass btn-sm w-50 py-2 d-inline-flex align-items-center justify-content-center gap-2 text-nowrap" for="roleAdmin" id="adminLabel">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M8 4.754a3.246 3.246 0 1 0 0 6.492 3.246 3.246 0 0 0 0-6.492zM5.754 8a2.246 2.246 0 1 1 4.492 0 2.246 2.246 0 0 1-4.492 0z"/>
                        <path d="M9.796 1.343c-.527-1.79-3.065-1.79-3.592 0l-.094.319a.873.873 0 0 1-1.255.52l-.292-.16c-1.64-.892-3.433.902-2.54 2.541l.159.292a.873.873 0 0 1-.52 1.255l-.319.094c-1.79.527-1.79 3.065 0 3.592l.319.094a.873.873 0 0 1 .52 1.255l-.16.292c-.892 1.64.901 3.434 2.541 2.54l.292-.159a.873.873 0 0 1 1.255.52l.094.319c.527 1.79 3.065 1.79 3.592 0l.094-.319a.873.873 0 0 1 1.255-.52l.292.16c1.64.893 3.434-.902 2.54-2.541l-.159-.292a.873.873 0 0 1 .52-1.255l.319-.094c1.79-.527 1.79-3.065 0-3.592l-.319-.094a.873.873 0 0 1-.52-1.255l.16-.292c.893-1.64-.902-3.433-2.541-2.54l-.292.159a.873.873 0 0 1-1.255-.52l-.094-.319z"/>
                    </svg>
                    <span>Admin Panel</span>
                </label>
            </div>

            <!-- Full Name -->
            <div class="mb-3">
                <label class="form-label text-white-50 small mb-1">FULL NAME</label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Sayan Sur" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
            </div>

            <!-- Email Address -->
            <div class="mb-3">
                <label class="form-label text-white-50 small mb-1">EMAIL ADDRESS</label>
                <input type="email" name="email" class="form-control" placeholder="name@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>

            <!-- Password with Seamless Inside Eye Icon -->
            <div class="mb-3">
                <label class="form-label text-white-50 small mb-1">PASSWORD</label>
                <div class="custom-pass-wrap">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
                    <button type="button" class="pass-eye-icon" onclick="togglePass('password', this)" title="Show/Hide Password">
                        <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                            <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                        </svg>
                        <svg class="eye-slash d-none" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7.028 7.028 0 0 0-2.79.588l.77.771A5.944 5.944 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.134 13.134 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755-.165.165-.337.328-.517.486z"/>
                            <path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-4.708-4.708L5.451 3.33A7.47 7.47 0 0 0 2.173 5.957 13.13 13.13 0 0 0 1.172 8s3 5.5 8 5.5a7 7 0 0 0 2.63-.51l-.814-.814a6 6 0 0 1-1.816.324c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8a12 12 0 0 1 1.66-2.043 7.04 7.04 0 0 1 2.757-1.489z"/>
                            <path d="M13.646 14.354l-12-12 .708-.708 12 12z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Confirm Password with Seamless Inside Eye Icon -->
            <div class="mb-4">
                <label class="form-label text-white-50 small mb-1">CONFIRM PASSWORD</label>
                <div class="custom-pass-wrap">
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
                    <button type="button" class="pass-eye-icon" onclick="togglePass('confirm_password', this)" title="Show/Hide Password">
                        <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                            <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                        </svg>
                        <svg class="eye-slash d-none" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7.028 7.028 0 0 0-2.79.588l.77.771A5.944 5.944 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.134 13.134 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755-.165.165-.337.328-.517.486z"/>
                            <path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-4.708-4.708L5.451 3.33A7.47 7.47 0 0 0 2.173 5.957 13.13 13.13 0 0 0 1.172 8s3 5.5 8 5.5a7 7 0 0 0 2.63-.51l-.814-.814a6 6 0 0 1-1.816.324c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8a12 12 0 0 1 1.66-2.043 7.04 7.04 0 0 1 2.757-1.489z"/>
                            <path d="M13.646 14.354l-12-12 .708-.708 12 12z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Action Button -->
            <button type="submit" id="submitBtn" class="btn btn-primary-glow w-100 py-2 fw-semibold">
                Create Reader Account
            </button>
        </form>

        <!-- Footer Redirects -->
        <div class="text-center mt-4">
            <small class="text-white-50">Already registered? <a href="login.php" class="text-info text-decoration-none">Sign In here</a></small>
            <div class="mt-2">
                <a href="index.php" class="text-white-50 small text-decoration-none">← Back to Storefront</a>
            </div>
        </div>

    </div>
</div>

<script>
function toggleRole(role) {
    const rLabel = document.getElementById('readerLabel');
    const aLabel = document.getElementById('adminLabel');
    const sBtn = document.getElementById('submitBtn');

    if (role === 'admin') {
        rLabel.classList.remove('btn-primary-glow');
        rLabel.classList.add('btn-glass');
        aLabel.classList.remove('btn-glass');
        aLabel.classList.add('btn-primary-glow');
        sBtn.innerText = 'Create Admin Account';
    } else {
        rLabel.classList.remove('btn-glass');
        rLabel.classList.add('btn-primary-glow');
        aLabel.classList.remove('btn-primary-glow');
        aLabel.classList.add('btn-glass');
        sBtn.innerText = 'Create Reader Account';
    }
}

function togglePass(inputId, btn) {
    const input = document.getElementById(inputId);
    const openIcon = btn.querySelector('.eye-open');
    const slashIcon = btn.querySelector('.eye-slash');

    if (input.type === 'password') {
        input.type = 'text';
        openIcon.classList.add('d-none');
        slashIcon.classList.remove('d-none');
    } else {
        input.type = 'password';
        openIcon.classList.remove('d-none');
        slashIcon.classList.add('d-none');
    }
}
</script>

</body>
</html>