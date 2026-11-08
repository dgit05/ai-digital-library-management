<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$book_id = (int)($_GET['book_id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Verify Purchase Ownership
$verify = $pdo->prepare("SELECT id FROM orders WHERE user_id = ? AND book_id = ? AND payment_status = 'completed'");
$verify->execute([$user_id, $book_id]);
if (!$verify->fetch()) {
    header("Location: checkout.php?book_id=" . $book_id);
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
    die("Book not found.");
}

// Fetch Current Page Progress
$prog = $pdo->prepare("SELECT current_page FROM reading_progress WHERE user_id = ? AND book_id = ?");
$prog->execute([$user_id, $book_id]);
$current_page = (int)($prog->fetchColumn() ?: 1);

// Handle Page Navigation or Bookmark update
if (isset($_POST['page_update'])) {
    $new_page = max(1, min(100, (int)$_POST['page_num']));
    $update_stmt = $pdo->prepare("INSERT INTO reading_progress (user_id, book_id, current_page) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE current_page = ?");
    $update_stmt->execute([$user_id, $book_id, $new_page, $new_page]);
    header("Location: reader.php?book_id=" . $book_id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reading: <?= htmlspecialchars($book['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=70">
</head>
<body>

<!-- Reader Navigation Bar -->
<nav class="navbar navbar-expand-lg glass-nav sticky-top px-4 py-2">
    <div class="container-fluid">
        <div class="d-flex align-items-center gap-3">
            <a class="brand-text" href="dashboard.php">⚡ Reader Mode</a>
            <span class="badge bg-primary bg-opacity-25 text-info"><?= htmlspecialchars($book['genre_name'] ?? 'E-Book') ?></span>
        </div>

        <!-- Customization Controls -->
        <div class="reader-toolbar my-1">
            <button class="reader-tool-btn" onclick="changeFontSize(-1)" title="Decrease Font">A-</button>
            <button class="reader-tool-btn" onclick="changeFontSize(1)" title="Increase Font">A+</button>
            <span class="text-secondary">|</span>
            <button class="reader-tool-btn" onclick="setTheme('dark')" title="Dark Theme">🌙</button>
            <button class="reader-tool-btn" onclick="setTheme('sepia')" title="Sepia Paper">📜</button>
            <button class="reader-tool-btn" onclick="setTheme('white')" title="Clean White">☀️</button>
        </div>

        <div>
            <a href="dashboard.php" class="btn btn-glass btn-sm">✕ Exit to Dashboard</a>
        </div>
    </div>
</nav>

<div class="container my-5">
    <div class="reader-container" id="readingArea">
        
        <!-- Header Section -->
        <div class="reader-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h3 class="fw-bold mb-1" id="bookTitle"><?= htmlspecialchars($book['title']) ?></h3>
                <small class="text-secondary">By <?= htmlspecialchars($book['author_name'] ?? 'Author') ?> • Authorized Digital Reader</small>
            </div>
            <div class="text-end">
                <span class="badge bg-secondary bg-opacity-50 text-warning px-3 py-2 rounded-pill fs-6">
                    Page <?= $current_page ?> / 100
                </span>
            </div>
        </div>

        <!-- Dynamic Chapter Content Canvas -->
        <div class="reader-body" id="readerText">
            <h4>Chapter <?= ceil($current_page / 10) ?>: Fundamentals of Architectural Thinking</h4>
            <p>
                In the modern landscape of software engineering, code is not merely instructions executed by a machine; it is the living documentation of systems and business workflows. True software craftsmanship demands that we balance agility with rigorous structure.
            </p>
            <p>
                As systems scale from isolated components into large-scale cloud microservices, architectural debt becomes the single largest barrier to progress. Encapsulation, predictable dependency flows, and decoupling side-effects from domain calculations form the backbone of maintainable infrastructure.
            </p>
            <blockquote class="p-3 my-4 rounded-3 border-start border-4 border-primary" style="background: rgba(147, 51, 234, 0.1);">
                "The only way to go fast, is to go well. Every time you cut corners, the friction created slows down tomorrow's innovation."
            </blockquote>
            <p>
                Your progress is continuously tracked. Whenever you resume reading from your dashboard, the system retrieves your saved state automatically, ensuring a seamless uninterrupted reading continuum across devices.
            </p>
        </div>

        <!-- Navigation & Bookmark Actions -->
        <div class="pt-4 mt-4 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
            <form method="POST" class="d-inline">
                <input type="hidden" name="page_num" value="<?= max(1, $current_page - 1) ?>">
                <button type="submit" name="page_update" class="btn btn-glass btn-sm" <?= $current_page <= 1 ? 'disabled' : '' ?>>
                    ← Previous Page
                </button>
            </form>

            <form method="POST" class="d-inline">
                <input type="hidden" name="page_num" value="<?= $current_page ?>">
                <button type="submit" name="page_update" class="btn btn-primary-glow btn-sm px-4">
                    🔖 Bookmark Page <?= $current_page ?>
                </button>
            </form>

            <form method="POST" class="d-inline">
                <input type="hidden" name="page_num" value="<?= min(100, $current_page + 1) ?>">
                <button type="submit" name="page_update" class="btn btn-glass btn-sm" <?= $current_page >= 100 ? 'disabled' : '' ?>>
                    Next Page →
                </button>
            </form>
        </div>

    </div>
</div>

<script>
let currentFontSize = 18;

function changeFontSize(delta) {
    currentFontSize = Math.max(14, Math.min(26, currentFontSize + delta * 2));
    document.getElementById('readerText').style.fontSize = currentFontSize + 'px';
}

function setTheme(mode) {
    const area = document.getElementById('readingArea');
    area.classList.remove('theme-sepia', 'theme-white');
    if (mode === 'sepia') area.classList.add('theme-sepia');
    if (mode === 'white') area.classList.add('theme-white');
}
</script>

</body>
</html>