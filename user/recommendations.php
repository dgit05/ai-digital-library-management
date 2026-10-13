<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// 1. Fetch user's purchased & wishlisted genres for behavioral personalization
$genre_ids = [];

// From Orders
$stmt_orders = $pdo->prepare("SELECT DISTINCT b.genre_id FROM orders o JOIN books b ON o.book_id = b.id WHERE o.user_id = ? AND o.payment_status = 'completed'");
$stmt_orders->execute([$user_id]);
$purchased_genres = $stmt_orders->fetchAll(PDO::FETCH_COLUMN);
$genre_ids = array_merge($genre_ids, $purchased_genres);

// From Wishlist
$stmt_wish = $pdo->prepare("SELECT DISTINCT b.genre_id FROM wishlist w JOIN books b ON w.book_id = b.id WHERE w.user_id = ?");
$stmt_wish->execute([$user_id]);
$wish_genres = $stmt_wish->fetchAll(PDO::FETCH_COLUMN);
$genre_ids = array_merge($genre_ids, $wish_genres);

$unique_genres = array_filter(array_unique($genre_ids));

// 2. Query Recommendations (Exclude books user already owns)
if (!empty($unique_genres)) {
    $placeholders = implode(',', array_fill(0, count($unique_genres), '?'));
    $sql = "
        SELECT b.*, a.name AS author_name, g.name AS genre_name 
        FROM books b 
        LEFT JOIN authors a ON b.author_id = a.id 
        LEFT JOIN genres g ON b.genre_id = g.id 
        WHERE b.id NOT IN (
            SELECT book_id FROM orders WHERE user_id = ? AND payment_status = 'completed'
        )
        AND b.genre_id IN ($placeholders)
        ORDER BY b.id DESC LIMIT 8
    ";
    $params = array_merge([$user_id], array_values($unique_genres));
    $rec_stmt = $pdo->prepare($sql);
    $rec_stmt->execute($params);
    $recommended_books = $rec_stmt->fetchAll();
} else {
    $recommended_books = [];
}

// Fallback: If no behavior data exists or recommendations are empty, show trending titles
if (empty($recommended_books)) {
    $fallback_stmt = $pdo->prepare("
        SELECT b.*, a.name AS author_name, g.name AS genre_name 
        FROM books b 
        LEFT JOIN authors a ON b.author_id = a.id 
        LEFT JOIN genres g ON b.genre_id = g.id 
        WHERE b.id NOT IN (
            SELECT book_id FROM orders WHERE user_id = ? AND payment_status = 'completed'
        )
        ORDER BY b.id DESC LIMIT 8
    ");
    $fallback_stmt->execute([$user_id]);
    $recommended_books = $fallback_stmt->fetchAll();
}

$cover_gradients = ['cover-grad-1', 'cover-grad-2', 'cover-grad-3', 'cover-grad-4', 'cover-grad-5', 'cover-grad-6'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Recommendations - DigitalLibrary</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-full-page">

<!-- Header Navigation -->
<nav class="navbar navbar-expand-lg glass-nav sticky-top px-4 py-2">
    <div class="container-fluid d-flex align-items-center justify-content-between">
        <a class="brand-signature" href="dashboard.php">
            <span class="brand-bolt">⚡</span>
            <span class="brand-text-gradient">DigitalLibrary</span>
        </a>
        <div class="d-flex align-items-center gap-2">
            <a class="nav-link-custom" href="../index.php">Store</a>
            <a class="nav-link-custom" href="dashboard.php">Dashboard</a>
            <a class="nav-link-custom" href="ebook.php">My Library</a>
            <a class="nav-link-custom" href="wishlist.php">Wishlist</a>
            <a class="nav-link-custom" href="reports_issue.php">Support</a>
            <a class="nav-link-custom active text-warning" href="recommendations.php">✨ AI Picks</a>
            <a class="btn btn-glass btn-sm px-3 text-danger border-danger border-opacity-50 fw-semibold ms-2" href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container my-5">

    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-5">
        <div>
            <h2 class="hero-title mb-1">✨ AI Personalized Recommendations</h2>
            <p class="text-white-50 small mb-0">Curated specifically for you based on reading history, purchased genres, and wishlists</p>
        </div>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-glass btn-sm">← Back to Dashboard</a>
            <a href="../index.php" class="btn btn-primary-glow btn-sm">Explore All Store</a>
        </div>
    </div>

    <!-- Recommendations Grid -->
    <?php if (!empty($recommended_books)): ?>
        <div class="row g-4">
            <?php 
                $idx = 0;
                foreach ($recommended_books as $book): 
                    $grad = $cover_gradients[$idx % count($cover_gradients)];
                    $idx++;
            ?>
                <div class="col-6 col-md-4 col-lg-3 col-xl-3">
                    <div class="bms-card h-100 d-flex flex-column">
                        <div class="bms-poster-box">
                            <div class="book-cover-mock <?= $grad ?>">
                                <div class="cover-title-text"><?= htmlspecialchars(mb_strimwidth($book['title'], 0, 26, '..')) ?></div>
                                <div class="d-flex justify-content-between align-items-end">
                                    <span style="font-size: 1.1rem;">📖</span>
                                    <div class="cover-author-text text-end"><?= htmlspecialchars(mb_strimwidth($book['author_name'] ?? 'Author', 0, 12, '.')) ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <span class="text-info small fw-bold mb-1 text-truncate"><?= htmlspecialchars($book['genre_name'] ?? 'Recommended') ?></span>
                            <h6 class="fw-bold text-white mb-1 text-truncate" title="<?= htmlspecialchars($book['title']) ?>">
                                <?= htmlspecialchars($book['title']) ?>
                            </h6>
                            <small class="text-white-50 mb-3 text-truncate">By <?= htmlspecialchars($book['author_name'] ?? 'Author') ?></small>

                            <div class="mt-auto pt-2 border-top border-secondary border-opacity-25">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold text-warning fs-6">₹<?= number_format($book['price'], 0) ?></span>
                                    <a href="checkout.php?book_id=<?= $book['id'] ?>" class="btn btn-primary-glow btn-sm py-1 px-3">Buy</a>
                                </div>
                                <a href="book_details.php?id=<?= $book['id'] ?>" class="btn btn-glass btn-sm w-100 py-1" style="font-size: 0.8rem;">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5 library-card">
            <h4 class="text-white mb-2">No new recommendations right now</h4>
            <p class="text-white-50 mb-4">You have already explored or purchased all available titles in your preferred genres!</p>
            <a href="../index.php" class="btn btn-primary-glow px-4 py-2">Discover New Releases</a>
        </div>
    <?php endif; ?>

</div>

<!-- AI Floating Chatbot Trigger -->
<a id="chatbot-btn" href="../chatbot_page.php" title="Ask AI Assistant">AI</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include 'ai_floating_btn.php'; ?>
</body>
</html>