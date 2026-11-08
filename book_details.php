<?php
session_start();
require_once 'database.php';

$book_id = (int)($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'] ?? null;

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

// Add Review Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!$user_id) { header("Location: login.php"); exit; }
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);
    $r_stmt = $pdo->prepare("INSERT INTO reviews (user_id, book_id, rating, comment) VALUES (?, ?, ?, ?)");
    $r_stmt->execute([$user_id, $book_id, $rating, $comment]);
    header("Location: book_details.php?id=" . $book_id);
    exit;
}

// Fetch Reviews
$rev_stmt = $pdo->prepare("SELECT r.*, u.name AS user_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.book_id = ? ORDER BY r.id DESC");
$rev_stmt->execute([$book_id]);
$reviews = $rev_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($book['title']) ?> - Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg glass-nav px-4 py-3 mb-4">
    <a class="brand-text" href="index.php">⚡ DigitalLibrary</a>
    <div class="ms-auto"><a class="btn btn-glass btn-sm px-3" href="index.php">← Back to Store</a></div>
</nav>

<div class="container my-5">
    <div class="row g-4">
        <div class="col-md-5">
            <div class="panel-card text-center py-5">
                <div style="font-size: 5rem;">📖</div>
                <span class="badge bg-primary bg-opacity-25 text-info mt-3 px-3 py-2 rounded-pill"><?= htmlspecialchars($book['genre_name']) ?></span>
                <h3 class="fw-bold text-white mt-3"><?= htmlspecialchars($book['title']) ?></h3>
                <p class="text-white-50">By <?= htmlspecialchars($book['author_name']) ?></p>
                <h2 class="text-warning fw-bold my-3">₹<?= number_format($book['price'], 2) ?></h2>
                <div class="d-flex justify-content-center gap-2">
                    <a href="checkout.php?book_id=<?= $book['id'] ?>" class="btn btn-primary-glow">Buy E-Book</a>
                    <a href="wishlist.php?add=<?= $book['id'] ?>" class="btn btn-glass">Wishlist ❤️</a>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="panel-card mb-4">
                <h4 class="fw-bold mb-3">About this E-Book</h4>
                <p class="text-white-50 leading-relaxed"><?= nl2br(htmlspecialchars($book['description'] ?: 'No detailed description available.')) ?></p>
            </div>

            <!-- Reviews Section -->
            <div class="panel-card">
                <h5 class="fw-bold mb-3">Customer Ratings & Reviews</h5>
                <?php if ($user_id): ?>
                    <form method="POST" class="mb-4">
                        <div class="row g-2 mb-2">
                            <div class="col-3">
                                <select name="rating" class="form-select">
                                    <option value="5">⭐⭐⭐⭐⭐ 5</option>
                                    <option value="4">⭐⭐⭐⭐ 4</option>
                                    <option value="3">⭐⭐⭐ 3</option>
                                    <option value="2">⭐⭐ 2</option>
                                    <option value="1">⭐ 1</option>
                                </select>
                            </div>
                            <div class="col-9">
                                <input type="text" name="comment" class="form-control" placeholder="Write your honest review..." required>
                            </div>
                        </div>
                        <button type="submit" name="submit_review" class="btn btn-primary-glow btn-sm">Post Review</button>
                    </form>
                <?php else: ?>
                    <p class="text-white-50 small"><a href="login.php" class="text-info">Login</a> to write a review.</p>
                <?php endif; ?>

                <?php foreach($reviews as $rev): ?>
                    <div class="border-top border-secondary border-opacity-25 pt-2 mt-2">
                        <div class="d-flex justify-content-between">
                            <strong><?= htmlspecialchars($rev['user_name']) ?></strong>
                            <span class="text-warning"><?= str_repeat('⭐', $rev['rating']) ?></span>
                        </div>
                        <p class="text-white-50 small mb-0"><?= htmlspecialchars($rev['comment']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>