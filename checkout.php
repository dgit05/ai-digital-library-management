<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$book_id = (int)($_GET['book_id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT b.*, a.name AS author_name, g.name AS genre_name 
    FROM books b 
    LEFT JOIN authors a ON b.author_id = a.id 
    LEFT JOIN genres g ON b.genre_id = g.id 
    WHERE b.id = ?
");
$stmt->execute([$book_id]);
$book = $stmt->fetch();

if (!$book) {
    die("Book not found.");
}

$mock_pay_id = "PAY_" . strtoupper(bin2hex(random_bytes(4)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?= htmlspecialchars($book['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=25">
</head>
<body class="auth-body">

<div class="checkout-card col-md-5 col-lg-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="brand-badge mb-0">⚡ SECURE PAYMENT</span>
        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25">Instant Delivery</span>
    </div>

    <h3 class="fw-bold text-white mb-1">Order Summary</h3>
    <p class="text-white-50 small mb-4">Complete your payment to get instant lifetime access</p>

    <!-- Book Summary Card -->
    <div class="p-3 rounded-4 mb-4" style="background: rgba(15, 9, 31, 0.7); border: 1px solid var(--border-bright);">
        <div class="d-flex align-items-center gap-3">
            <div style="font-size: 2.2rem;">📖</div>
            <div>
                <h6 class="fw-bold text-white mb-0"><?= htmlspecialchars($book['title']) ?></h6>
                <small class="text-white-50">By <?= htmlspecialchars($book['author_name'] ?? 'Author') ?></small>
                <div><span class="badge bg-primary bg-opacity-25 text-info mt-1" style="font-size: 0.7rem;"><?= htmlspecialchars($book['genre_name'] ?? 'E-Book') ?></span></div>
            </div>
        </div>
    </div>

    <!-- Pricing Summary -->
    <div class="d-flex justify-content-between text-white-50 small mb-2">
        <span>Standard E-Book License</span>
        <span>₹<?= number_format($book['price'], 2) ?></span>
    </div>
    <div class="d-flex justify-content-between text-white-50 small mb-3">
        <span>Platform & Reader Fee</span>
        <span class="text-success">FREE</span>
    </div>
    
    <div class="pt-3 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center mb-4">
        <span class="fw-bold text-white">Total Amount:</span>
        <h3 class="text-warning fw-bold mb-0">₹<?= number_format($book['price'], 2) ?></h3>
    </div>

    <!-- Direct Payment Trigger -->
    <a href="payment.php?book_id=<?= $book['id'] ?>&payment_id=<?= $mock_pay_id ?>" class="btn btn-primary-glow w-100 py-3 mb-2 text-center text-decoration-none d-block">
        ⚡ Pay Now (₹<?= number_format($book['price'], 2) ?>)
    </a>
    
    <div class="text-center mt-3">
        <a href="index.php" class="text-white-50 small text-decoration-none">← Cancel & Back to Store</a>
    </div>
</div>

</body>
</html>