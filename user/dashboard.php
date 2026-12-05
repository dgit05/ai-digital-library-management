<?php
session_start();
require_once '../config/database.php';

// Login Check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Reader';

// 1. Total Purchased E-Books Count (Safe try-catch)
$purchased_count = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT book_id) FROM orders WHERE user_id = ? AND payment_status = 'completed'");
    $stmt->execute([$user_id]);
    $purchased_count = (int)$stmt->fetchColumn();
} catch (Exception $e) {}

// 2. Wishlist Count
$wishlist_count = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $wishlist_count = (int)$stmt->fetchColumn();
} catch (Exception $e) {}

// 3. Recent Books (Distinct/Grouped Query jate eki boi bar bar na ashe)
$recent_books = [];
try {
    $sql = "
        SELECT 
            b.id,
            b.title,
            b.price,
            a.name AS author_name,
            g.name AS genre_name,
            MAX(o.id) AS order_id,
            MAX(o.created_at) AS latest_order_time
        FROM orders o
        JOIN books b ON o.book_id = b.id
        LEFT JOIN authors a ON b.author_id = a.id
        LEFT JOIN genres g ON b.genre_id = g.id
        WHERE o.user_id = ? AND o.payment_status = 'completed'
        GROUP BY b.id, b.title, b.price, a.name, g.name
        ORDER BY latest_order_time DESC 
        LIMIT 4
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $recent_books = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard - DigitalLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-full-page">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg glass-nav sticky-top">
    <div class="container-fluid">
        
        <!-- Logo (Nil underline sara, exact glowing purple look) -->
        <a href="../index.php" style="text-decoration: none !important; display: inline-flex; align-items: center; gap: 10px;">
            <span style="color: #e9d5ff; font-size: 1.35rem; line-height: 1; filter: drop-shadow(0 0 8px rgba(192, 132, 252, 0.65));">⚡</span>
            <span style="font-size: 1.45rem; font-weight: 700; letter-spacing: -0.5px; background: linear-gradient(180deg, #ffffff 15%, #c084fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">DigitalLibrary</span>
        </a>

        <!-- Mobile Button -->
        <button class="navbar-toggler custom-nav-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navContent" aria-controls="navContent" aria-expanded="false" aria-label="Toggle navigation">
            <span style="font-size: 1.1rem; color: #fff;">☰</span>
        </button>

        <!-- Navbar Links -->
        <div class="collapse navbar-collapse justify-content-end" id="navContent">
            <ul class="navbar-nav align-items-lg-center gap-lg-2 mb-2 mb-lg-0">
                <li class="nav-item">
                    <a href="../index.php" class="nav-link-custom">Store</a>
                </li>
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link-custom active">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a href="ebook.php" class="nav-link-custom">My Library</a>
                </li>
                <li class="nav-item">
                    <a href="wishlist.php" class="nav-link-custom">Wishlist</a>
                </li>
                <li class="nav-item">
                    <a href="reports_issue.php" class="nav-link-custom">Support</a>
                </li>
                <li class="nav-item">
                    <a href="recommendations.php" class="nav-link-custom text-warning">✨ AI Picks</a>
                </li>
                <li class="nav-item ms-lg-2">
                    <a href="../logout.php" class="btn-logout-styled d-inline-block nav-logout-btn">Logout</a>
                </li>
            </ul>
        </div>

    </div>
</nav>

<div class="container my-4 px-3 px-md-4">
    
    <!-- Welcome Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="fw-bold text-white mb-1">
                Welcome, <?= htmlspecialchars($user_name) ?>! 👋
            </h2>
            <small class="text-white-50">Track your reading milestones, access shelf, and view recommendations</small>
        </div>
        <a href="../index.php#browse-books" class="btn btn-primary-glow btn-sm px-3 py-2 fw-semibold">
            + Browse More Books
        </a>
    </div>

    <!-- 3-Column Milestone Metric Cards -->
    <div class="row g-3 mb-4">
        
        <!-- Total E-Books -->
        <div class="col-12 col-md-4">
            <div class="library-card p-3 text-center h-100 d-flex flex-column justify-content-between">
                <div>
                    <small class="text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.5px;">My E-Books</small>
                    <div class="display-6 fw-bold text-white my-2"><?= $purchased_count ?></div>
                    <small class="text-white-50 d-block" style="font-size: 0.8rem;">Owned in digital library</small>
                </div>
                <div class="pt-3">
                    <a href="ebook.php" class="btn btn-glass btn-sm w-100 py-1" style="font-size: 0.82rem;">Open Library</a>
                </div>
            </div>
        </div>

        <!-- Wishlist -->
        <div class="col-12 col-md-4">
            <div class="library-card p-3 text-center h-100 d-flex flex-column justify-content-between">
                <div>
                    <small class="text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.5px;">Wishlist Saved</small>
                    <div class="display-6 fw-bold text-white my-2"><?= $wishlist_count ?></div>
                    <small class="text-white-50 d-block" style="font-size: 0.8rem;">Saved for future reading</small>
                </div>
                <div class="pt-3">
                    <a href="wishlist.php" class="btn btn-glass btn-sm w-100 py-1" style="font-size: 0.82rem;">View Wishlist</a>
                </div>
            </div>
        </div>

        <!-- Pages Progress -->
        <div class="col-12 col-md-4">
            <div class="library-card p-3 text-center h-100 d-flex flex-column justify-content-between">
                <div>
                    <small class="text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.5px;">Pages Progress</small>
                    <div class="display-6 fw-bold text-info my-2">0</div>
                    <small class="text-white-50 d-block" style="font-size: 0.8rem;">Total pages tracked</small>
                </div>
                <div class="pt-3">
                    <a href="recommendations.php" class="btn btn-primary-glow btn-sm w-100 py-1" style="font-size: 0.82rem;">Get AI Suggestions</a>
                </div>
            </div>
        </div>

    </div>

    <!-- Continue Reading Shelf -->
    <div class="library-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-2">
                <span style="font-size: 1.2rem;">📖</span>
                <h5 class="fw-bold text-white mb-0">Continue Reading</h5>
            </div>
            <a href="ebook.php" class="text-info text-decoration-none small fw-semibold">View All Books →</a>
        </div>

        <?php if (!empty($recent_books)): ?>
            <div class="row g-3">
                <?php foreach ($recent_books as $book): ?>
                    <div class="col-12 col-md-6">
                        <div class="p-3 rounded-3 border border-secondary border-opacity-25" style="background: rgba(255,255,255,0.02);">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="fw-bold text-white text-truncate mb-0" style="max-width: 70%;" title="<?= htmlspecialchars($book['title']) ?>">
                                    <?= htmlspecialchars($book['title']) ?>
                                </h6>
                                <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50" style="font-size: 0.65rem;">Active</span>
                            </div>
                            <small class="text-white-50 d-block mb-3">By <?= htmlspecialchars($book['author_name'] ?? 'Author') ?></small>
                            
                            <div class="d-flex gap-2">
                                <a href="reader.php?book_id=<?= $book['id'] ?>" class="btn btn-primary-glow btn-sm py-1 px-3" style="font-size: 0.82rem;">
                                    Continue Reading
                                </a>
                                <a href="invoice.php?order_id=<?= $book['order_id'] ?>&book_id=<?= $book['id'] ?>" target="_blank" class="btn btn-glass btn-sm py-1 px-3" style="font-size: 0.82rem;">
                                    Invoice
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <p class="text-white-50 mb-3 small">You don't have any active books in your shelf.</p>
                <a href="../index.php#browse-books" class="btn btn-primary-glow btn-sm px-4 py-2">Explore Store to Buy</a>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- AI Chatbot Floating Button -->
<a id="chatbot-btn" href="../chatbot_page.php" title="Ask AI Assistant">AI</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include 'ai_floating_btn.php'; ?>
</body>
<!-- Temporary Firework Celebration Effect (Auto-disables after Nov 12, 2026) -->
<script>
(function () {
    
    const expiryDate = new Date('2026-11-12T23:59:59');
    if (new Date() > expiryDate) return;

    const canvas = document.createElement('canvas');
    canvas.style.position = 'fixed';
    canvas.style.top = '0';
    canvas.style.left = '0';
    canvas.style.width = '100%';
    canvas.style.height = '100%';
    canvas.style.pointerEvents = 'none';
    canvas.style.zIndex = '9999';
    document.body.appendChild(canvas);

    const ctx = canvas.getContext('2d');
    let width = canvas.width = window.innerWidth;
    let height = canvas.height = window.innerHeight;

    window.addEventListener('resize', () => {
        width = canvas.width = window.innerWidth;
        height = canvas.height = window.innerHeight;
    });

    const colors = ['#a855f7', '#38bdf8', '#facc15', '#f472b6', '#34d399', '#fb7185'];
    let particles = [];
    let isRunning = true;

    function createFirework(x, y) {
        const count = 45;
        for (let i = 0; i < count; i++) {
            const angle = (Math.PI * 2 * i) / count;
            const speed = Math.random() * 5 + 2;
            particles.push({
                x: x,
                y: y,
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed,
                alpha: 1,
                decay: Math.random() * 0.015 + 0.012,
                color: colors[Math.floor(Math.random() * colors.length)],
                size: Math.random() * 2.5 + 1.5
            });
        }
    }

    function animate() {
        ctx.clearRect(0, 0, width, height);

        for (let i = particles.length - 1; i >= 0; i--) {
            const p = particles[i];
            p.x += p.vx;
            p.y += p.vy;
            p.vy += 0.06; // gravity
            p.alpha -= p.decay;

            if (p.alpha <= 0) {
                particles.splice(i, 1);
                continue;
            }

            ctx.globalAlpha = p.alpha;
            ctx.fillStyle = p.color;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.globalAlpha = 1;

        if (isRunning || particles.length > 0) {
            requestAnimationFrame(animate);
        } else {
            canvas.remove();
        }
    }

    
    const launchInterval = setInterval(() => {
        if (!isRunning) return;
        const rx = Math.random() * (width * 0.7) + width * 0.15;
        const ry = Math.random() * (height * 0.45) + height * 0.1;
        createFirework(rx, ry);
    }, 500);
    
    createFirework(width * 0.3, height * 0.3);
    createFirework(width * 0.7, height * 0.25);
    animate();


    setTimeout(() => {
        isRunning = false;
        clearInterval(launchInterval);
    }, 5000);
})();
</script>
</html>