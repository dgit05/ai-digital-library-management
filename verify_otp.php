<?php
session_start();
require_once 'config/database.php';
require_once 'config/mail.php';

// Pending registration/login session check
if (!isset($_SESSION['pending_user_id'])) {
    header("Location: login.php");
    exit;
}

$error = '';
$success = '';
$user_id = (int)$_SESSION['pending_user_id'];
$email = $_SESSION['pending_email'] ?? '';

// Set initial cooldown timestamp if not set
if (!isset($_SESSION['otp_last_sent'])) {
    $_SESSION['otp_last_sent'] = time();
}

$cooldown_seconds = 60;
$time_since_last = time() - $_SESSION['otp_last_sent'];
$remaining_seconds = max(0, $cooldown_seconds - $time_since_last);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Handle Resend OTP Request
    if (isset($_POST['action']) && $_POST['action'] === 'resend') {
        if ($remaining_seconds > 0) {
            $error = "Please wait {$remaining_seconds} seconds before requesting a new OTP.";
        } else {
            $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();

            if ($user) {
                $new_otp = strval(random_int(100000, 999999));
                $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

                $upd = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?");
                $upd->execute([$new_otp, $expires, $user_id]);

                sendOtpViaEmailJS($user['email'], $user['name'], $new_otp);

                $_SESSION['otp_last_sent'] = time();
                $_SESSION['temp_otp_debug'] = $new_otp;
                $remaining_seconds = $cooldown_seconds;
                $success = "A new 6-digit OTP has been sent to your email.";
            } else {
                $error = "User record not found.";
            }
        }
    } 
    // 2. Handle OTP Verification Request
    else {
        $submitted_otp = trim($_POST['otp'] ?? '');

        $stmt = $pdo->prepare("SELECT id, name, role, otp_code, otp_expires_at FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = "User record not found.";
        } elseif (empty($submitted_otp) || strlen($submitted_otp) !== 6) {
            $error = "Please enter a valid 6-digit OTP.";
        } elseif ($user['otp_code'] !== $submitted_otp) {
            $error = "Invalid OTP code. Please check and try again.";
        } elseif (strtotime($user['otp_expires_at']) < time()) {
            $error = "OTP code has expired. Please click Resend OTP.";
        } else {
            // Activate user and clear OTP credentials
            $upd = $pdo->prepare("UPDATE users SET is_verified = 1, otp_code = NULL, otp_expires_at = NULL WHERE id = ?");
            $upd->execute([$user_id]);

            $actual_role = strtolower(trim($user['role'] ?? 'user'));
            $is_admin_tier = in_array($actual_role, ['admin', 'super_admin']);

            // Establish authenticated session
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $actual_role;

            // Cleanup session artifacts
            unset($_SESSION['pending_user_id'], $_SESSION['pending_email'], $_SESSION['temp_otp_debug'], $_SESSION['otp_last_sent']);

            // Route to dedicated dashboard
            if ($is_admin_tier) {
                header("Location: admin/admin_dashboard.php");
            } else {
                header("Location: user/dashboard.php");
            }
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - DigitalLibrary</title>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .otp-input-field {
            letter-spacing: 12px;
            font-size: 2rem;
            font-weight: 700;
            color: #38bdf8 !important;
            background: rgba(15, 23, 42, 0.7) !important;
            border: 1px solid rgba(168, 85, 247, 0.4) !important;
            border-radius: 10px;
        }
        .otp-input-field:focus {
            border-color: #a855f7 !important;
            box-shadow: 0 0 15px rgba(168, 85, 247, 0.35) !important;
        }
        .btn-resend {
            background: none;
            border: none;
            padding: 0;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .btn-resend:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
</head>
<body class="admin-full-page position-relative min-vh-100 m-0 p-0 overflow-hidden">

<div class="position-absolute top-50 start-50 translate-middle w-100 px-3" style="max-width: 440px;">
    <div class="auth-card w-100">
        
        <div class="text-center mb-4">
            <span class="brand-bolt" style="font-size: 1.8rem;">⚡</span>
            <h4 class="text-white fw-bold mt-2 mb-1">Verify Your Email</h4>
            <p class="text-white-50 small mb-0">A 6-digit OTP has been sent to:</p>
            <div class="text-info small fw-semibold text-break mt-1"><?= htmlspecialchars($email) ?></div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small text-center"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success py-2 small text-center"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- OTP Verification Form -->
        <form method="POST" action="verify_otp.php" autocomplete="off">
            <div class="mb-4">
                <label class="form-label text-white-50 small mb-2 d-block text-center">ENTER 6-DIGIT CODE</label>
                <input 
                    type="text" 
                    name="otp" 
                    maxlength="6" 
                    pattern="[0-9]{6}" 
                    class="form-control text-center otp-input-field" 
                    placeholder="••••••" 
                    required 
                    autofocus>
            </div>

            <button type="submit" class="btn btn-primary-glow w-100 py-2 fw-semibold">
                Verify &amp; Enter Library
            </button>
        </form>

        <!-- Resend OTP Section -->
        <div class="text-center mt-3">
            <form method="POST" action="verify_otp.php" class="d-inline">
                <input type="hidden" name="action" value="resend">
                <span class="text-white-50 small">Didn't receive the code? </span>
                <button type="submit" id="resendBtn" class="btn-resend text-info" <?= $remaining_seconds > 0 ? 'disabled' : '' ?>>
                    <?= $remaining_seconds > 0 ? "Resend in <span id='timer'>{$remaining_seconds}</span>s" : "Resend OTP" ?>
                </button>
            </form>
        </div>

        <div class="text-center mt-3">
            <a href="register.php" class="text-white-50 small text-decoration-none">← Back to Registration</a>
        </div>

    </div>
</div>

<script>
(function() {
    let timeLeft = <?= (int)$remaining_seconds ?>;
    const resendBtn = document.getElementById('resendBtn');

    if (timeLeft > 0) {
        const countdown = setInterval(() => {
            timeLeft--;
            const timerSpan = document.getElementById('timer');
            if (timerSpan) {
                timerSpan.textContent = timeLeft;
            }
            if (timeLeft <= 0) {
                clearInterval(countdown);
                resendBtn.disabled = false;
                resendBtn.innerHTML = 'Resend OTP';
            }
        }, 1000);
    }
})();
</script>

</body>
</html>