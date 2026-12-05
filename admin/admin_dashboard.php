<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php?error=unauthorized");
    exit;
}

// Security Check: Verify Admin or Super Admin Role
$auth_stmt = $pdo->prepare("SELECT role, name, email FROM users WHERE id = ?");
$auth_stmt->execute([$_SESSION['user_id']]);
$current_admin = $auth_stmt->fetch();

$user_role = $current_admin['role'] ?? '';
$is_super_admin = ($user_role === 'super_admin');

if ($user_role !== 'admin' && !$is_super_admin) {
    $_SESSION['error_flash'] = "Access Denied: Administrator privileges required.";
    header("Location: ../user/dashboard.php");
    exit;
}

$message = '';
$msg_type = 'info';

// 1. Super Admin: Change User Privilege / Role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    if (!$is_super_admin) {
        $message = "Unauthorized: Only Super Administrator can modify privileges.";
        $msg_type = "danger";
    } else {
        $target_uid = (int)$_POST['target_user_id'];
        $new_role = $_POST['new_role'] ?? 'user';

        if ($target_uid === (int)$_SESSION['user_id']) {
            $message = "Safety Trigger: You cannot modify your own privilege rank.";
            $msg_type = "danger";
        } elseif (in_array($new_role, ['user', 'admin', 'super_admin'])) {
            $upd = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $upd->execute([$new_role, $target_uid]);
            $message = "User privilege rank updated successfully!";
            $msg_type = "success";
        }
    }
}

// 2. Add New Book with Direct PDF Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $title = trim($_POST['title']);
    $price = (float)$_POST['price'];
    $author_id = $_POST['author_id'] ?? '';
    $custom_author = trim($_POST['custom_author'] ?? '');
    $genre_id = $_POST['genre_id'] ?? '';
    $custom_genre = trim($_POST['custom_genre'] ?? '');
    $description = trim($_POST['description']);
    
    $file_path = 'books/sample.pdf'; // Fallback default

    // Automatic PDF Upload Logic
    if (isset($_FILES['book_pdf']) && $_FILES['book_pdf']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['book_pdf']['tmp_name'];
        $file_name = $_FILES['book_pdf']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($file_ext === 'pdf') {
            $target_dir = '../books/';
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            // Generate clean safe filename
            $safe_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file_name, PATHINFO_FILENAME));
            $new_file_name = 'book_' . time() . '_' . $safe_name . '.pdf';
            $destination = $target_dir . $new_file_name;

            if (move_uploaded_file($file_tmp, $destination)) {
                $file_path = 'books/' . $new_file_name;
            } else {
                $message = "Failed to upload PDF file to server storage.";
                $msg_type = "danger";
            }
        } else {
            $message = "Invalid format: Only official PDF documents are accepted.";
            $msg_type = "danger";
        }
    } else {
        $message = "Please select a valid PDF file to upload.";
        $msg_type = "danger";
    }

    if (empty($message)) {
        if ($author_id === 'new' && !empty($custom_author)) {
            $chk_a = $pdo->prepare("SELECT id FROM authors WHERE LOWER(name) = LOWER(?)");
            $chk_a->execute([$custom_author]);
            $existing_a = $chk_a->fetchColumn();
            if ($existing_a) {
                $author_id = (int)$existing_a;
            } else {
                $ins_a = $pdo->prepare("INSERT INTO authors (name) VALUES (?)");
                $ins_a->execute([$custom_author]);
                $author_id = (int)$pdo->lastInsertId();
            }
        } else {
            $author_id = (int)$author_id;
        }

        if ($genre_id === 'new' && !empty($custom_genre)) {
            $chk_g = $pdo->prepare("SELECT id FROM genres WHERE LOWER(name) = LOWER(?)");
            $chk_g->execute([$custom_genre]);
            $existing_g = $chk_g->fetchColumn();
            if ($existing_g) {
                $genre_id = (int)$existing_g;
            } else {
                $ins_g = $pdo->prepare("INSERT INTO genres (name) VALUES (?)");
                $ins_g->execute([$custom_genre]);
                $genre_id = (int)$pdo->lastInsertId();
            }
        } else {
            $genre_id = (int)$genre_id;
        }

        if (!empty($title) && $price >= 0 && $author_id > 0 && $genre_id > 0) {
            $ins = $pdo->prepare("INSERT INTO books (title, price, author_id, genre_id, description, file_path) VALUES (?, ?, ?, ?, ?, ?)");
            $ins->execute([$title, $price, $author_id, $genre_id, $description, $file_path]);
            $message = "New book published to catalog and PDF archived successfully!";
            $msg_type = "success";
        } else {
            $message = "Please provide all valid book, author, and genre details.";
            $msg_type = "danger";
        }
    }
}

// 3. Add Genre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_genre'])) {
    $genre_name = trim($_POST['genre_name']);
    if (!empty($genre_name)) {
        $ins = $pdo->prepare("INSERT INTO genres (name) VALUES (?)");
        $ins->execute([$genre_name]);
        $message = "Genre category created!";
        $msg_type = "success";
    }
}

// 4. Add Author
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_author'])) {
    $author_name = trim($_POST['author_name']);
    if (!empty($author_name)) {
        $ins = $pdo->prepare("INSERT INTO authors (name) VALUES (?)");
        $ins->execute([$author_name]);
        $message = "Author profile added!";
        $msg_type = "success";
    }
}

// 5. Deletions with Hierarchy Guardrails
if (isset($_GET['delete_book'])) {
    $del = $pdo->prepare("DELETE FROM books WHERE id = ?");
    $del->execute([(int)$_GET['delete_book']]);
    $message = "Book removed from catalog.";
    $msg_type = "warning";
}

if (isset($_GET['delete_genre'])) {
    $del = $pdo->prepare("DELETE FROM genres WHERE id = ?");
    $del->execute([(int)$_GET['delete_genre']]);
    $message = "Genre deleted.";
    $msg_type = "warning";
}

if (isset($_GET['delete_author'])) {
    $del = $pdo->prepare("DELETE FROM authors WHERE id = ?");
    $del->execute([(int)$_GET['delete_author']]);
    $message = "Author profile removed.";
    $msg_type = "warning";
}

// User Revocation Logic
if (isset($_GET['delete_user'])) {
    $uid = (int)$_GET['delete_user'];
    $current_id = (int)$_SESSION['user_id'];

    if ($uid === $current_id) {
        $message = "Self-deletion is prohibited for safety reasons.";
        $msg_type = "danger";
    } else {
        $target_stmt = $pdo->prepare("SELECT role, name FROM users WHERE id = ?");
        $target_stmt->execute([$uid]);
        $target_user = $target_stmt->fetch();

        if (!$target_user) {
            $message = "Target user account not found.";
            $msg_type = "danger";
        } elseif ($target_user['role'] === 'super_admin') {
            $message = "Super Administrator accounts cannot be revoked.";
            $msg_type = "danger";
        } elseif ($target_user['role'] === 'admin' && !$is_super_admin) {
            $message = "Conflict prevention: Only Super Admin can revoke an Administrator account.";
            $msg_type = "danger";
        } else {
            $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $del->execute([$uid]);
            $message = "Account '{$target_user['name']}' has been revoked.";
            $msg_type = "warning";
        }
    }
}

if (isset($_GET['delete_review'])) {
    $del = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
    $del->execute([(int)$_GET['delete_review']]);
    $message = "Review removed by moderator.";
    $msg_type = "warning";
}

// Analytics Metrics
$total_revenue = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM orders WHERE payment_status = 'completed'")->fetchColumn();
$total_sales_count = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'completed'")->fetchColumn();
$total_books_count = (int)$pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$total_registered_users = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$pending_tickets = (int)$pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status = 'pending'")->fetchColumn();

// Fetch Data Lists
$genres = $pdo->query("SELECT DISTINCT id, name FROM genres ORDER BY name ASC")->fetchAll();
$authors = $pdo->query("SELECT DISTINCT id, name FROM authors ORDER BY name ASC")->fetchAll();
$all_books = $pdo->query("
    SELECT b.*, a.name AS author_name, g.name AS genre_name 
    FROM books b 
    LEFT JOIN authors a ON b.author_id = a.id 
    LEFT JOIN genres g ON b.genre_id = g.id 
    ORDER BY b.id DESC
")->fetchAll();
$all_users = $pdo->query("SELECT id, name, email, role, created_at FROM users ORDER BY id DESC")->fetchAll();
$all_reviews = $pdo->query("
    SELECT r.*, u.name AS user_name, b.title AS book_title 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    JOIN books b ON r.book_id = b.id 
    ORDER BY r.id DESC LIMIT 8
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration Console - DigitalLibrary</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-body-layout">

<!-- Fixed Cyber-Purple Sidebar Navigation -->
<aside class="admin-sidebar">
    <div>
        <a href="admin_dashboard.php" class="admin-sidebar-brand">
            <div class="brand-icon-box">⚡</div>
            <div class="d-flex flex-column">
                <span class="brand-text-title">DigitalAdmin</span>
                <span class="brand-badge mt-1"><?= $is_super_admin ? 'SUPER ADMIN' : 'STAFF ADMIN' ?></span>
            </div>
        </a>

        <ul class="admin-nav-list">
            <li class="admin-nav-heading">Main Overview</li>
            <li class="admin-nav-item active">
                <a href="admin_dashboard.php">
                    <span class="nav-icon">📊</span>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="admin-nav-heading">Catalog & Taxonomy</li>
            <li class="admin-nav-item">
                <a href="#inventorySection">
                    <span class="nav-icon">📚</span>
                    <span>Book Inventory</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="#taxonomySection">
                    <span class="nav-icon">🏷</span>
                    <span>Genres & Authors</span>
                </a>
            </li>

            <li class="admin-nav-heading">Users & Governance</li>
            <li class="admin-nav-item">
                <a href="#usersSection">
                    <span class="nav-icon">👥</span>
                    <span>User Accounts</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="admin_tickets.php" class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <span class="nav-icon">🎫</span>
                        <span>Support Tickets</span>
                    </div>
                    <?php if ($pending_tickets > 0): ?>
                        <span class="badge bg-danger rounded-pill"><?= $pending_tickets ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="#moderationSection">
                    <span class="nav-icon">⭐</span>
                    <span>Review Moderation</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- User Profile Footer -->
    <div class="admin-user-footer">
        <div class="admin-user-card">
            <div class="d-flex align-items-center gap-2">
                <div class="admin-avatar">
                    <?= strtoupper(substr($current_admin['name'] ?? 'A', 0, 1)) ?>
                </div>
                <div class="d-flex flex-column">
                    <span class="text-white small fw-bold text-truncate">
                        <?= htmlspecialchars($current_admin['name'] ?? 'Administrator') ?>
                    </span>
                    <small class="text-success">● Online</small>
                </div>
            </div>
            <span class="badge <?= $is_super_admin ? 'bg-warning text-dark' : 'bg-secondary' ?>">
                <?= $is_super_admin ? 'Super Admin' : 'Admin' ?>
            </span>
        </div>
        <a href="../logout.php" class="admin-logout-btn">
            <span>⏻</span> Sign Out
        </a>
    </div>
</aside>

<!-- Main Stage -->
<main class="admin-main-stage">
    
    <div class="admin-topbar">
        <div>
            <h4 class="fw-bold mb-1 text-white">System Operations & Inventory</h4>
            <small class="text-white-50">Governance portal • <?= $is_super_admin ? '<span class="text-warning fw-bold">Full Super Access</span>' : 'Standard Admin Access' ?></small>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-admin-purple btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addBookModal">+ Add Title</button>
            <a href="admin_tickets.php" class="btn btn-glass btn-sm px-3">Review Tickets (<?= $pending_tickets ?>)</a>
        </div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show mb-4">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Stat Widgets -->
    <div class="row g-3 mb-5">
        <div class="col-sm-6 col-lg-3">
            <div class="admin-stat-widget">
                <div class="text-white-50 small fw-semibold text-uppercase">Gross Revenue</div>
                <h3 class="fw-bold my-2 text-warning">₹<?= number_format($total_revenue, 2) ?></h3>
                <small class="text-success">✔ Verified Merchant Income</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="admin-stat-widget">
                <div class="text-white-50 small fw-semibold text-uppercase">Paid Licenses</div>
                <h3 class="fw-bold my-2 text-white"><?= $total_sales_count ?></h3>
                <small class="text-info">Completed Book Deliveries</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="admin-stat-widget">
                <div class="text-white-50 small fw-semibold text-uppercase">Digital Catalog</div>
                <h3 class="fw-bold my-2 text-white"><?= $total_books_count ?></h3>
                <small class="text-white-50">Active Titles on Server</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="admin-stat-widget">
                <div class="text-white-50 small fw-semibold text-uppercase">Platform Accounts</div>
                <h3 class="fw-bold my-2 text-white"><?= $total_registered_users ?></h3>
                <small class="text-white-50">Registered Readers & Staff</small>
            </div>
        </div>
    </div>

    <!-- Section 1: Book Inventory Table -->
    <div class="admin-table-container mb-5" id="inventorySection">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-white mb-0">📚 Catalog Master Records</h5>
            <button class="btn btn-admin-purple btn-sm" data-bs-toggle="modal" data-bs-target="#addBookModal">+ Add Title</button>
        </div>
        <div class="table-responsive">
            <table class="pro-dark-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Genre</th>
                        <th>Price</th>
                        <th class="text-end">Controls</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($all_books)): ?>
                        <?php foreach ($all_books as $b): ?>
                            <tr>
                                <td class="text-white-50">#<?= $b['id'] ?></td>
                                <td class="text-white fw-semibold"><?= htmlspecialchars($b['title']) ?></td>
                                <td class="text-white-50"><?= htmlspecialchars($b['author_name'] ?? 'Not Specified') ?></td>
                                <td>
                                    <span class="genre-pill-badge"><?= htmlspecialchars($b['genre_name'] ?? 'General') ?></span>
                                </td>
                                <td class="text-warning fw-semibold">₹<?= number_format($b['price'], 2) ?></td>
                                <td class="text-end">
                                    <a href="admin_dashboard.php?delete_book=<?= $b['id'] ?>" class="btn-cyber-remove" onclick="return confirm('Permanently remove this book from catalog?');">Remove</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-white-50 py-4">No books registered in the system.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 2: Manage Genres & Authors -->
    <div class="row g-4 mb-5" id="taxonomySection">
        <div class="col-md-6">
            <div class="admin-table-container h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-white mb-0">🏷️ Genres</h5>
                    <form method="POST" class="d-flex gap-2">
                        <input type="text" name="genre_name" class="bms-search-box py-1" placeholder="Genre Title" required>
                        <button type="submit" name="add_genre" class="btn btn-admin-purple btn-sm">Add</button>
                    </form>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($genres as $g): ?>
                        <span class="badge bg-dark border border-secondary border-opacity-50 d-flex align-items-center gap-2 py-2 px-3 text-light">
                            <?= htmlspecialchars($g['name']) ?>
                            <a href="admin_dashboard.php?delete_genre=<?= $g['id'] ?>" onclick="return confirm('Delete this genre?')" class="text-danger text-decoration-none fw-bold">×</a>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="admin-table-container h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-white mb-0">✍️ Authors</h5>
                    <form method="POST" class="d-flex gap-2">
                        <input type="text" name="author_name" class="bms-search-box py-1" placeholder="Author Name" required>
                        <button type="submit" name="add_author" class="btn btn-admin-purple btn-sm">Add</button>
                    </form>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($authors as $a): ?>
                        <span class="badge bg-dark border border-secondary border-opacity-50 d-flex align-items-center gap-2 py-2 px-3 text-light">
                            <?= htmlspecialchars($a['name']) ?>
                            <a href="admin_dashboard.php?delete_author=<?= $a['id'] ?>" onclick="return confirm('Delete this author profile?')" class="text-danger text-decoration-none fw-bold">×</a>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 3: User Accounts & Privilege Governance -->
    <div class="admin-table-container mb-5" id="usersSection">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-white mb-0">👥 System User Directory & Governance</h5>
            <?php if ($is_super_admin): ?>
                <span class="badge bg-warning text-dark px-3 py-2 fw-bold">⭐ Super Admin Access Granted</span>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="pro-dark-table align-middle">
                <thead>
                    <tr>
                        <th>UID</th>
                        <th>User Name</th>
                        <th>Email Contact</th>
                        <th>Privilege Rank</th>
                        <th>Account Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_users as $u): ?>
                        <tr>
                            <td class="text-white-50">#<?= $u['id'] ?></td>
                            <td class="text-white fw-semibold"><?= htmlspecialchars($u['name']) ?></td>
                            <td class="text-white-50"><?= htmlspecialchars($u['email']) ?></td>
                            <td>
                                <?php if ($is_super_admin && $u['id'] !== (int)$_SESSION['user_id']): ?>
                                    <form method="POST" class="d-flex align-items-center gap-2">
                                        <input type="hidden" name="target_user_id" value="<?= $u['id'] ?>">
                                        <select name="new_role" class="form-select form-select-sm" style="width: 130px;">
                                            <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>Member</option>
                                            <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                            <option value="super_admin" <?= $u['role'] === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                        </select>
                                        <button type="submit" name="update_role" class="btn btn-admin-purple btn-sm py-1 px-2">Save</button>
                                    </form>
                                <?php else: ?>
                                    <?php if ($u['role'] === 'super_admin'): ?>
                                        <span class="badge bg-warning text-dark fw-bold">⭐ Super Admin</span>
                                    <?php elseif ($u['role'] === 'admin'): ?>
                                        <span class="badge bg-primary bg-opacity-25 text-info border border-info border-opacity-25">Administrator</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Member</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-white-50 small"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                            <td class="text-end">
                                <?php if ($u['id'] === (int)$_SESSION['user_id']): ?>
                                    <span class="text-success small fw-semibold">You (Active)</span>
                                <?php elseif ($u['role'] === 'super_admin'): ?>
                                    <span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50">Master Admin</span>
                                <?php elseif ($u['role'] === 'admin' && !$is_super_admin): ?>
                                    <span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-50">Protected Admin</span>
                                <?php else: ?>
                                    <a href="admin_dashboard.php?delete_user=<?= $u['id'] ?>" class="btn-cyber-remove" onclick="return confirm('Revoke this account completely?');">Revoke</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 4: Reviews -->
    <div class="admin-table-container mb-4" id="moderationSection">
        <h5 class="fw-bold text-white mb-3">⭐ Reader Feedback Moderation</h5>
        <div class="table-responsive">
            <table class="pro-dark-table">
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Reader</th>
                        <th>Rating</th>
                        <th>Comment Review</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($all_reviews)): ?>
                        <?php foreach ($all_reviews as $r): ?>
                            <tr>
                                <td class="text-white fw-semibold"><?= htmlspecialchars($r['book_title']) ?></td>
                                <td class="text-white-50"><?= htmlspecialchars($r['user_name']) ?></td>
                                <td class="text-warning"><?= str_repeat('★', $r['rating']) ?></td>
                                <td class="text-light small"><?= htmlspecialchars($r['comment']) ?></td>
                                <td class="text-end">
                                    <a href="admin_dashboard.php?delete_review=<?= $r['id'] ?>" onclick="return confirm('Purge this review?')" class="btn-cyber-remove">Purge</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-white-50 py-3">No feedback reviews recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<!-- Modal: Publish New Title with Direct PDF File Upload -->
<div class="modal fade" id="addBookModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content cyber-modal-card">
            <form method="POST" action="admin_dashboard.php" enctype="multipart/form-data">
                <div class="modal-header cyber-modal-header">
                    <h6 class="modal-title">✨ Publish Title to Digital Catalog</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body cyber-modal-body">
                    <div class="mb-3">
                        <label class="cyber-field-label">Book Title</label>
                        <input type="text" name="title" class="form-control cyber-input" required placeholder="e.g. Can We Be Strangers Again?">
                    </div>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="cyber-field-label">Author</label>
                            <select name="author_id" id="authorSelect" class="form-select cyber-input" required onchange="toggleCustomAuthor(this.value)">
                                <option value="">Select Author</option>
                                <option value="new" class="fw-bold">➕ Add New Author</option>
                                <?php foreach ($authors as $a): ?>
                                    <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="custom_author" id="customAuthorInput" class="form-control cyber-input mt-2 d-none" placeholder="Type Author Name...">
                        </div>

                        <div class="col-6">
                            <label class="cyber-field-label">Genre</label>
                            <select name="genre_id" id="genreSelect" class="form-select cyber-input" required onchange="toggleCustomGenre(this.value)">
                                <option value="">Select Genre</option>
                                <option value="new" class="fw-bold">➕ Add New Genre</option>
                                <?php foreach ($genres as $g): ?>
                                    <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="custom_genre" id="customGenreInput" class="form-control cyber-input mt-2 d-none" placeholder="Type Genre Name (e.g. Romance)...">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="cyber-field-label">Selling Price (INR)</label>
                            <input type="number" step="0.01" name="price" class="form-control cyber-input" required placeholder="155">
                        </div>
                        <div class="col-6">
                            <label class="cyber-field-label">Book PDF Asset (.pdf)</label>
                            <div class="cyber-file-dropzone" id="pdfDropzone">
                                <input type="file" name="book_pdf" id="bookPdfInput" accept=".pdf" required onchange="handleFileSelect(this)">
                                <div class="file-upload-icon">📄</div>
                                <div class="file-upload-text" id="uploadPromptText">Choose or Drop PDF</div>
                                <small class="file-upload-subtext" id="uploadSubtext">Max 50MB (.pdf)</small>
                                <div class="file-name-display d-none" id="selectedFileName"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-2">
                        <label class="cyber-field-label">Brief Description</label>
                        <textarea name="description" rows="3" class="form-control cyber-input" placeholder="Overview, synopsis, or details..."></textarea>
                    </div>
                </div>
                <div class="modal-footer cyber-modal-footer">
                    <button type="button" class="btn btn-cancel-glass" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_book" class="btn btn-publish-glow">🚀 Publish Title</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleCustomAuthor(val) {
    const input = document.getElementById('customAuthorInput');
    if (val === 'new') {
        input.classList.remove('d-none');
        input.required = true;
        input.focus();
    } else {
        input.classList.add('d-none');
        input.required = false;
        input.value = '';
    }
}

function toggleCustomGenre(val) {
    const input = document.getElementById('customGenreInput');
    if (val === 'new') {
        input.classList.remove('d-none');
        input.required = true;
        input.focus();
    } else {
        input.classList.add('d-none');
        input.required = false;
        input.value = '';
    }
}

function handleFileSelect(input) {
    const promptText = document.getElementById('uploadPromptText');
    const subtext = document.getElementById('uploadSubtext');
    const nameDisplay = document.getElementById('selectedFileName');
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        promptText.innerText = 'PDF Attached ✔';
        promptText.style.color = '#4ade80';
        subtext.classList.add('d-none');
        nameDisplay.classList.remove('d-none');
        nameDisplay.innerText = file.name;
    }
}
</script>
</body>
<!-- Temporary Firework Celebration Effect (Auto-disables after Nov 12, 2026) -->
<script>
(function () {
    // এই তারিখের পর ইফেক্টটি অটোমেটিক বন্ধ হয়ে যাবে (YYYY-MM-DD)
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