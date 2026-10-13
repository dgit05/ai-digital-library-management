<?php
require_once 'config/database.php';

$new_password = 'admin123'; // 
$hashed = password_hash($new_password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password = ?, role = 'super_admin' WHERE email = 'sayansur168@gmail.com'");
$stmt->execute([$hashed]);

echo "Password reset to: <b>$new_password</b> and Role set to: <b>super_admin</b>!";