<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$msg = '';

// Add to wishlist
if (isset($_GET['add'])) {
    $book_id = (int)$_GET['add'];
    $stmt = $pdo->prepare("INSERT IGNORE INTO wishlist (user_id, book_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $book_id]);
    header("Location: wishlist.php");
    exit;
}

// Remove from wishlist
if (isset($_GET['remove'])) {
    $book_id = (int)$_GET['remove'];
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND book_id = ?");
    $stmt->execute([$user_id, $book_id]);
    header("Location: wishlist.php");
    exit;
}

// Fetch Wishlisted Books
$stmt = $pdo->prepare("
    SELECT b.*, a.name AS author_name, g.name AS genre_name 
    FROM wishlist w
    JOIN books b ON w.book_id = b.id
    LEFT JOIN authors a ON b.author_id = a.id
    LEFT JOIN genres g ON b.genre_id = g.id
    WHERE w.user_id = ?
    ORDER BY w.id DESC
");
$stmt->execute([$user_id]);
$wishlist_books = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - DigitalLibrary</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-full-page">
<nav class="navbar navbar-expand-lg glass-nav px-4 py-3 mb-4">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <a class="brand-signature" href="../index.php">
            <span class="brand-bolt">⚡</span>
            <span class="brand-text-gradient">DigitalLibrary</span>
        </a>
        <div class="ms-auto gap-2 d-flex align-items-center">
            <a class="btn btn-glass btn-sm px-3" href="../index.php">Store</a>
            <a class="btn btn-glass btn-sm px-3" href="dashboard.php">Dashboard</a>
            <a class="btn btn-glass btn-sm px-3 text-danger border-danger border-opacity-50 fw-semibold" href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h3 class="fw-bold text-white mb-0">Saved in Wishlist (<?= count($wishlist_books) ?>)</h3>
        <a href="dashboard.php" class="btn btn-glass btn-sm">← Back to Dashboard</a>
    </div>

    <div class="row g-4">
        <?php if (count($wishlist_books) > 0): ?>
            <?php foreach ($wishlist_books as $book): ?>
                <div class="col-md-3">
                    <div class="book-card h-100 d-flex flex-column p-3">
                        <span class="badge bg-primary bg-opacity-25 text-info mb-2 align-self-start"><?= htmlspecialchars($book['genre_name'] ?? 'General') ?></span>
                        <h6 class="fw-bold text-white mb-1"><?= htmlspecialchars($book['title']) ?></h6>
                        <p class="text-white-50 small mb-3">By <?= htmlspecialchars($book['author_name'] ?? 'Author') ?></p>
                        <h5 class="text-warning fw-bold mb-3">₹<?= number_format($book['price'], 2) ?></h5>
                        <div class="mt-auto d-flex gap-2">
                            <a href="checkout.php?book_id=<?= $book['id'] ?>" class="btn btn-primary-glow btn-sm w-100">Buy Now</a>
                            <a href="wishlist.php?remove=<?= $book['id'] ?>" class="btn btn-outline-danger btn-sm" title="Remove">✕</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <p class="text-white-50">Your wishlist is empty. <a href="../index.php" class="text-info">Explore Store</a></p>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include 'ai_floating_btn.php'; ?>
</body>
</html>