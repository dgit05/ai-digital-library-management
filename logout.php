<?php
session_start();


$role = strtolower(trim($_SESSION['user_role'] ?? 'user'));
$is_admin = in_array($role, ['admin', 'super_admin']);


$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}
session_destroy();


if ($is_admin) {
    header("Location: login.php?role=admin");
} else {
    header("Location: login.php");
}
exit;
?>