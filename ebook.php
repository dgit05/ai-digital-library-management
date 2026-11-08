<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch all purchased books along with invoice ID & reading progress
$stmt = $pdo->prepare("
    SELECT o.id AS order_id, o.created_at AS purchase_date,
           b.id AS book_id, b.title, b.price,
           a.name AS author_name, g.name AS genre_name,
           COALESCE(rp.current_page, 1) AS current_page,
           COALESCE(rp.total_pages, 100) AS total_pages
    FROM orders o
    JOIN books b ON o.book_id = b.id
    LEFT JOIN authors a ON b.author_id = a.id
    LEFT JOIN genres g ON b.genre_id = g.id
    LEFT JOIN reading_progress rp ON (rp.book_id = b.id AND rp.user_id = o.user_id)
    WHERE o.user_id = ? AND o.payment_status = 'completed'
    ORDER BY o.id DESC
");
$stmt->execute([$user_id]);
$purchased_books = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Purchased E-Books - Digital Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=310">
</head>
<body class="admin-full-page">

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg glass-nav sticky-top px-4 py-3">
    <div class="container-fluid">
        <a class="brand-text" href="index.php">⚡ DigitalLibrary</a>
        <div class="navbar-nav ms-auto gap-3 align-items-center">
            <a class="nav-link text-light" href="index.php">Store</a>
            <a class="nav-link text-light" href="dashboard.php">Dashboard</a>
            <a class="nav-link active text-light" href="ebook.php">My Library</a>
            <a class="nav-link text-light" href="wishlist.php">Wishlist</a>
            <a class="nav-link text-info fw-semibold" href="recommendations.php">✨ AI Picks</a>
            <a class="btn btn-sm btn-outline-danger px-3" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container my-5">

    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-5">
        <div>
            <h2 class="hero-title mb-1">My Digital E-Book Shelf 📚</h2>
            <p class="text-white-50 small mb-0">Your lifetime licensed digital copies with synced reading progress</p>
        </div>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-glass btn-sm">← Back to Dashboard</a>
            <a href="index.php" class="btn btn-primary-glow btn-sm">+ Buy More Books</a>
        </div>
    </div>

    <!-- Shelf Grid -->
    <?php if (!empty($purchased_books)): ?>
        <div class="row g-4">
            <?php 
                $cover_gradients = ['cover-grad-1', 'cover-grad-2', 'cover-grad-3', 'cover-grad-4', 'cover-grad-5'];
                $idx = 0;
                foreach ($purchased_books as $book): 
                    $grad = $cover_gradients[$idx % count($cover_gradients)];
                    $idx++;
                    $percent = min(100, round(($book['current_page'] / $book['total_pages']) * 100));
            ?>
                <div class="col-lg-6">
                    <div class="library-card d-flex flex-column flex-sm-row gap-4 align-items-sm-center">
                        
                        <!-- 3D Mini Book Cover -->
                        <div class="library-poster <?= $grad ?>">
                            <div class="cover-title-text text-white"><?= htmlspecialchars(mb_strimwidth($book['title'], 0, 20, '..')) ?></div>
                            <div class="d-flex justify-content-between align-items-end text-white">
                                <span style="font-size: 0.9rem;">📖</span>
                                <small style="font-size: 0.55rem;"><?= htmlspecialchars(mb_strimwidth($book['author_name'] ?? 'Author', 0, 8, '.')) ?></small>
                            </div>
                        </div>

                        <!-- Info & Reading Status -->
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-primary bg-opacity-25 text-info"><?= htmlspecialchars($book['genre_name'] ?? 'Technology') ?></span>
                                <span class="badge bg-success bg-opacity-25 text-success">Active License</span>
                            </div>

                            <h5 class="fw-bold text-white mb-1"><?= htmlspecialchars($book['title']) ?></h5>
                            <p class="text-white-50 small mb-3">By <?= htmlspecialchars($book['author_name'] ?? 'Renowned Author') ?></p>

                            <!-- Progress Track -->
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small text-white-50 mb-1">
                                    <span>Reading Progress</span>
                                    <span class="text-warning fw-semibold"><?= $percent ?>% (Pg <?= $book['current_page'] ?>/<?= $book['total_pages'] ?>)</span>
                                </div>
                                <div class="progress-bar-custom">
                                    <div class="progress-fill" style="width: <?= $percent ?>%;"></div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-flex gap-2 flex-wrap">
                                <a href="reader.php?book_id=<?= $book['book_id'] ?>" class="btn btn-primary-glow btn-sm px-3">
                                    📖 Continue Reading
                                </a>
                                <a href="invoice.php?order_id=<?= $book['order_id'] ?>" target="_blank" class="btn btn-glass btn-sm px-3">
                                    🧾 Invoice
                                </a>
                            </div>
                        </div>

                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5 library-card">
            <h4 class="text-white mb-2">No purchased e-books yet</h4>
            <p class="text-white-50 mb-4">Discover bestsellers and master your skills with digital e-books.</p>
            <a href="index.php" class="btn btn-primary-glow px-4 py-2">Explore Storefront</a>
        </div>
    <?php endif; ?>

</div>

<!-- AI Chatbot Trigger -->
<a id="chatbot-btn" href="chatbot_page.php" title="Ask AI Assistant">AI</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>