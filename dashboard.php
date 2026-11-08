<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// 1. User Name & Info Fetch
$user_stmt = $pdo->prepare("SELECT name, email, role FROM users WHERE id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch();
$user_name = $user['name'] ?? 'Reader';
$is_admin = ($user['role'] ?? 'member') === 'admin';

// 2. Count Owned E-Books
$ebook_stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND payment_status = 'completed'");
$ebook_stmt->execute([$user_id]);
$owned_ebooks_count = (int)$ebook_stmt->fetchColumn();

// 3. Count Wishlist Items
$wishlist_stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
$wishlist_stmt->execute([$user_id]);
$wishlist_count = (int)$wishlist_stmt->fetchColumn();

// 4. Sum Total Pages Tracked
$pages_stmt = $pdo->prepare("SELECT COALESCE(SUM(current_page), 0) FROM reading_progress WHERE user_id = ?");
$pages_stmt->execute([$user_id]);
$total_pages_tracked = (int)$pages_stmt->fetchColumn();

// 5. Fetch Active Books on Shelf
$shelf_stmt = $pdo->prepare("
    SELECT b.id, b.title, b.author_id, a.name AS author_name, g.name AS genre_name,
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
$shelf_stmt->execute([$user_id]);
$shelf_books = $shelf_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Digital Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=280">
</head>
<body class="admin-full-page">

<!-- Top Navigation Bar -->
<nav class="navbar navbar-expand-lg glass-nav sticky-top px-4 py-3">
    <div class="container-fluid">
        <a class="brand-text" href="index.php">⚡ DigitalLibrary</a>
        <div class="navbar-nav ms-auto gap-3 align-items-center">
            <a class="nav-link text-light" href="index.php">Store</a>
            <a class="nav-link active text-light" href="dashboard.php">Dashboard</a>
            <a class="nav-link text-light" href="ebook.php">My Library</a>
            <a class="nav-link text-light" href="wishlist.php">Wishlist</a>
            <a class="nav-link text-info fw-semibold" href="recommendations.php">✨ AI Picks</a>
            <?php if ($is_admin): ?>
                <a class="btn btn-sm btn-outline-warning px-3" href="admin_dashboard.php">⚙️ Admin Panel</a>
            <?php endif; ?>
            <a class="btn btn-sm btn-outline-danger px-3" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container my-5">

    <!-- Flash Error Warning -->
    <?php if (isset($_SESSION['error_flash'])): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            🔒 <?= htmlspecialchars($_SESSION['error_flash']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error_flash']); ?>
    <?php endif; ?>
    
    <!-- Welcome Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-5">
        <div>
            <h2 class="hero-title mb-1">Welcome, <?= htmlspecialchars($user_name) ?>! 👋</h2>
            <p class="text-white-50 mb-0">Track your reading milestones, access shelf, and view recommendations</p>
        </div>
        <div>
            <a href="index.php" class="btn btn-primary-glow">+ Browse More Books</a>
        </div>
    </div>

    <!-- Quick Stats Metric Cards -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="stat-card text-center p-4">
                <small class="text-white-50 text-uppercase fw-bold letter-spacing-1">My E-Books</small>
                <h1 class="stat-number my-2"><?= $owned_ebooks_count ?></h1>
                <p class="text-white-50 small mb-3">Owned in digital library</p>
                <a href="ebook.php" class="btn btn-glass btn-sm w-100">Open Library</a>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card text-center p-4">
                <small class="text-white-50 text-uppercase fw-bold letter-spacing-1">Wishlist Saved</small>
                <h1 class="stat-number my-2"><?= $wishlist_count ?></h1>
                <p class="text-white-50 small mb-3">Saved for future reading</p>
                <a href="wishlist.php" class="btn btn-glass btn-sm w-100">View Wishlist</a>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card text-center p-4">
                <small class="text-white-50 text-uppercase fw-bold letter-spacing-1">Pages Progress</small>
                <h1 class="stat-number my-2" style="color: #4ade80;"><?= $total_pages_tracked ?></h1>
                <p class="text-white-50 small mb-3">Total pages tracked</p>
                <a href="recommendations.php" class="btn btn-primary-glow btn-sm w-100">Get AI Suggestions</a>
            </div>
        </div>
    </div>

    <!-- Continue Reading Shelf (Fixed Dark Transparent Theme) -->
    <div class="shelf-container-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold text-white mb-0">📖 Continue Reading</h4>
            <a href="ebook.php" class="text-info small text-decoration-none">View All Books →</a>
        </div>

        <?php if (!empty($shelf_books)): ?>
            <div class="row g-4">
                <?php foreach ($shelf_books as $book): 
                    $percent = min(100, round(($book['current_page'] / $book['total_pages']) * 100));
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="shelf-card h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-primary bg-opacity-25 text-info"><?= htmlspecialchars($book['genre_name'] ?? 'E-Book') ?></span>
                                    <small class="text-warning fw-semibold"><?= $percent ?>% Completed</small>
                                </div>
                                <h5 class="fw-bold text-white mb-1"><?= htmlspecialchars($book['title']) ?></h5>
                                <p class="text-white-50 small mb-3">By <?= htmlspecialchars($book['author_name'] ?? 'Author') ?></p>
                                
                                <!-- Progress Bar -->
                                <div class="progress-bar-custom mb-3">
                                    <div class="progress-fill" style="width: <?= $percent ?>%;"></div>
                                </div>
                                <small class="text-white-50 d-block mb-3">Page <?= $book['current_page'] ?> of <?= $book['total_pages'] ?></small>
                            </div>

                            <a href="reader.php?book_id=<?= $book['id'] ?>" class="btn btn-primary-glow btn-sm w-100 text-center">
                                Continue Reading →
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <p class="text-white-50 mb-3">You don't have any active books in your shelf.</p>
                <a href="index.php" class="btn btn-primary-glow btn-sm">Explore Store to Buy</a>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- AI Chatbot Trigger -->
<a id="chatbot-btn" href="chatbot_page.php" title="Ask AI Assistant">AI</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>