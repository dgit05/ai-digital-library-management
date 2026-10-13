<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Verify Admin Role
$auth_stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$auth_stmt->execute([$_SESSION['user_id']]);
if ($auth_stmt->fetchColumn() !== 'admin') {
    header("Location: ../user/dashboard.php");
    exit;
}

$notice = '';

// Handle Resolve Ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resolve_ticket'])) {
    $t_id = (int)$_POST['ticket_id'];
    $reply = trim($_POST['admin_reply'] ?? '');
    $new_status = $_POST['status'] ?? 'resolved';

    $up_stmt = $pdo->prepare("UPDATE support_tickets SET status = ?, admin_reply = ?, resolved_at = NOW() WHERE id = ?");
    $up_stmt->execute([$new_status, $reply, $t_id]);
    $notice = "Ticket #$t_id status updated successfully!";
}

// Fetch all support complaints
$tickets = $pdo->query("
    SELECT t.*, u.name AS user_name, u.email AS user_email 
    FROM support_tickets t 
    JOIN users u ON t.user_id = u.id 
    ORDER BY FIELD(t.status, 'pending', 'in_progress', 'resolved'), t.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Ticket Resolver - Admin Console</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-full-page">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg glass-nav sticky-top px-4 py-2">
    <div class="container-fluid d-flex align-items-center justify-content-between">
        <a class="brand-signature" href="admin_dashboard.php">
            <span class="brand-bolt">⚡</span>
            <span class="brand-text-gradient">DigitalLibrary Admin</span>
        </a>
        <div class="d-flex align-items-center gap-2">
            <a href="admin_dashboard.php" class="btn btn-glass btn-sm px-3">Admin Dashboard</a>
            <a href="../logout.php" class="btn btn-glass btn-sm px-3 text-danger border-danger border-opacity-50 fw-semibold">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid px-lg-5 my-5">

    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="hero-title fw-bold text-white mb-1">🎫 User Complaints & Tickets</h2>
            <p class="text-white-50 small mb-0">Review reports, send resolutions, and update status</p>
        </div>
        <a href="admin_dashboard.php" class="btn btn-primary-glow btn-sm px-4">← Back to Admin Console</a>
    </div>

    <?php if (!empty($notice)): ?>
        <div class="alert alert-success bg-opacity-25 border-success text-success alert-dismissible fade show mb-4 rounded-3">
            <?= htmlspecialchars($notice) ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Full-Width Responsive Table Card -->
    <div class="ticket-glass-card p-4 shadow-lg">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px;">Ticket ID</th>
                        <th style="width: 200px;">User</th>
                        <th style="width: 160px;">Category</th>
                        <th>Subject & Issue</th>
                        <th style="width: 130px;">Status</th>
                        <th style="width: 280px;">Resolve Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($tickets)): ?>
                        <?php foreach ($tickets as $t): ?>
                            <tr>
                                <td class="text-white fw-bold">#<?= $t['id'] ?></td>
                                <td>
                                    <div class="text-white fw-semibold"><?= htmlspecialchars($t['user_name']) ?></div>
                                    <small class="text-white-50"><?= htmlspecialchars($t['user_email']) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary bg-opacity-50 text-info border border-info border-opacity-25 px-2 py-1">
                                        <?= htmlspecialchars($t['issue_type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong class="text-white d-block mb-1"><?= htmlspecialchars($t['subject']) ?></strong>
                                    <div class="text-white-50 small" style="max-width: 450px; line-height: 1.4;">
                                        <?= nl2br(htmlspecialchars($t['description'])) ?>
                                    </div>
                                    <?php if (!empty($t['admin_reply'])): ?>
                                        <div class="mt-2 small text-info">
                                            ↳ <strong>Admin Note:</strong> <?= htmlspecialchars($t['admin_reply']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($t['status'] === 'resolved'): ?>
                                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 px-2 py-1">Resolved</span>
                                    <?php elseif ($t['status'] === 'in_progress'): ?>
                                        <span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50 px-2 py-1">In Progress</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-50 px-2 py-1">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" class="d-flex flex-column gap-2">
                                        <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
                                        <input type="text" name="admin_reply" class="form-control form-control-sm ticket-input" placeholder="Type resolution note..." value="<?= htmlspecialchars($t['admin_reply'] ?? '') ?>" required>
                                        <div class="d-flex gap-2">
                                            <select name="status" class="form-select form-select-sm ticket-input" style="font-size: 0.8rem;">
                                                <option value="resolved" <?= $t['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                                <option value="in_progress" <?= $t['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                                <option value="pending" <?= $t['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                            </select>
                                            <button type="submit" name="resolve_ticket" class="btn btn-primary-glow btn-sm px-3">Save</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-white-50 py-5">No open complaint tickets found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>