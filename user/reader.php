<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$book_id = (int)($_GET['book_id'] ?? 0);
$user_id = (int)$_SESSION['user_id'];

// 1. Verify Purchase Ownership
$verify = $pdo->prepare("SELECT id FROM orders WHERE user_id = ? AND book_id = ? AND payment_status = 'completed'");
$verify->execute([$user_id, $book_id]);
if (!$verify->fetch()) {
    header("Location: checkout.php?book_id=" . $book_id);
    exit;
}

// 2. Fetch Book Details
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
    die("Book not found. <a href='ebook.php'>Back to Library</a>");
}

// 3. Resolve PDF Path Directly from books folder
$has_pdf = false;
$pdf_url = '';

// Check both file_path and pdf_file columns
$filename = basename(trim($book['file_path'] ?? ($book['pdf_file'] ?? '')));

if (!empty($filename)) {
    $target_file = __DIR__ . '/../books/' . $filename;
    if (file_exists($target_file)) {
        $has_pdf = true;
        $pdf_url = '../books/' . rawurlencode($filename);
    }
}

// Fallback search by title keyword if exact filename not in database
if (!$has_pdf) {
    $books_dir = __DIR__ . '/../books/';
    if (is_dir($books_dir)) {
        $all_files = scandir($books_dir);
        $title_lower = strtolower($book['title']);
        foreach ($all_files as $f) {
            if ($f !== '.' && $f !== '..' && pathinfo($f, PATHINFO_EXTENSION) === 'pdf') {
                $name_no_ext = str_replace('_', ' ', strtolower(pathinfo($f, PATHINFO_FILENAME)));
                $first_word = explode(' ', trim($title_lower))[0];
                if (str_contains($title_lower, $name_no_ext) || str_contains($name_no_ext, $first_word)) {
                    $has_pdf = true;
                    $pdf_url = '../books/' . rawurlencode($f);
                    break;
                }
            }
        }
    }
}

// 4. AJAX Bookmark / Page Update Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_bookmark'])) {
    $new_page = max(1, (int)$_POST['page_num']);
    $update_stmt = $pdo->prepare("
        INSERT INTO reading_progress (user_id, book_id, current_page) 
        VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE current_page = ?
    ");
    $update_stmt->execute([$user_id, $book_id, $new_page, $new_page]);
    echo json_encode(['status' => 'success', 'page' => $new_page]);
    exit;
}

// 5. Fetch Saved Page Progress
$prog = $pdo->prepare("SELECT current_page FROM reading_progress WHERE user_id = ? AND book_id = ?");
$prog->execute([$user_id, $book_id]);
$current_page = (int)($prog->fetchColumn() ?: 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reading: <?= htmlspecialchars($book['title']) ?> - DigitalLibrary</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-full-page">

<!-- Reader Navigation Bar -->
<nav class="navbar navbar-expand-lg glass-nav sticky-top px-4 py-2">
    <div class="container-fluid">
        <div class="d-flex align-items-center gap-3">
            <span class="brand-text">⚡ Reader Mode</span>
            <span class="badge bg-primary bg-opacity-25 text-info border border-info border-opacity-25">
                <?= htmlspecialchars($book['genre_name'] ?? 'E-Book') ?>
            </span>
        </div>

        <div class="reader-toolbar my-1">
            <button class="reader-tool-btn px-3" onclick="togglePdfFullscreen()" title="Fullscreen">⛶ Fullscreen</button>
        </div>

        <div class="d-flex gap-2">
            <a href="ebook.php" class="btn btn-glass btn-sm">← Back to Library</a>
            <a href="dashboard.php" class="btn btn-glass btn-sm">Dashboard</a>
        </div>
    </div>
</nav>

<div class="container my-4">
    <div class="reader-container p-4" id="readingArea">
        
        <!-- Header Info -->
        <div class="reader-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h3 class="fw-bold text-white mb-1"><?= htmlspecialchars($book['title']) ?></h3>
                <small class="text-white-50">By <?= htmlspecialchars($book['author_name'] ?? 'Author') ?> • Authorized Digital Reader</small>
            </div>
            <div class="text-end">
                <span class="badge bg-secondary bg-opacity-50 text-warning px-3 py-2 rounded-pill fs-6" id="savedBadge">
                    Saved Bookmark: Page <span id="savedPageNum"><?= $current_page ?></span>
                </span>
            </div>
        </div>

        <!-- Main Reading Stage -->
        <?php if ($has_pdf): ?>
            <div class="rounded-3 overflow-hidden border border-secondary border-opacity-25 bg-dark" id="pdfWrapper" style="height: 78vh;">
                <iframe 
                    id="pdfIframe"
                    src="<?= $pdf_url ?>#page=<?= $current_page ?>&toolbar=1&navpanes=0" 
                    class="w-100 h-100 border-0 d-block" 
                    allow="fullscreen">
                </iframe>
            </div>
        <?php else: ?>
            <div class="reader-body p-4 rounded-3 border border-secondary border-opacity-25" id="readerText" style="background: rgba(255, 255, 255, 0.02);">
                <h4 class="text-white mb-3">Book Synopsis</h4>
                <p class="text-light">
                    <?= !empty($book['description']) ? nl2br(htmlspecialchars($book['description'])) : 'Welcome to your digital reading session.' ?>
                </p>
            </div>
        <?php endif; ?>

        <!-- Footer Page Controls -->
        <div class="pt-4 mt-4 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <button type="button" class="btn btn-glass btn-sm px-3" onclick="navigatePage(-1)">
                    ← Previous Page
                </button>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="text-white-50 small">Current Page:</span>
                <input type="number" id="manualPageInput" class="form-control form-control-sm text-center text-light bg-dark border-secondary" style="width: 75px;" value="<?= $current_page ?>" min="1" onchange="jumpToPage(this.value)">
                <button type="button" id="bookmarkBtn" class="btn btn-primary-glow btn-sm px-4" onclick="saveBookmarkAjax()">
                    🔖 Save Bookmark
                </button>
            </div>

            <div>
                <button type="button" class="btn btn-glass btn-sm px-3" onclick="navigatePage(1)">
                    Next Page →
                </button>
            </div>
        </div>

    </div>
</div>

<script>
const basePdfUrl = "<?= $pdf_url ?>";
let currentPage = <?= $current_page ?>;

function jumpToPage(pageNum) {
    pageNum = parseInt(pageNum);
    if (isNaN(pageNum) || pageNum < 1) pageNum = 1;
    currentPage = pageNum;
    document.getElementById('manualPageInput').value = currentPage;

    const iframe = document.getElementById('pdfIframe');
    if (iframe && basePdfUrl) {
        const cleanBase = basePdfUrl.split('#')[0].split('?')[0];
        iframe.src = cleanBase + "?p=" + currentPage + "&ts=" + Date.now() + "#page=" + currentPage + "&toolbar=1&navpanes=0";
    }
}

function navigatePage(delta) {
    jumpToPage(currentPage + delta);
}

function saveBookmarkAjax() {
    const inputVal = parseInt(document.getElementById('manualPageInput').value) || currentPage;
    currentPage = inputVal;

    const btn = document.getElementById('bookmarkBtn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerText = "Saving...";

    const formData = new FormData();
    formData.append('ajax_bookmark', '1');
    formData.append('page_num', currentPage);

    fetch('reader.php?book_id=<?= $book_id ?>', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = "✅ Saved!";
        document.getElementById('savedPageNum').innerText = currentPage;
        
        setTimeout(() => {
            btn.innerHTML = originalText;
        }, 1500);
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = originalText;
    });
}

function togglePdfFullscreen() {
    const frame = document.getElementById('pdfWrapper');
    if (frame) {
        if (!document.fullscreenElement) {
            frame.requestFullscreen?.() || frame.webkitRequestFullscreen?.();
        } else {
            document.exitFullscreen?.();
        }
    }
}
</script>
<?php include 'ai_floating_btn.php'; ?>
</body>
</html>