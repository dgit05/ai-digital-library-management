<?php
session_start();

// 1. Unset all session variables
$_SESSION = array();

// 2. Destroy session cookie if set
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

// 3. Destroy session storage
session_destroy();

// 4. Redirect straight to Login Page (ba Register Page)
header("Location: login.php");
exit;
?>