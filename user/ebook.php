<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Fully Dynamic Native PDF Page Detector
function detectPdfTotalPages($filepath) {
    if (!file_exists($filepath) || !is_readable($filepath)) {
        return 100;
    }

    $content = @file_get_contents($filepath);
    if ($content === false) {
        return 100;
    }

    if (preg_match('/\/Type\s*\/Pages[^>]*?\/Count\s+(\d+)/s', $content, $m)) {
        return (int)$m[1];
    }
    if (preg_match_all('/\/Count\s+(\d+)/', $content, $m)) {
        return (int)max($m[1]);
    }
    if (preg_match_all("/\/Type\s*\/Page\b(?!\s*s)/", $content, $m)) {
        return count($m[0]);
    }

    return 100;
}

// Fetch purchased titles along with order_id and saved reading progress
$shelf_stmt = $pdo->prepare("
    SELECT 
        b.id,
        b.title,
        b.price,
        b.file_path,
        g.name AS genre_name, 
        a.name AS author_name,
        o.id AS order_id,
        COALESCE(rp.current_page, 1) AS current_page
    FROM orders o
    JOIN books b ON o.book_id = b.id
    LEFT JOIN genres g ON b.genre_id = g.id
    LEFT JOIN authors a ON b.author_id = a.id
    LEFT JOIN reading_progress rp ON (rp.book_id = b.id AND rp.user_id = o.user_id)
    WHERE o.user_id = ? AND o.payment_status = 'completed'
    ORDER BY o.id DESC
");
$shelf_stmt->execute([$user_id]);
$purchased_books = $shelf_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Digital E-Book Shelf - DigitalLibrary</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-full-page">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg glass-nav sticky-top px-4 py-2">
    <div class="container-fluid d-flex align-items-center justify-content-between">
        <a class="brand-signature" href="dashboard.php">
            <span class="brand-bolt">⚡</span>
            <span class="brand-text-gradient">DigitalLibrary</span>
        </a>
        <div class="d-flex align-items-center gap-3">
            <a href="../index.php" class="nav-link text-white-50">Store</a>
            <a href="dashboard.php" class="nav-link text-white-50">Dashboard</a>
            <a href="ebook.php" class="nav-link text-white active fw-bold">My Library</a>
            <a href="wishlist.php" class="nav-link text-white-50">Wishlist</a>
            <a href="reports_issue.php" class="nav-link text-white-50">Support</a>
            <a href="recommendations.php" class="nav-link text-white-50">✨ AI Picks</a>
            <a href="../logout.php" class="btn btn-glass btn-sm px-3 text-danger border-danger border-opacity-50 fw-semibold">Logout</a>
        </div>
    </div>
</nav>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-white mb-1">My Digital E-Book Shelf 📚</h3>
            <p class="text-white-50 mb-0">Your lifetime licensed digital copies with synced reading progress</p>
        </div>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-glass btn-sm px-3">← Back to Dashboard</a>
            <a href="../index.php" class="btn btn-primary-glow btn-sm px-3">+ Buy More Books</a>
        </div>
    </div>

    <?php if (!empty($purchased_books)): ?>
        <div class="row g-4 align-items-stretch">
            <?php foreach ($purchased_books as $book): ?>
                <?php
                    $filename = basename(trim($book['file_path'] ?? ''));
                    $pdf_disk_path = __DIR__ . '/../books/' . $filename;

                    if (!file_exists($pdf_disk_path)) {
                        $books_dir = __DIR__ . '/../books/';
                        if (is_dir($books_dir)) {
                            $files = scandir($books_dir);
                            $first_word = strtolower(explode(' ', trim($book['title']))[0]);
                            foreach ($files as $f) {
                                if (str_contains(strtolower($f), $first_word) && pathinfo($f, PATHINFO_EXTENSION) === 'pdf') {
                                    $pdf_disk_path = $books_dir . $f;
                                    break;
                                }
                            }
                        }
                    }

                    $total_pg = detectPdfTotalPages($pdf_disk_path);
                    $curr_pg = (int)($book['current_page'] ?? 1);
                    $percent = min(100, max(1, round(($curr_pg / $total_pg) * 100)));
                ?>
                <div class="col-12 col-md-6 col-lg-6 d-flex">
                    <div class="p-4 rounded-4 w-100 d-flex flex-column justify-content-between" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(168, 85, 247, 0.2); backdrop-filter: blur(10px);">
                        
                        <!-- Top Info Area -->
                        <div>
                            <div class="d-flex gap-3 align-items-start mb-3">
                                <div class="rounded-3 d-flex flex-column align-items-center justify-content-center text-center p-2 text-white fw-bold shadow-sm flex-shrink-0" style="width: 85px; height: 110px; background: linear-gradient(135deg, #38bdf8, #818cf8); font-size: 0.75rem;">
                                    <span class="badge bg-dark mb-1" style="font-size: 0.6rem;">E-BOOK</span>
                                    📖
                                    <small class="mt-1 text-truncate w-100" style="font-size: 0.65rem;"><?= htmlspecialchars($book['genre_name'] ?? 'Book') ?></small>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <span class="badge bg-info bg-opacity-25 text-info mb-1"><?= htmlspecialchars($book['genre_name'] ?? 'General') ?></span>
                                    <h5 class="fw-bold text-white mb-1" style="min-height: 48px; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="<?= htmlspecialchars($book['title']) ?>">
                                        <?= htmlspecialchars($book['title']) ?>
                                    </h5>
                                    <small class="text-white-50 d-block mb-1 text-truncate">By <?= htmlspecialchars($book['author_name'] ?? 'Renowned Author') ?></small>
                                    <span class="badge bg-success bg-opacity-25 text-success">✓ Active License</span>
                                </div>
                            </div>

                            <!-- Progress Indicator -->
                            <div class="d-flex justify-content-between text-white-50 small mb-1">
                                <span>Reading Progress</span>
                                <span class="text-warning fw-bold"><?= $percent ?>% (Pg <?= $curr_pg ?>/<?= $total_pg ?>)</span>
                            </div>
                            <div class="progress mb-4" style="height: 6px; background: rgba(255, 255, 255, 0.08); border-radius: 4px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $percent ?>%; border-radius: 4px;"></div>
                            </div>
                        </div>

                        <!-- Bottom Buttons Area (Pinned to Bottom) -->
                        <div class="d-flex gap-2 pt-2">
                            <a href="reader.php?book_id=<?= $book['id'] ?>" class="btn btn-primary-glow btn-sm px-3">
                                📖 Continue Reading
                            </a>
                            <a href="invoice.php?order_id=<?= $book['order_id'] ?>&book_id=<?= $book['id'] ?>" target="_blank" class="btn btn-glass btn-sm px-3">
                                📄 Invoice
                            </a>
                        </div>

                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5 text-white-50">
            <p>You have not purchased any e-books yet.</p>
            <a href="../index.php" class="btn btn-primary-glow btn-sm">Explore Store</a>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include 'ai_floating_btn.php'; ?>
</body>
</html>