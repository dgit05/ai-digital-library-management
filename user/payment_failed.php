<?php
session_start();
$book_id = (int)($_GET['book_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Unsuccessful - Digital Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="auth-body d-flex align-items-center justify-content-center" style="min-height: 100vh;">
<div class="col-11 col-sm-8 col-md-5">
    <div class="glass-card p-5 text-center">
        <div class="fs-1 text-danger mb-3">⚠️</div>
        <h3 class="fw-bold text-white mb-2">Payment Incomplete</h3>
        <p class="text-white-50 small mb-4">The transaction was cancelled or declined by your provider. No amount was charged.</p>
        <div class="d-flex justify-content-center gap-3">
            <a href="../index.php" class="btn btn-glass">Back to Store</a>
            <?php if ($book_id > 0): ?>
                <a href="checkout.php?book_id=<?= $book_id ?>" class="btn btn-primary-glow">Retry Payment ↻</a>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>