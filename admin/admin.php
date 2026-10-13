<?php
session_start();
require_once '../config/database.php';

// Role Check: Strictly Admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    die("<div style='background:#0b0f19;color:#fff;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:sans-serif;'>
        <div style='text-align:center;'>
            <h2>Access Denied</h2>
            <p>Admin privilege required to view this panel.</p>
            <a href='../login.php' style='color:#6366f1;'>Login as Admin</a> | <a href='../index.php' style='color:#94a3b8;'>Home</a>
        </div>
    </div>");
}

$msg = '';
$err = '';

// 1. Delete Book Handler
if (isset($_GET['delete_book'])) {
    $del_id = (int)$_GET['delete_book'];
    $del_stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
    $del_stmt->execute([$del_id]);
    $msg = "Book removed from catalogue.";
}

// 2. Add Genre Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_genre'])) {
    $genre_name = trim($_POST['genre_name'] ?? '');
    if (!empty($genre_name)) {
        $g_stmt = $pdo->prepare("INSERT IGNORE INTO genres (name) VALUES (?)");
        $g_stmt->execute([$genre_name]);
        $msg = "Genre added successfully.";
    }
}

// 3. Add Author Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_author'])) {
    $author_name = trim($_POST['author_name'] ?? '');
    if (!empty($author_name)) {
        $a_stmt = $pdo->prepare("INSERT IGNORE INTO authors (name) VALUES (?)");
        $a_stmt->execute([$author_name]);
        $msg = "Author added successfully.";
    }
}

// 4. Add Book Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $title = trim($_POST['title'] ?? '');
    $author_id = (int)($_POST['author_id'] ?? 0);
    $genre_id = (int)($_POST['genre_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $desc = trim($_POST['description'] ?? '');

    if (!empty($title) && $author_id > 0 && $genre_id > 0) {
        $ins_book = $pdo->prepare("INSERT INTO books (title, author_id, genre_id, price, description, file_path) VALUES (?, ?, ?, ?, ?, 'uploads/sample.pdf')");
        $ins_book->execute([$title, $author_id, $genre_id, $price, $desc]);
        $msg = "Book published to store!";
    } else {
        $err = "Please complete all required fields.";
    }
}

// Analytics Queries
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_books = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'completed'")->fetchColumn();
$total_revenue = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM orders WHERE payment_status = 'completed'")->fetchColumn();

// Dropdown & Listing Data
$genres = $pdo->query("SELECT * FROM genres ORDER BY name ASC")->fetchAll();
$authors = $pdo->query("SELECT * FROM authors ORDER BY name ASC")->fetchAll();
$users_list = $pdo->query("SELECT id, name, email, role, created_at FROM users ORDER BY id DESC LIMIT 6")->fetchAll();

$books_list = $pdo->query("
    SELECT b.*, a.name AS author_name, g.name AS genre_name 
    FROM books b 
    LEFT JOIN authors a ON b.author_id = a.id 
    LEFT JOIN genres g ON b.genre_id = g.id 
    ORDER BY b.id DESC
")->fetchAll();

$orders_list = $pdo->query("
    SELECT o.*, u.name AS user_name, u.email AS user_email, b.title AS book_title 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    JOIN books b ON o.book_id = b.id 
    WHERE o.payment_status = 'completed'
    ORDER BY o.id DESC 
    LIMIT 6
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Digital Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg glass-nav sticky-top px-4 py-3">
    <div class="container-fluid">
        <a class="brand-text" href="admin_dashboard.php">⚡ Library Admin Panel</a>
        <div class="navbar-nav ms-auto gap-3 align-items-center">
            <a class="btn btn-sm btn-glass px-3" href="../index.php">View Store</a>
            <span class="text-white-50 small">Logged in: <?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></span>
            <a class="btn btn-sm btn-outline-danger px-3" href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container my-5">
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Administrative Operations</h2>
        <p class="text-white-50 mb-0">Overview of users, books catalogue, orders, and taxonomy management</p>
    </div>

    <?php if($msg): ?><div class="alert alert-success py-2 small mb-4"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if($err): ?><div class="alert alert-danger py-2 small mb-4"><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <!-- 1. Stats Metric Cards -->
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="panel-card text-center">
                <span class="text-white-50 small text-uppercase fw-bold">Total Users</span>
                <h2 class="text-info fw-bold my-2"><?= $total_users ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel-card text-center">
                <span class="text-white-50 small text-uppercase fw-bold">Live Books</span>
                <h2 class="text-primary fw-bold my-2"><?= $total_books ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel-card text-center">
                <span class="text-white-50 small text-uppercase fw-bold">Completed Orders</span>
                <h2 class="text-success fw-bold my-2"><?= $total_orders ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel-card text-center">
                <span class="text-white-50 small text-uppercase fw-bold">Total Revenue</span>
                <h2 class="text-warning fw-bold my-2">₹<?= number_format($total_revenue, 2) ?></h2>
            </div>
        </div>
    </div>

    <!-- 2. Manage Genres & Authors Forms -->
    <div class="row g-4 mb-5">
        <div class="col-md-6">
            <div class="panel-card">
                <h5 class="fw-bold text-white mb-3">Add New Genre</h5>
                <form method="POST" class="d-flex gap-2">
                    <input type="text" name="genre_name" class="form-control" placeholder="Genre title (e.g., Cyberpunk)" required>
                    <button type="submit" name="add_genre" class="btn btn-primary-glow text-nowrap">Save Genre</button>
                </form>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel-card">
                <h5 class="fw-bold text-white mb-3">Add New Author</h5>
                <form method="POST" class="d-flex gap-2">
                    <input type="text" name="author_name" class="form-control" placeholder="Author name (e.g., Isaac Asimov)" required>
                    <button type="submit" name="add_author" class="btn btn-primary-glow text-nowrap">Save Author</button>
                </form>
            </div>
        </div>
    </div>

    <!-- 3. Add Book Form -->
    <div class="panel-card mb-5">
        <h5 class="fw-bold text-white mb-3">Publish New E-Book</h5>
        <form method="POST" class="row g-3">
            <div class="col-md-4">
                <label class="form-label small text-white-50">Book Title</label>
                <input type="text" name="title" class="form-control" placeholder="Title" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-white-50">Select Author</label>
                <select name="author_id" class="form-select" required>
                    <option value="">Choose Author</option>
                    <?php foreach($authors as $a): ?>
                        <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-white-50">Select Genre</label>
                <select name="genre_id" class="form-select" required>
                    <option value="">Choose Genre</option>
                    <?php foreach($genres as $g): ?>
                        <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-white-50">Price (₹)</label>
                <input type="number" step="0.01" name="price" class="form-control" placeholder="399.00" required>
            </div>
            <div class="col-md-12">
                <label class="form-label small text-white-50">Book Description</label>
                <textarea name="description" class="form-control" rows="2" placeholder="Synopsis..."></textarea>
            </div>
            <div class="col-12 mt-3">
                <button type="submit" name="add_book" class="btn btn-primary-glow">Publish Book</button>
            </div>
        </form>
    </div>

    <!-- 4. Manage Books Table -->
    <div class="panel-card mb-5">
        <h5 class="fw-bold text-white mb-3">Manage Books Catalogue</h5>
        <div class="table-responsive">
            <table class="table text-light mb-0">
                <thead>
                    <tr class="border-secondary text-white-50 small">
                        <th>ID</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Genre</th>
                        <th>Price</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($books_list as $bk): ?>
                        <tr class="border-secondary border-opacity-25 align-middle">
                            <td>#<?= $bk['id'] ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($bk['title']) ?></td>
                            <td><?= htmlspecialchars($bk['author_name'] ?? 'N/A') ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($bk['genre_name'] ?? 'N/A') ?></span></td>
                            <td class="text-warning">₹<?= number_format($bk['price'], 2) ?></td>
                            <td>
                                <a href="admin.php?delete_book=<?= $bk['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove this book from library?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. Users and Orders Row -->
    <div class="row g-4">
        <!-- Users Overview -->
        <div class="col-md-5">
            <div class="panel-card h-100">
                <h5 class="fw-bold text-white mb-3">Recent Registered Users</h5>
                <div class="table-responsive">
                    <table class="table text-light mb-0">
                        <thead>
                            <tr class="border-secondary text-white-50 small">
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($users_list as $u): ?>
                                <tr class="border-secondary border-opacity-25">
                                    <td><?= htmlspecialchars($u['name']) ?></td>
                                    <td class="small text-white-50"><?= htmlspecialchars($u['email']) ?></td>
                                    <td><span class="badge <?= $u['role'] === 'admin' ? 'bg-primary' : 'bg-dark border border-secondary' ?>"><?= $u['role'] ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Orders Overview -->
        <div class="col-md-7">
            <div class="panel-card h-100">
                <h5 class="fw-bold text-white mb-3">Recent Completed Purchases</h5>
                <div class="table-responsive">
                    <table class="table text-light mb-0">
                        <thead>
                            <tr class="border-secondary text-white-50 small">
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Book</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($orders_list) > 0): ?>
                                <?php foreach($orders_list as $ord): ?>
                                    <tr class="border-secondary border-opacity-25 align-middle">
                                        <td>#<?= $ord['id'] ?></td>
                                        <td><?= htmlspecialchars($ord['user_name']) ?></td>
                                        <td><?= htmlspecialchars($ord['book_title']) ?></td>
                                        <td class="text-success fw-bold">₹<?= number_format($ord['amount'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-white-50 text-center py-3">No orders placed yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>