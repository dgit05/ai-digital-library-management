<?php
session_start();
require_once 'config/database.php';

$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['role'] ?? 'member';

$search = trim($_GET['search'] ?? '');

// Dynamic Query for Books
$sql = "
    SELECT b.*, a.name AS author_name, g.name AS genre_name 
    FROM books b 
    LEFT JOIN authors a ON b.author_id = a.id 
    LEFT JOIN genres g ON b.genre_id = g.id 
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (b.title LIKE ? OR a.name LIKE ? OR g.name LIKE ?)";
    $term = "%$search%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

$sql .= " ORDER BY b.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$total_books = count($books);
$cover_gradients = ['cover-grad-1', 'cover-grad-2', 'cover-grad-3', 'cover-grad-4', 'cover-grad-5', 'cover-grad-6'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DigitalLibrary - Next-Gen E-Library</title>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="admin-full-page cyber-landing-wrapper">

<!-- Distinctive Top Navbar -->
<nav class="navbar navbar-expand-lg glass-nav sticky-top px-4 py-3">
    <div class="container-fluid d-flex align-items-center justify-content-between">
        
        <!-- Brand Signature (Exact Bolt + Gradient Text) -->
        <a class="brand-signature" href="index.php">
            <span class="brand-bolt">⚡</span>
            <span class="brand-text-gradient">DigitalLibrary</span>
        </a>

        <!-- Centered Navigation Hub -->
        <div class="d-none d-lg-flex align-items-center gap-2">
            <a href="index.php" class="nav-link-cyber-pill <?= empty($search) ? 'active' : '' ?>">Home</a>
            <a href="#browse-books" class="nav-link-cyber-pill <?= !empty($search) ? 'active' : '' ?>">Repository</a>
            <a href="#features" class="nav-link-cyber-pill">Architecture</a>
            <a href="#benefits" class="nav-link-cyber-pill">Security &amp; Specs</a>
            <a href="user/recommendations.php" class="nav-link-cyber-pill text-warning">✨ AI Engine</a>
        </div>

        <!-- Role-Based Gateway -->
        <div class="d-flex align-items-center gap-2">
            <?php if ($is_logged_in): ?>
                <?php if ($user_role === 'admin'): ?>
                    <a href="admin/admin_dashboard.php" class="btn btn-admin-purple btn-sm px-3 fw-semibold">⚙️ Admin Console</a>
                    <a href="user/dashboard.php" class="btn btn-glass btn-sm">Member View</a>
                <?php else: ?>
                    <a href="user/dashboard.php" class="btn btn-primary-glow btn-sm px-3 fw-semibold">👤 Member Workspace</a>
                    <a href="user/ebook.php" class="btn btn-glass btn-sm">My Shelf</a>
                <?php endif; ?>
                <a href="logout.php" class="btn-logout-styled ms-1">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-glass btn-sm px-3">Log In</a>
                <a href="register.php" class="btn btn-primary-glow btn-sm px-3">Get Started</a>
            <?php endif; ?>
        </div>

    </div>
</nav>

<!-- 1. Hero Section -->
<section class="py-5 position-relative">
    <div class="container py-lg-4">
        <div class="row align-items-center g-5">
            
            <!-- Left Narrative -->
            <div class="col-lg-6">
                <div class="archive-badge-cyber mb-3">
                    <span class="hero-pulse-dot"></span>
                    SYS_NODE // ACTIVE (v2.6.4)
                </div>

                <h1 class="hero-custom-header mb-3">
                    Intelligent Cloud <br>
                    <span class="accent-text">Knowledge Engine</span>
                </h1>

                <p class="hero-description mb-4">
                    Autonomous digital repository engineered with instant browser-native PDF streaming, AI reading diagnostics, and cryptographic invoice tracking.
                </p>

                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <a href="#browse-books" class="btn btn-primary-glow py-3 px-4 fw-bold">
                        ⚡ Explore Repository
                    </a>
                    <?php if (!$is_logged_in): ?>
                        <a href="register.php" class="btn btn-glass py-3 px-4 fw-semibold">
                            Create Account
                        </a>
                    <?php else: ?>
                        <a href="<?= ($user_role === 'admin') ? 'admin/admin_dashboard.php' : 'user/dashboard.php' ?>" class="btn btn-glass py-3 px-4 fw-semibold">
                            Enter Console
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Telemetry Panel -->
            <div class="col-lg-6">
                <div class="cyber-terminal-window">
                    
                    <div class="terminal-header-strip">
                        <div class="terminal-dots">
                            <span class="terminal-dot dot-red"></span>
                            <span class="terminal-dot dot-yellow"></span>
                            <span class="terminal-dot dot-green"></span>
                        </div>
                        <span class="text-white-50" style="font-family: monospace; font-size: 0.72rem;">cloud_archive_status.sys</span>
                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50" style="font-size: 0.65rem;">ONLINE</span>
                    </div>

                    <div class="p-4">
                        <div class="row g-3 mb-4">
                            <div class="col-6">
                                <div class="terminal-metric-cell">
                                    <div class="telemetry-tag">Indexed Volumes</div>
                                    <div class="telemetry-val"><?= $total_books ?> Books</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="terminal-metric-cell">
                                    <div class="telemetry-tag">DRM Latency</div>
                                    <div class="telemetry-val" style="color: #4ade80;">&lt; 14ms</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="terminal-metric-cell">
                                    <div class="telemetry-tag">AI Query Engine</div>
                                    <div class="telemetry-val" style="color: #c084fc;">Gemini Pro</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="terminal-metric-cell">
                                    <div class="telemetry-tag">Session State</div>
                                    <div class="telemetry-val" style="color: #facc15;">Cloud-Synced</div>
                                </div>
                            </div>
                        </div>

                        <a href="chatbot_page.php" class="ai-assistant-terminal text-decoration-none">
                            <div class="d-flex align-items-center gap-3">
                                <div class="ai-bot-avatar">⚡</div>
                                <div>
                                    <div class="fw-bold text-white small font-monospace">&gt; run interactive_assistant.sh</div>
                                    <small class="text-white-50" style="font-size: 0.75rem;">Query technical documentation &amp; get recommendations</small>
                                </div>
                            </div>
                            <span class="text-info fw-bold small">Launch →</span>
                        </a>
                    </div>

                </div>
            </div>

        </div>
    </div>
</section>

<!-- 2. Catalog Repository -->
<section id="browse-books" class="container-fluid px-4 py-5 border-top border-secondary border-opacity-10">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-white mb-1">Archived Volumes 📚</h3>
            <small class="text-white-50">Peer-reviewed titles available for instant online reading</small>
        </div>

        <form class="d-flex" method="GET" action="index.php#browse-books" style="min-width: 280px;">
            <input type="text" name="search" class="bms-search-box w-100" placeholder="Filter title or author..." value="<?= htmlspecialchars($search) ?>">
        </form>
    </div>

    <!-- Books Grid -->
    <?php if (!empty($books)): ?>
        <div class="row g-3">
            <?php 
                $idx = 0;
                foreach ($books as $book): 
                    $grad = $cover_gradients[$idx % count($cover_gradients)];
                    $idx++;
            ?>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="bms-card h-100 d-flex flex-column">
                        <a href="user/book_details.php?id=<?= $book['id'] ?>" class="text-decoration-none">
                            <div class="bms-poster-box" style="height: 190px;">
                                <div class="book-cover-mock <?= $grad ?>" style="height: 100%; border-radius: 12px; padding: 10px; display: flex; flex-direction: column; justify-content: space-between; overflow: hidden;">
                                    <div class="cover-title-text" style="font-size: 0.68rem; font-weight: 700; color: #fff; word-break: break-word;">
                                        <?= htmlspecialchars(mb_strimwidth($book['title'], 0, 18, '..')) ?>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-end">
                                        <span style="font-size: 0.85rem;">📖</span>
                                        <div class="cover-author-text text-end" style="font-size: 0.55rem; color: rgba(255,255,255,0.7); max-width: 50px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <?= htmlspecialchars($book['author_name'] ?? 'Author') ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                        
                        <div class="p-2 d-flex flex-column flex-grow-1 justify-content-between">
                            <div class="d-flex justify-content-between align-items-center mb-2" style="font-size: 0.75rem; color: rgba(255,255,255,0.6);">
                                <span>★ 4.9</span>
                                <span class="text-warning fw-bold">₹<?= number_format($book['price'], 0) ?></span>
                            </div>
                            <a href="user/checkout.php?book_id=<?= $book['id'] ?>" class="btn btn-primary-glow btn-sm w-100 py-1" style="font-size: 0.78rem;">
                                Instant Access
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5 library-card">
            <h5 class="text-white mb-2">No volumes found</h5>
            <p class="text-white-50 mb-3 small">No matching record in current repository index.</p>
            <a href="index.php#browse-books" class="btn btn-primary-glow btn-sm px-4 py-2">Reset Repository</a>
        </div>
    <?php endif; ?>
</section>

<!-- 3. Architecture Features -->
<section id="features" class="py-5 border-top border-secondary border-opacity-10" style="background: rgba(255, 255, 255, 0.015);">
    <div class="container py-4">
        <div class="text-center mb-5">
            <small class="text-info fw-bold text-uppercase tracking-wider">CORE SYSTEM ARCHITECTURE</small>
            <h2 class="fw-bold text-white mt-1 mb-2">Engineered for Academic Research</h2>
            <p class="text-white-50 mb-0 small" style="max-width: 600px; margin: 0 auto;">Full-stack cloud platform built with server-side authentication, real-time PDF decoding, and automated ledger billing.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="feature-box-cyber">
                    <div class="feature-icon-badge">🧠</div>
                    <h5>Vector AI Engine</h5>
                    <p>Context-aware recommendations trained on user reading timelines and topic clustering.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-box-cyber">
                    <div class="feature-icon-badge">🛡️</div>
                    <h5>Authenticated DRM</h5>
                    <p>Server-side session streaming preventing raw asset leakage while maintaining zero-lag reader views.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-box-cyber">
                    <div class="feature-icon-badge">🧾</div>
                    <h5>Tax Ledger Billing</h5>
                    <p>Instant PDF invoice engine with automated GST/IGST calculations and permanent order logs.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-box-cyber">
                    <div class="feature-icon-badge">⚡</div>
                    <h5>Cloud Progress Sync</h5>
                    <p>Live bookmark retention updating page index asynchronously during active reading sessions.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4. Security & Specs -->
<section id="benefits" class="py-5 border-top border-secondary border-opacity-10">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="benefit-bullet-item">
                    <div class="benefit-check-icon">✓</div>
                    <div class="benefit-content">
                        <h5>Zero-Dependency Web Reader</h5>
                        <p>Optimized canvas-rendered PDF viewer compatible across desktop workstations and mobile browsers.</p>
                    </div>
                </div>

                <div class="benefit-bullet-item">
                    <div class="benefit-check-icon">✓</div>
                    <div class="benefit-content">
                        <h5>Cryptographic Order Hashes</h5>
                        <p>Every license transaction produces an immutable reference token logged to the database ledger.</p>
                    </div>
                </div>

                <div class="benefit-bullet-item">
                    <div class="benefit-check-icon">✓</div>
                    <div class="benefit-content">
                        <h5>AI Chatbot Copilot</h5>
                        <p>Natural query parsing resolving complex library search queries in sub-second turnaround.</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="benefit-cta-card">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span style="font-size: 1.5rem;">🔒</span>
                        <h5 class="fw-bold text-white mb-0">Academic License Gateway</h5>
                    </div>
                    <p class="mb-4">
                        Secure role-partitioned environment verifying student credentials and administrative authorization with token-based sessions.
                    </p>
                    <?php if (!$is_logged_in): ?>
                        <a href="register.php" class="btn btn-primary-glow w-100 py-3 fw-bold fs-6">
                            Register Academic License
                        </a>
                    <?php else: ?>
                        <a href="user/dashboard.php" class="btn btn-primary-glow w-100 py-3 fw-bold fs-6">
                            Access Member Workspace
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 5. Footer -->
<footer class="cyber-project-footer">
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-lg-4 col-md-6">
                <a class="brand-signature mb-3 d-inline-flex" href="index.php">
                    <span class="brand-bolt">⚡</span>
                    <span class="brand-text-gradient">DigitalLibrary</span>
                </a>
                <p class="text-white-50 small mb-0" style="line-height: 1.65; max-width: 330px;">
                    Enterprise-grade digital knowledge archive combining AI recommendation pipelines, secure e-reader streaming, and transactional billing.
                </p>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <div class="footer-column-heading">Navigation</div>
                <a href="index.php" class="footer-link-item">Archive Root</a>
                <a href="#browse-books" class="footer-link-item">Repository</a>
                <a href="#features" class="footer-link-item">Architecture</a>
                <a href="#benefits" class="footer-link-item">Security Specs</a>
            </div>

            <div class="col-lg-3 col-md-6 col-6">
                <div class="footer-column-heading">Access Portals</div>
                <a href="login.php" class="footer-link-item">Member Portal</a>
                <a href="register.php" class="footer-link-item">License Registration</a>
                <a href="admin/admin_dashboard.php" class="footer-link-item">Admin Control Unit</a>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="footer-column-heading">Technical Specs</div>
                <p class="text-white-50 small mb-2" style="line-height: 1.6;">
                    BCA Capstone Project Implementation. Autonomous cloud system running on:
                </p>
                <div class="project-tech-pill">
                    PHP 8.x • MariaDB • Vanilla CSS3 • Bootstrap 5
                </div>
            </div>
        </div>

        <div class="border-top border-secondary border-opacity-10 pt-4 text-center">
            <small class="text-white-50">
                © 2026 AI Digital Library System. Engineered by Diva Sinha and Debosmita Chowdhury.
            </small>
        </div>
    </div>
</footer>

<!-- Floating AI Chatbot Button -->
<a id="chatbot-btn" href="chatbot_page.php" title="Ask AI Assistant">AI</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>