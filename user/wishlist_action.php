<?php
session_start();
require_once '../config/database.php';

// User login na thakle login page-e pathabe
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_flash'] = "Please sign in to save books to your wishlist.";
    header("Location: ../login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$book_id = (int)($_GET['book_id'] ?? 0);
$action = trim($_GET['action'] ?? 'toggle');

if ($book_id > 0) {
    try {
        // Check if book already exists in wishlist
        $check = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND book_id = ?");
        $check->execute([$user_id, $book_id]);
        $exists = $check->fetch();

        if ($action === 'remove' || $exists) {
            // Remove from wishlist
            $del = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND book_id = ?");
            $del->execute([$user_id, $book_id]);
            $_SESSION['wishlist_msg'] = "Book removed from your Wishlist.";
            $_SESSION['wishlist_type'] = "warning";
        } else {
            // Add to wishlist
            $ins = $pdo->prepare("INSERT INTO wishlist (user_id, book_id) VALUES (?, ?)");
            $ins->execute([$user_id, $book_id]);
            $_SESSION['wishlist_msg'] = "Book saved to your Wishlist successfully! ❤";
            $_SESSION['wishlist_type'] = "success";
        }
    } catch (PDOException $e) {
        $_SESSION['wishlist_msg'] = "Database error: " . $e->getMessage();
        $_SESSION['wishlist_type'] = "danger";
    }
}

// Redirect back cleanly
if (isset($_GET['redirect']) && $_GET['redirect'] === 'wishlist') {
    header("Location: wishlist.php");
} elseif (!empty($_SERVER['HTTP_REFERER'])) {
    header("Location: " . $_SERVER['HTTP_REFERER']);
} else {
    header("Location: book_details.php?id=" . $book_id);
}
exit;