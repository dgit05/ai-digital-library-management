<?php
require_once 'config/database.php';

try {
    $db_name = $pdo->query("SELECT DATABASE()")->fetchColumn();
    echo "<h3 style='color: green;'>Connected to Database: <strong>$db_name</strong></h3>";

    // users টেবিলের বর্তমান কলামগুলো চেক করা
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('is_verified', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN is_verified TINYINT(1) DEFAULT 0");
        echo "✅ 'is_verified' column added successfully.<br>";
    } else {
        echo "ℹ️ 'is_verified' already exists.<br>";
    }

    if (!in_array('otp_code', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN otp_code VARCHAR(6) NULL");
        echo "✅ 'otp_code' column added successfully.<br>";
    } else {
        echo "ℹ️ 'otp_code' already exists.<br>";
    }

    if (!in_array('otp_expires_at', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN otp_expires_at DATETIME NULL");
        echo "✅ 'otp_expires_at' column added successfully.<br>";
    } else {
        echo "ℹ️ 'otp_expires_at' already exists.<br>";
    }

    $pdo->exec("UPDATE users SET is_verified = 1 WHERE role IN ('admin', 'super_admin')");
    echo "✅ Admin accounts verified.<br>";

    echo "<h2 style='color: green; margin-top: 20px;'>🎉 All columns ready! You can now register.</h2>";
} catch (Exception $e) {
    echo "<h3 style='color: red;'>Error: " . $e->getMessage() . "</h3>";
}