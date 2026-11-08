<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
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
    <title>My Wishlist - Digital Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg glass-nav px-4 py-3 mb-4">
    <a class="brand-text" href="index.php">⚡ DigitalLibrary</a>
    <div class="ms-auto gap-2 d-flex">
        <a class="btn btn-glass btn-sm px-3" href="index.php">Store</a>
        <a class="btn btn-glass btn-sm px-3" href="dashboard.php">Dashboard</a>
    </div>
</nav>

<div class="container my-5">
    <h3 class="fw-bold text-white mb-4">Saved in Wishlist (<?= count($wishlist_books) ?>)</h3>
    <div class="row g-4">
        <?php if (count($wishlist_books) > 0): ?>
            <?php foreach ($wishlist_books as $book): ?>
                <div class="col-md-3">
                    <div class="book-card h-100 d-flex flex-column p-3">
                        <span class="badge bg-primary bg-opacity-25 text-info mb-2 align-self-start"><?= htmlspecialchars($book['genre_name']) ?></span>
                        <h6 class="fw-bold text-white mb-1"><?= htmlspecialchars($book['title']) ?></h6>
                        <p class="text-white-50 small mb-3">By <?= htmlspecialchars($book['author_name']) ?></p>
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
                <p class="text-white-50">Your wishlist is empty. <a href="index.php" class="text-info">Explore Store</a></p>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>