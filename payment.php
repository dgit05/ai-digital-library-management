<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized access.");
}

$user_id = $_SESSION['user_id'];
$payment_id = $_GET['payment_id'] ?? ('MOCK_PAY_' . strtoupper(bin2hex(random_bytes(4))));
$book_id = (int)($_GET['book_id'] ?? 0);

if ($book_id > 0) {
    $stmt = $pdo->prepare("SELECT price FROM books WHERE id = ?");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();

    if ($book) {
        // Insert Order
        $order_stmt = $pdo->prepare("
            INSERT INTO orders (user_id, book_id, amount, razorpay_payment_id, payment_status) 
            VALUES (?, ?, ?, ?, 'completed')
        ");
        $order_stmt->execute([$user_id, $book_id, $book['price'], $payment_id]);
        $order_id = $pdo->lastInsertId();

        // Initialize Reading Progress
        $prog_stmt = $pdo->prepare("INSERT IGNORE INTO reading_progress (user_id, book_id, current_page, total_pages) VALUES (?, ?, 1, 100)");
        $prog_stmt->execute([$user_id, $book_id]);

        // Redirect directly to the Bill / Invoice
        header("Location: invoice.php?order_id=" . $order_id);
        exit;
    }
}
die("Payment verification failed.");
?>