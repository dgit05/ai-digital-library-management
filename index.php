<?php
session_start();
require_once 'database.php';

// Check search and filter
$search = trim($_GET['search'] ?? '');
$genre_filter = (int)($_GET['genre'] ?? 0);

// Fetch All Genres for Sub-nav
$genres_stmt = $pdo->query("SELECT * FROM genres ORDER BY name ASC");
$genres = $genres_stmt->fetchAll();

// Dynamic Query for Books
$query = "
    SELECT b.*, a.name AS author_name, g.name AS genre_name 
    FROM books b 
    LEFT JOIN authors a ON b.author_id = a.id 
    LEFT JOIN genres g ON b.genre_id = g.id 
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $query .= " AND (b.title LIKE ? OR a.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($genre_filter > 0) {
    $query .= " AND b.genre_id = ?";
    $params[] = $genre_filter;
}

$query .= " ORDER BY b.id DESC";
$books_stmt = $pdo->prepare($query);
$books_stmt->execute($params);
$books = $books_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Library - Read & Explore E-Books</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=110">
</head>
<body>

<!-- Top Header Navigation -->
<header class="bms-header sticky-top">
    <div class="container-fluid px-lg-5 py-3">
        <div class="row align-items-center g-3">
            
            <!-- Brand Logo -->
            <div class="col-6 col-md-3">
                <a class="brand-text text-decoration-none fs-4 fw-bold" href="index.php">
                    ⚡ DigitalLibrary
                </a>
            </div>

            <!-- Global Search Bar -->
            <div class="col-12 col-md-5 order-3 order-md-2">
                <form action="index.php" method="GET" class="d-flex">
                    <input type="text" name="search" class="bms-search-box" 
                           placeholder="Search for Books, Authors, Technology..." 
                           value="<?= htmlspecialchars($search) ?>">
                    <?php if($genre_filter > 0): ?>
                        <input type="hidden" name="genre" value="<?= $genre_filter ?>">
                    <?php endif; ?>
                </form>
            </div>

            <!-- Portal Switcher & User Auth -->
            <div class="col-6 col-md-4 order-2 order-md-3 text-end d-flex justify-content-end align-items-center gap-2">
                
                <!-- Portal Switcher Dropdown (Admin & Member Options) -->
                <div class="dropdown">
                    <button class="btn btn-glass portal-switch-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Switch Portal
                    </button>
                    <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow">
                        <li><h6 class="dropdown-header text-info">Select Panel</h6></li>
                        <li><a class="dropdown-item py-2" href="dashboard.php">👤 Member Portal</a></li>
                        <li><a class="dropdown-item py-2" href="admin_dashboard.php">⚙️ Admin Control Panel</a></li>
                    </ul>
                </div>

                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php" class="btn btn-primary-glow portal-switch-btn">My Space</a>
                    <a href="logout.php" class="btn btn-outline-danger btn-sm px-3">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary-glow portal-switch-btn">Sign In</a>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- Sub-Navbar (Categories & Quick Links) -->
    <div class="bms-subnav">
        <div class="container-fluid px-lg-5 d-flex justify-content-between align-items-center overflow-auto">
            <div class="d-flex gap-2">
                <a href="index.php" class="bms-subnav-link <?= empty($genre_filter) ? 'active' : '' ?>">All Books</a>
                <?php foreach($genres as $g): ?>
                    <a href="index.php?genre=<?= $g['id'] ?>" class="bms-subnav-link <?= $genre_filter == $g['id'] ? 'active' : '' ?>">
                        <?= htmlspecialchars($g['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="d-none d-md-flex gap-3">
                <a href="recommendations.php" class="bms-subnav-link text-warning">✨ AI Picks</a>
                <a href="dashboard.php" class="bms-subnav-link">Reading Shelf</a>
            </div>
        </div>
    </div>
</header>

<main class="container-fluid px-lg-5 my-4">

    <!-- Promotional Featured Carousel (BookMyShow Hero Banner) -->
    <div id="heroCarousel" class="carousel slide mb-5" data-bs-ride="carousel">
        <div class="carousel-inner rounded-4">
            
            <!-- Slide 1 -->
            <div class="carousel-item active">
                <div class="bms-banner p-4 p-md-5">
                    <div class="row align-items-center w-100 mx-0">
                        <div class="col-md-7 ps-md-4">
                            <span class="badge bg-warning text-dark fw-bold mb-2">⭐ EDITOR'S CHOICE</span>
                            <h2 class="display-6 fw-bold text-white mb-2">Master Modern Architecture & Cloud</h2>
                            <p class="text-white-50 lead fs-6 mb-4">
                                Level up your full-stack and cloud engineering skills with curated industry standard architectural handbooks.
                            </p>
                            <div class="d-flex gap-3">
                                <a href="index.php?genre=1" class="btn btn-primary-glow px-4 py-2">Explore Tech Shelf</a>
                                <a href="recommendations.php" class="btn btn-glass px-4 py-2">⚡ Ask Gemini AI</a>
                            </div>
                        </div>
                        <div class="col-md-5 text-center d-none d-md-block">
                            <span style="font-size: 6.5rem; filter: drop-shadow(0 20px 25px rgba(0,0,0,0.7));">📚</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 2 -->
            <div class="carousel-item">
                <div class="bms-banner p-4 p-md-5" style="background: linear-gradient(135deg, #09203f, #537895);">
                    <div class="row align-items-center w-100 mx-0">
                        <div class="col-md-7 ps-md-4">
                            <span class="badge bg-success fw-bold mb-2">⚡ NEW RELEASE</span>
                            <h2 class="display-6 fw-bold text-white mb-2">DevOps & Automated Deployment Pipelines</h2>
                            <p class="text-white-50 lead fs-6 mb-4">
                                Containerize systems with Docker, configure Nginx servers, and implement zero-downtime releases.
                            </p>
                            <a href="checkout.php?book_id=6" class="btn btn-primary-glow px-4 py-2">Instant Read Access</a>
                        </div>
                        <div class="col-md-5 text-center d-none d-md-block">
                            <span style="font-size: 6.5rem; filter: drop-shadow(0 20px 25px rgba(0,0,0,0.7));">🚀</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
    </div>

    <!-- Section Heading -->
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h3 class="fw-bold text-white mb-1">Recommended E-Books</h3>
            <p class="text-white-50 small mb-0">Trending titles across computer science, engineering and design</p>
        </div>
        <a href="recommendations.php" class="text-info text-decoration-none small fw-semibold">See All Suggestions →</a>
    </div>

    <!-- Book Grid (Rich Poster Layout) -->
    <div class="row g-4">
        <?php if (!empty($books)): ?>
            <?php 
                $cover_gradients = ['cover-grad-1', 'cover-grad-2', 'cover-grad-3', 'cover-grad-4', 'cover-grad-5', 'cover-grad-6'];
                $idx = 0;
                foreach ($books as $b): 
                    $grad = $cover_gradients[$idx % count($cover_gradients)];
                    $idx++;
            ?>
                <div class="col-6 col-md-4 col-lg-3 col-xl-2">
                    <div class="bms-card">
                        
                        <!-- Poster Box with Custom Cover Art -->
                        <div class="bms-poster-box">
                            <div class="book-cover-mock <?= $grad ?>">
                                <div class="cover-title-text"><?= htmlspecialchars(mb_strimwidth($b['title'], 0, 26, '..')) ?></div>
                                <div class="d-flex justify-content-between align-items-end">
                                    <span style="font-size: 1.1rem;">📖</span>
                                    <div class="cover-author-text text-end"><?= htmlspecialchars(mb_strimwidth($b['author_name'] ?? 'Author', 0, 12, '.')) ?></div>
                                </div>
                            </div>
                            <div class="bms-rating-pill">
                                ★ 4.8 <span class="text-white-50" style="font-size: 0.65rem;">(1.2k)</span>
                            </div>
                        </div>

                        <!-- Book Meta Info -->
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <span class="text-info small fw-bold mb-1 text-truncate"><?= htmlspecialchars($b['genre_name'] ?? 'General') ?></span>
                            <h6 class="fw-bold text-white mb-1 text-truncate" title="<?= htmlspecialchars($b['title']) ?>">
                                <?= htmlspecialchars($b['title']) ?>
                            </h6>
                            <small class="text-white-50 mb-3 text-truncate">By <?= htmlspecialchars($b['author_name'] ?? 'Author') ?></small>

                            <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top border-secondary border-opacity-25">
                                <span class="fw-bold text-warning fs-6">₹<?= number_format($b['price'], 0) ?></span>
                                <a href="checkout.php?book_id=<?= $b['id'] ?>" class="btn btn-primary-glow btn-sm py-1 px-3">
                                    Buy
                                </a>
                            </div>
                        </div>

                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <p class="text-white-50">No books found matching your query. <a href="index.php" class="text-info">Clear filters</a></p>
            </div>
        <?php endif; ?>
    </div>

</main>

<!-- AI Assistant Button -->
<a id="chatbot-btn" href="chatbot_page.php" title="Ask AI Assistant">AI</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>