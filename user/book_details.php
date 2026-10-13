<?php
session_start();
require_once '../config/database.php';

$book_id = (int)($_GET['id'] ?? 0);

if ($book_id <= 0) {
    header("Location: ../index.php");
    exit;
}

// Fetch Book Details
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
    echo "<h3 style='color:white;text-align:center;margin-top:50px;'>Book not found! <a href='../index.php'>Back to Store</a></h3>";
    exit;
}

// Check if book is already in user wishlist
$is_wishlisted = false;
if (isset($_SESSION['user_id'])) {
    $w_chk = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND book_id = ?");
    $w_chk->execute([$_SESSION['user_id'], $book_id]);
    if ($w_chk->fetch()) {
        $is_wishlisted = true;
    }
}

// Handle Review Submission
$review_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $review_msg = 'Please log in to submit a review.';
    } else {
        $rating = (int)($_POST['rating'] ?? 5);
        $comment = trim($_POST['comment'] ?? '');
        $uid = $_SESSION['user_id'];

        if (!empty($comment)) {
            $rev_stmt = $pdo->prepare("INSERT INTO reviews (book_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
            if ($rev_stmt->execute([$book_id, $uid, $rating, $comment])) {
                $review_msg = 'Thank you! Your review has been recorded.';
            }
        }
    }
}

// Fetch Reviews
$rev_fetch = $pdo->prepare("
    SELECT r.*, u.name AS user_name 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.book_id = ? 
    ORDER BY r.id DESC LIMIT 5
");
$rev_fetch->execute([$book_id]);
$reviews = $rev_fetch->fetchAll();

// Dynamic Cover Jacket Gradient
$gradients = ['cover-grad-1', 'cover-grad-2', 'cover-grad-3', 'cover-grad-4', 'cover-grad-5', 'cover-grad-6'];
$selected_grad = $gradients[$book['id'] % count($gradients)];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($book['title']) ?> - Digital Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-full-page">

<!-- Header Navigation -->
<nav class="bms-header sticky-top px-4 py-3">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <a class="brand-text text-decoration-none fs-4 fw-bold" href="../index.php">⚡ DigitalLibrary</a>
        <div class="d-flex align-items-center gap-2">
            <a href="../index.php" class="btn btn-glass btn-sm">Storefront</a>
            <a href="wishlist.php" class="btn btn-glass btn-sm">Wishlist</a>
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="btn btn-primary-glow btn-sm">Dashboard</a>
            <?php else: ?>
                <a href="../login.php" class="btn btn-primary-glow btn-sm">Sign In</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Smooth Top-Center Pill Notification Toast -->
<?php if (isset($_SESSION['wishlist_msg'])): ?>
    <div id="toastNotification" class="smooth-alert alert-<?= $_SESSION['wishlist_type'] ?? 'success' ?>">
        <span class="fs-5">✨</span>
        <span class="small fw-semibold"><?= htmlspecialchars($_SESSION['wishlist_msg']) ?></span>
        <button type="button" class="btn-close btn-close-white ms-2" style="font-size: 0.75rem;" onclick="dismissAlert()"></button>
    </div>
    <?php 
        unset($_SESSION['wishlist_msg']); 
        unset($_SESSION['wishlist_type']); 
    ?>
<?php endif; ?>

<div class="container my-5">
    <div class="row g-4 justify-content-center">
        
        <!-- Left Side: Book Poster & Purchase Card -->
        <div class="col-lg-4 col-md-5">
            <div class="details-content-card text-center">
                
                <!-- 3D Poster Cover -->
                <div class="book-details-poster <?= $selected_grad ?> mb-4">
                    <div class="cover-title-text text-start fs-6 fw-bold"><?= htmlspecialchars($book['title']) ?></div>
                    <div class="d-flex justify-content-between align-items-end">
                        <span style="font-size: 1.6rem;">📖</span>
                        <div class="cover-author-text text-end small"><?= htmlspecialchars($book['author_name'] ?? 'Author') ?></div>
                    </div>
                </div>

                <div class="mb-3">
                    <span class="details-badge-pill"><?= htmlspecialchars($book['genre_name'] ?? 'Technology') ?></span>
                </div>

                <h4 class="fw-bold text-white mb-1"><?= htmlspecialchars($book['title']) ?></h4>
                <p class="text-white-50 small mb-3">Authored by <span class="text-light fw-semibold"><?= htmlspecialchars($book['author_name'] ?? 'Author') ?></span></p>

                <div class="d-flex justify-content-center align-items-center gap-2 mb-4">
                    <span class="fs-3 fw-bold text-warning">₹<?= number_format($book['price'], 2) ?></span>
                    <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25">Lifetime Access</span>
                </div>

                <div class="d-grid gap-2">
                    <a href="checkout.php?book_id=<?= $book['id'] ?>" class="btn btn-primary-glow py-2 fw-semibold">
                        ⚡ Instant Buy & Read
                    </a>

                    <!-- Smart Toggle Wishlist Button -->
                    <?php if ($is_wishlisted): ?>
                        <a href="wishlist_action.php?book_id=<?= $book['id'] ?>&action=remove" class="btn btn-outline-danger py-2">
                            💔 In Wishlist (Click to Remove)
                        </a>
                    <?php else: ?>
                        <a href="wishlist_action.php?book_id=<?= $book['id'] ?>" class="btn btn-glass py-2">
                            ❤ Add to Wishlist
                        </a>
                    <?php endif; ?>
                </div>

                <div class="mt-4 pt-3 border-top border-secondary border-opacity-25 text-start">
                    <div class="small text-white-50 d-flex justify-content-between mb-1">
                        <span>Format:</span>
                        <strong class="text-white">Interactive E-Reader (PDF)</strong>
                    </div>
                    <div class="small text-white-50 d-flex justify-content-between mb-1">
                        <span>Sync:</span>
                        <strong class="text-info">Realtime Progress Tracking</strong>
                    </div>
                    <div class="small text-white-50 d-flex justify-content-between">
                        <span>License:</span>
                        <strong class="text-white">Personal DRM Enabled</strong>
                    </div>
                </div>

            </div>
        </div>

        <!-- Right Side: About this E-Book & Reader Reviews -->
        <div class="col-lg-7 col-md-7">
            
            <!-- About this E-Book Card -->
            <div class="details-content-card mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="fw-bold text-white mb-0">📖 About this E-Book</h4>
                    <span class="text-warning small fw-bold">★ 4.8 / 5.0 (Reader Rating)</span>
                </div>
                
                <p class="text-white-50 lead fs-6 mb-4" style="line-height: 1.8;">
                    <?= nl2br(htmlspecialchars($book['description'] ?: 'Learn programming fundamentals, practical techniques, architectural paradigms, and real-world implementations tailored for developers and learners alike.')) ?>
                </p>

                <h6 class="fw-bold text-white mb-3">Key Highlights & What You Will Learn:</h6>
                <div class="row g-3 text-white-50 small mb-2">
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-success">✔</span> Industry-standard best practices
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-success">✔</span> Hands-on practical exercises
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-success">✔</span> In-browser reader with automatic page sync
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-success">✔</span> Verified GST Tax Invoice upon checkout
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customer Reviews Card -->
            <div class="details-content-card">
                <h5 class="fw-bold text-white mb-3">⭐ Reader Feedback & Reviews</h5>

                <?php if (!empty($review_msg)): ?>
                    <div class="alert alert-info py-2 small mb-3"><?= htmlspecialchars($review_msg) ?></div>
                <?php endif; ?>

                <!-- Review Submission Form -->
                <form method="POST" action="book_details.php?id=<?= $book['id'] ?>" class="mb-4 pb-4 border-bottom border-secondary border-opacity-25">
                    <div class="row g-2 mb-2">
                        <div class="col-sm-4">
                            <select name="rating" class="bms-search-box py-2">
                                <option value="5" class="text-dark">★★★★★ (5/5)</option>
                                <option value="4" class="text-dark">★★★★☆ (4/5)</option>
                                <option value="3" class="text-dark">★★★☆☆ (3/5)</option>
                                <option value="2" class="text-dark">★★☆☆☆ (2/5)</option>
                                <option value="1" class="text-dark">★☆☆☆☆ (1/5)</option>
                            </select>
                        </div>
                        <div class="col-sm-8">
                            <input type="text" name="comment" class="bms-search-box py-2" placeholder="Write your honest review..." required>
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="submit" name="submit_review" class="btn btn-primary-glow btn-sm px-4">Post Review</button>
                    </div>
                </form>

                <!-- Reviews Feed -->
                <?php if (!empty($reviews)): ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($reviews as $rev): ?>
                            <div class="review-item-box">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="text-white small"><?= htmlspecialchars($rev['user_name']) ?></strong>
                                    <span class="text-warning small"><?= str_repeat('★', $rev['rating']) ?><?= str_repeat('☆', 5 - $rev['rating']) ?></span>
                                </div>
                                <p class="text-white-50 small mb-0"><?= htmlspecialchars($rev['comment']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-white-50 small mb-0">No reader reviews yet. Be the first to share your thoughts!</p>
                <?php endif; ?>

            </div>

        </div>

    </div>
</div>

<!-- AI Chatbot Trigger -->
<a id="chatbot-btn" href="../chatbot_page.php" title="Ask AI Assistant">AI</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
function dismissAlert() {
    const alertBox = document.getElementById('toastNotification');
    if (alertBox) {
        alertBox.classList.add('hide-toast');
        setTimeout(() => alertBox.remove(), 400);
    }
}

document.addEventListener("DOMContentLoaded", function () {
    const alertBox = document.getElementById('toastNotification');
    if (alertBox) {
        setTimeout(dismissAlert, 3500);
    }
});
</script>
<?php include 'ai_floating_btn.php'; ?>
</body>
</html>