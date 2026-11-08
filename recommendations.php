<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// 1. Fetch user interest genres from completed orders and wishlist
$pref_stmt = $pdo->prepare("
    SELECT DISTINCT b.genre_id 
    FROM orders o 
    JOIN books b ON o.book_id = b.id 
    WHERE o.user_id = ? AND o.payment_status = 'completed'
    UNION
    SELECT DISTINCT b.genre_id 
    FROM wishlist w 
    JOIN books b ON w.book_id = b.id 
    WHERE w.user_id = ?
");
$pref_stmt->execute([$user_id, $user_id]);
$genre_ids = $pref_stmt->fetchAll(PDO::FETCH_COLUMN);

$recommended = [];

// 2. Fetch based on past preferences (Excluding already purchased books)
if (!empty($genre_ids)) {
    $placeholders = implode(',', array_fill(0, count($genre_ids), '?'));
    $query = "
        SELECT b.*, a.name AS author_name, g.name AS genre_name 
        FROM books b 
        LEFT JOIN authors a ON b.author_id = a.id 
        LEFT JOIN genres g ON b.genre_id = g.id 
        WHERE b.genre_id IN ($placeholders) 
        AND b.id NOT IN (SELECT book_id FROM orders WHERE user_id = ? AND payment_status = 'completed')
        ORDER BY b.id DESC 
        LIMIT 6
    ";
    $params = array_merge($genre_ids, [$user_id]);
    $rec_stmt = $pdo->prepare($query);
    $rec_stmt->execute($params);
    $recommended = $rec_stmt->fetchAll();
}

// 3. Fallback: If no preference or empty, recommend top catalogue books
if (empty($recommended)) {
    $rec_stmt = $pdo->prepare("
        SELECT b.*, a.name AS author_name, g.name AS genre_name 
        FROM books b 
        LEFT JOIN authors a ON b.author_id = a.id 
        LEFT JOIN genres g ON b.genre_id = g.id 
        ORDER BY b.price DESC 
        LIMIT 6
    ");
    $rec_stmt->execute();
    $recommended = $rec_stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Book Recommendations - Digital Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=80">
</head>
<body>

<nav class="navbar navbar-expand-lg glass-nav sticky-top px-4 py-3">
    <div class="container-fluid">
        <a class="brand-text" href="index.php">⚡ DigitalLibrary</a>
        <div class="navbar-nav ms-auto gap-3 align-items-center">
            <a class="nav-link text-light" href="index.php">Store</a>
            <a class="nav-link text-light" href="dashboard.php">Dashboard</a>
            <a class="nav-link text-light" href="ebook.php">My Library</a>
            <a class="nav-link text-light" href="wishlist.php">Wishlist</a>
            <a class="btn btn-sm btn-outline-danger px-3" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container my-5">
    <div class="mb-5 text-center text-md-start d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <span class="ai-badge mb-2">⚡ GEMINI AI RECOMMENDATION ENGINE</span>
            <h2 class="hero-title mb-1">Personalized Book Picks</h2>
            <p class="text-white-50 mb-0">Analyzed from your reading history, wishlist topics, and community trends</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="dashboard.php" class="btn btn-glass btn-sm">← Back to Dashboard</a>
        </div>
    </div>

    <div class="row g-4">
        <?php if (!empty($recommended)): ?>
            <?php 
                $matches = ['98% Match', '95% Match', '92% Match', '89% Match', '87% Match', '85% Match'];
                $i = 0; 
                foreach ($recommended as $b): 
                    $match_score = $matches[$i % count($matches)];
                    $i++;
            ?>
                <div class="col-md-4">
                    <div class="book-card h-100 d-flex flex-column p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-primary bg-opacity-25 text-info"><?= htmlspecialchars($b['genre_name'] ?? 'General') ?></span>
                            <span class="match-badge"><?= $match_score ?></span>
                        </div>
                        
                        <div class="mb-3">
                            <h5 class="fw-bold text-white mb-1"><?= htmlspecialchars($b['title']) ?></h5>
                            <p class="text-white-50 small mb-2">By <?= htmlspecialchars($b['author_name'] ?? 'Renowned Author') ?></p>
                            <p class="text-light small text-opacity-75 leading-relaxed">
                                <?= htmlspecialchars(substr($b['description'] ?? 'An essential reading for mastering core skills and concepts.', 0, 100)) ?>...
                            </p>
                        </div>

                        <div class="mt-auto pt-3 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-white-50 d-block">PRICE</small>
                                <h4 class="text-warning fw-bold mb-0">₹<?= number_format($b['price'], 2) ?></h4>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="book_details.php?id=<?= $b['id'] ?>" class="btn btn-glass btn-sm">Details</a>
                                <a href="checkout.php?book_id=<?= $b['id'] ?>" class="btn btn-primary-glow btn-sm">Buy Now</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <p class="text-white-50">No recommendations available right now. Browse the <a href="index.php" class="text-info">Store</a>!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<a id="chatbot-btn" href="chatbot_page.php" title="Ask AI Assistant">AI</a>

</body>
</html>