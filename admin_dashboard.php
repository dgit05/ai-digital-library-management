<?php
session_start();
require_once 'database.php';

// 1. STRICT SECURITY GATEKEEPER
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?error=unauthorized");
    exit;
}

// Live database security verification
$auth_stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$auth_stmt->execute([$_SESSION['user_id']]);
$user_role = $auth_stmt->fetchColumn();

if ($user_role !== 'admin') {
    $_SESSION['error_flash'] = "Access Denied: You do not have administrator permissions to access Admin Control Panel!";
    header("Location: dashboard.php");
    exit;
}

$message = '';
$msg_type = '';

// ==========================================
// 2. ADMIN ACTIONS (ADD & REMOVE)
// ==========================================

// Add New E-Book
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $title = trim($_POST['title']);
    $author_id = (int)$_POST['author_id'];
    $genre_id = (int)$_POST['genre_id'];
    $price = (float)$_POST['price'];
    $description = trim($_POST['description']);
    $file_path = trim($_POST['file_path'] ?: 'books/sample.pdf');

    if (!empty($title) && $price > 0) {
        $insert_stmt = $pdo->prepare("
            INSERT INTO books (title, author_id, genre_id, price, description, file_path) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        if ($insert_stmt->execute([$title, $author_id, $genre_id, $price, $description, $file_path])) {
            $message = "Book successfully added to catalogue!";
            $msg_type = "success";
        } else {
            $message = "Failed to add book.";
            $msg_type = "danger";
        }
    } else {
        $message = "Title and price are required.";
        $msg_type = "warning";
    }
}

// Delete Book
if (isset($_GET['delete_book'])) {
    $book_id = (int)$_GET['delete_book'];
    $del = $pdo->prepare("DELETE FROM books WHERE id = ?");
    if ($del->execute([$book_id])) {
        $message = "Book deleted successfully!";
        $msg_type = "success";
    }
}

// Add New Member with Role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $name = trim($_POST['user_name']);
    $email = trim($_POST['user_email']);
    $password = trim($_POST['user_password']);
    $assigned_role = in_array($_POST['user_role'] ?? '', ['admin', 'member']) ? $_POST['user_role'] : 'member';

    if (!empty($name) && !empty($email) && !empty($password)) {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $message = "User already exists with this email address!";
            $msg_type = "warning";
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $ins = $pdo->prepare("INSERT INTO users (name, email, role, password) VALUES (?, ?, ?, ?)");
            if ($ins->execute([$name, $email, $assigned_role, $hashed])) {
                $message = "New user account created successfully!";
                $msg_type = "success";
            } else {
                $message = "Error creating account.";
                $msg_type = "danger";
            }
        }
    }
}

// Delete Member (Admin cannot delete himself)
if (isset($_GET['delete_user'])) {
    $del_uid = (int)$_GET['delete_user'];
    if ($del_uid === (int)$_SESSION['user_id']) {
        $message = "Security Violation: You cannot delete your own logged-in admin account!";
        $msg_type = "danger";
    } else {
        $del_u = $pdo->prepare("DELETE FROM users WHERE id = ?");
        if ($del_u->execute([$del_uid])) {
            $message = "Member account deleted and permissions revoked!";
            $msg_type = "success";
        }
    }
}

// ==========================================
// 3. STATS & DATA FETCHING
// ==========================================
$total_revenue = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM orders WHERE payment_status = 'completed'")->fetchColumn();
$total_orders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'completed'")->fetchColumn();
$total_books = (int)$pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$total_users = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$authors = $pdo->query("SELECT * FROM authors ORDER BY name ASC")->fetchAll();
$genres = $pdo->query("SELECT * FROM genres ORDER BY name ASC")->fetchAll();

$all_books = $pdo->query("
    SELECT b.*, a.name AS author_name, g.name AS genre_name 
    FROM books b 
    LEFT JOIN authors a ON b.author_id = a.id 
    LEFT JOIN genres g ON b.genre_id = g.id 
    ORDER BY b.id DESC
")->fetchAll();

$all_users = $pdo->query("SELECT id, name, email, role, created_at FROM users ORDER BY id DESC")->fetchAll();

$recent_orders = $pdo->query("
    SELECT o.*, u.name AS user_name, u.email AS user_email, b.title AS book_title 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    JOIN books b ON o.book_id = b.id 
    ORDER BY o.id DESC LIMIT 8
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Master Panel - Digital Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=260">
</head>
<body class="admin-full-page">

<!-- 100% Full-Width Top Header -->
<header class="admin-nav-bar px-4 py-3">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <a class="brand-text text-decoration-none fs-4 fw-bold" href="index.php">⚡ DigitalLibrary</a>
            <span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-25 px-2 py-1">Super Admin Console</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="index.php" class="btn btn-glass btn-sm">Storefront</a>
            <a href="dashboard.php" class="btn btn-glass btn-sm">Member Space</a>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </div>
</header>

<div class="admin-content-wrap">

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show mb-4" role="alert">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Title & Action Triggers -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="hero-title mb-1">Administrative Master Control</h2>
            <p class="text-white-50 small mb-0">Full control over users, inventory, revenue settlements, and system privileges</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-glass" data-bs-toggle="modal" data-bs-target="#addUserModal">+ Add Member</button>
            <button class="btn btn-primary-glow" data-bs-toggle="modal" data-bs-target="#addBookModal">+ Add New Book</button>
        </div>
    </div>

    <!-- Analytics Stat Cards -->
    <div class="row g-4 mb-5">
        <div class="col-sm-6 col-lg-3">
            <div class="admin-metric-box">
                <small class="text-white-50 text-uppercase fw-bold">Total Revenue</small>
                <h3 class="text-warning fw-bold my-1">₹<?= number_format($total_revenue, 2) ?></h3>
                <small class="text-success">● Settled payments</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="admin-metric-box">
                <small class="text-white-50 text-uppercase fw-bold">Total Orders</small>
                <h3 class="text-white fw-bold my-1"><?= $total_orders ?></h3>
                <small class="text-info">Captured licenses</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="admin-metric-box">
                <small class="text-white-50 text-uppercase fw-bold">Catalogue Titles</small>
                <h3 class="text-white fw-bold my-1"><?= $total_books ?></h3>
                <small class="text-white-50">Active digital assets</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="admin-metric-box">
                <small class="text-white-50 text-uppercase fw-bold">Total Readers</small>
                <h3 class="text-white fw-bold my-1"><?= $total_users ?></h3>
                <small class="text-white-50">Registered members</small>
            </div>
        </div>
    </div>

    <!-- Section 1: User & Security Management -->
    <div class="admin-data-panel p-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h5 class="fw-bold text-white mb-0">👥 User & Privilege Management</h5>
                <span class="text-white-50 small">Manage users, security roles, and revoking rights</span>
            </div>
            <button class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#addUserModal">+ Add Member</button>
        </div>

        <div class="table-responsive">
            <table class="table admin-custom-tbl">
                <thead>
                    <tr>
                        <th>UID</th>
                        <th>Member Name</th>
                        <th>Email Address</th>
                        <th>Security Role</th>
                        <th>Registered Date</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($all_users)): ?>
                        <?php foreach ($all_users as $u): ?>
                            <tr>
                                <td class="fw-bold text-white">#<?= $u['id'] ?></td>
                                <td class="fw-semibold text-white"><?= htmlspecialchars($u['name']) ?></td>
                                <td class="text-white-50"><?= htmlspecialchars($u['email']) ?></td>
                                <td>
                                    <?php if(($u['role'] ?? 'member') === 'admin'): ?>
                                        <span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-25">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary bg-opacity-25 text-info">Member</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-white-50 small"><?= !empty($u['created_at']) ? date('d M Y', strtotime($u['created_at'])) : 'Active' ?></td>
                                <td class="text-end">
                                    <?php if($u['id'] != $_SESSION['user_id']): ?>
                                        <a href="admin_dashboard.php?delete_user=<?= $u['id'] ?>" 
                                           onclick="return confirm('Revoke and delete member: <?= htmlspecialchars($u['name']) ?>?')" 
                                           class="btn btn-outline-danger btn-sm py-1 px-3">
                                            Remove
                                        </a>
                                    <?php else: ?>
                                        <span class="text-white-50 small fst-italic">Active Admin</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-4 text-white-50">No users found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 2: Book Inventory Management -->
    <div class="admin-data-panel p-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h5 class="fw-bold text-white mb-0">📚 Book Catalogue Inventory</h5>
                <span class="text-white-50 small">Manage listed books and live inventory</span>
            </div>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addBookModal">+ Add Book</button>
        </div>

        <div class="table-responsive">
            <table class="table admin-custom-tbl">
                <thead>
                    <tr>
                        <th>Book ID</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Genre</th>
                        <th>Price</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($all_books)): ?>
                        <?php foreach ($all_books as $bk): ?>
                            <tr>
                                <td class="fw-bold text-white">#BK-<?= $bk['id'] ?></td>
                                <td class="text-white fw-semibold"><?= htmlspecialchars($bk['title']) ?></td>
                                <td class="text-white-50"><?= htmlspecialchars($bk['author_name'] ?? 'N/A') ?></td>
                                <td><span class="badge bg-primary bg-opacity-25 text-info"><?= htmlspecialchars($bk['genre_name'] ?? 'General') ?></span></td>
                                <td class="text-warning fw-bold">₹<?= number_format($bk['price'], 2) ?></td>
                                <td class="text-end">
                                    <a href="admin_dashboard.php?delete_book=<?= $bk['id'] ?>" 
                                       onclick="return confirm('Delete book from store: <?= htmlspecialchars($bk['title']) ?>?')" 
                                       class="btn btn-outline-danger btn-sm py-1 px-3">
                                        Delete Book
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-4 text-white-50">No books found in catalogue.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 3: Transactions & Invoices -->
    <div class="admin-data-panel p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold text-white mb-0">⚡ Recent Transactions & Invoices</h5>
            <span class="text-white-50 small">Captured revenue receipts</span>
        </div>

        <div class="table-responsive">
            <table class="table admin-custom-tbl">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Book Title</th>
                        <th>Payment ID</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_orders)): ?>
                        <?php foreach ($recent_orders as $ord): ?>
                            <tr>
                                <td class="fw-bold text-white">#INV-<?= str_pad($ord['id'], 5, '0', STR_PAD_LEFT) ?></td>
                                <td>
                                    <div class="fw-semibold text-white"><?= htmlspecialchars($ord['user_name']) ?></div>
                                    <small class="text-white-50"><?= htmlspecialchars($ord['user_email']) ?></small>
                                </td>
                                <td class="text-truncate" style="max-width: 200px;"><?= htmlspecialchars($ord['book_title']) ?></td>
                                <td><span class="badge bg-secondary bg-opacity-50 text-white-50 font-monospace"><?= htmlspecialchars($ord['razorpay_payment_id']) ?></span></td>
                                <td class="text-warning fw-bold">₹<?= number_format($ord['amount'], 2) ?></td>
                                <td class="text-white-50 small"><?= date('d M Y, h:i A', strtotime($ord['created_at'])) ?></td>
                                <td class="text-end">
                                    <a href="invoice.php?order_id=<?= $ord['id'] ?>" target="_blank" class="btn btn-glass btn-sm py-1 px-3">
                                        View Invoice
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center py-4 text-white-50">No transactions recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal: Add New Book -->
<div class="modal fade" id="addBookModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-white" style="background: #140d28; border: 1px solid var(--border-bright); border-radius: 16px;">
            <div class="modal-header border-secondary border-opacity-25">
                <h5 class="modal-title fw-bold">Add New Book to Store</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="admin_dashboard.php">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-white-50">Book Title</label>
                        <input type="text" name="title" class="bms-search-box" required placeholder="e.g. Docker & Kubernetes Bible">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-white-50">Author</label>
                            <select name="author_id" class="bms-search-box" required>
                                <?php foreach ($authors as $a): ?>
                                    <option value="<?= $a['id'] ?>" class="text-dark"><?= htmlspecialchars($a['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-white-50">Genre</label>
                            <select name="genre_id" class="bms-search-box" required>
                                <?php foreach ($genres as $g): ?>
                                    <option value="<?= $g['id'] ?>" class="text-dark"><?= htmlspecialchars($g['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-white-50">Price (INR)</label>
                            <input type="number" step="0.01" name="price" class="bms-search-box" required placeholder="499.00">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-white-50">File Path</label>
                            <input type="text" name="file_path" class="bms-search-box" value="books/sample.pdf">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-white-50">Description</label>
                        <textarea name="description" class="bms-search-box" rows="3" placeholder="Overview of the e-book..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-glass" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_book" class="btn btn-primary-glow">Publish Book</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Add New Member -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-white" style="background: #140d28; border: 1px solid var(--border-bright); border-radius: 16px;">
            <div class="modal-header border-secondary border-opacity-25">
                <h5 class="modal-title fw-bold">Register New Member / Staff</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="admin_dashboard.php">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-white-50">Full Name</label>
                        <input type="text" name="user_name" class="bms-search-box" required placeholder="e.g. Rahul Sharma">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-white-50">Email Address</label>
                        <input type="email" name="user_email" class="bms-search-box" required placeholder="name@example.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-white-50">Role Privilege</label>
                        <select name="user_role" class="bms-search-box">
                            <option value="member" class="text-dark">Member (Standard Reader)</option>
                            <option value="admin" class="text-dark">Admin (Full Control)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-white-50">Password</label>
                        <input type="password" name="user_password" class="bms-search-box" required placeholder="Create password">
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-glass" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_user" class="btn btn-primary-glow">Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>