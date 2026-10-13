<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$msg = '';
$msg_type = 'info';

// Handle New Complaint Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_ticket'])) {
    $subject = trim($_POST['subject'] ?? '');
    $issue_type = trim($_POST['issue_type'] ?? 'General Query');
    $description = trim($_POST['description'] ?? '');

    if (!empty($subject) && !empty($description)) {
        $stmt = $pdo->prepare("INSERT INTO support_tickets (user_id, subject, issue_type, description) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $subject, $issue_type, $description])) {
            $msg = "Ticket submitted successfully! Admin will respond shortly.";
            $msg_type = "success";
        } else {
            $msg = "Failed to submit ticket. Please try again.";
            $msg_type = "danger";
        }
    } else {
        $msg = "Please fill in both subject and description.";
        $msg_type = "warning";
    }
}

// Fetch user's tickets
$tickets_stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE user_id = ? ORDER BY id DESC");
$tickets_stmt->execute([$user_id]);
$my_tickets = $tickets_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support & Help Center - DigitalLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-full-page">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg glass-nav sticky-top">
    <div class="container-fluid">
        <a href="dashboard.php" style="text-decoration: none !important; display: inline-flex; align-items: center; gap: 10px;">
            <span style="color: #e9d5ff; font-size: 1.35rem; line-height: 1; filter: drop-shadow(0 0 8px rgba(192, 132, 252, 0.65));">⚡</span>
            <span style="font-size: 1.45rem; font-weight: 700; letter-spacing: -0.5px; background: linear-gradient(180deg, #ffffff 15%, #c084fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">DigitalLibrary</span>
        </a>

        <div class="collapse navbar-collapse justify-content-end" id="navContent">
            <ul class="navbar-nav align-items-lg-center gap-lg-2 mb-2 mb-lg-0">
                <li class="nav-item">
                    <a href="../index.php" class="nav-link-custom">Store</a>
                </li>
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link-custom">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a href="ebook.php" class="nav-link-custom">My Library</a>
                </li>
                <li class="nav-item">
                    <a href="wishlist.php" class="nav-link-custom">Wishlist</a>
                </li>
                <li class="nav-item">
                    <a href="reports_issue.php" class="nav-link-custom active">Support</a>
                </li>
                <li class="nav-item ms-lg-2">
                    <a href="../logout.php" class="btn-logout-styled d-inline-block nav-logout-btn">Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container my-4 px-3 px-md-4">
    
    <!-- Top Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="fw-bold text-white mb-1">Help Desk & Issue Reporting 🛠️</h2>
            <small class="text-white-50">Facing issues with book access, reader sync, or payments? Report below directly to admin.</small>
        </div>
        <a href="dashboard.php" class="btn btn-glass btn-sm px-3 py-2">← Back to Dashboard</a>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show mb-4 small" role="alert">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4 align-items-start">
        
        <!-- Left: Submit Ticket Card -->
        <div class="col-12 col-lg-5">
            <div class="library-card p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span style="font-size: 1.15rem;">✉️</span>
                    <h5 class="fw-bold text-white mb-0">Submit a Complaint / Report</h5>
                </div>

                <form method="POST" action="reports_issue.php">
                    <div class="mb-3">
                        <small class="text-white-50 text-uppercase fw-semibold d-block mb-1" style="font-size: 0.72rem; letter-spacing: 0.5px;">ISSUE CATEGORY</small>
                        <select name="issue_type" class="bms-search-box w-100 py-2">
                            <option value="Payment / Invoice Error" class="text-dark">Payment / Invoice Error</option>
                            <option value="E-Book Reader Bug" class="text-dark">E-Book Reader Bug</option>
                            <option value="Book Access Denied" class="text-dark">Book Access Denied</option>
                            <option value="General Query" class="text-dark">General Query</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <small class="text-white-50 text-uppercase fw-semibold d-block mb-1" style="font-size: 0.72rem; letter-spacing: 0.5px;">SUBJECT</small>
                        <input type="text" name="subject" class="bms-search-box w-100 py-2" required placeholder="e.g. Payment deducted but book locked">
                    </div>

                    <div class="mb-4">
                        <small class="text-white-50 text-uppercase fw-semibold d-block mb-1" style="font-size: 0.72rem; letter-spacing: 0.5px;">DETAILED DESCRIPTION</small>
                        <textarea name="description" rows="5" class="bms-search-box w-100 py-2" required placeholder="Explain what happened with transaction ID or book title..."></textarea>
                    </div>

                    <button type="submit" name="submit_ticket" class="btn btn-primary-glow w-100 py-2 fw-semibold">
                        Submit Ticket
                    </button>
                </form>
            </div>
        </div>

        <!-- Right: Ticket History Card -->
        <div class="col-12 col-lg-7">
            <div class="library-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <span style="font-size: 1.15rem;">📋</span>
                        <h5 class="fw-bold text-white mb-0">My Submitted Tickets</h5>
                    </div>
                    <span class="badge bg-secondary text-light px-2 py-1" style="font-size: 0.75rem;"><?= count($my_tickets) ?> Total</span>
                </div>

                <?php if (!empty($my_tickets)): ?>
                    <div class="d-flex flex-column gap-3" style="max-height: 520px; overflow-y: auto; padding-right: 4px;">
                        <?php foreach ($my_tickets as $ticket): ?>
                            <div class="p-3 rounded-3 border border-secondary border-opacity-25" style="background: rgba(255, 255, 255, 0.02);">
                                <div class="d-flex justify-content-between align-items-start mb-2 gap-2">
                                    <div>
                                        <span class="badge bg-secondary text-info me-2" style="font-size: 0.7rem;"><?= htmlspecialchars($ticket['issue_type']) ?></span>
                                        <small class="text-white-50" style="font-size: 0.75rem;">#TKT-<?= $ticket['id'] ?></small>
                                    </div>
                                    <div>
                                        <?php if ($ticket['status'] === 'resolved'): ?>
                                            <span class="badge bg-success bg-opacity-25 text-success border border-success" style="font-size: 0.68rem;">✔ Resolved</span>
                                        <?php elseif ($ticket['status'] === 'in_progress'): ?>
                                            <span class="badge bg-warning bg-opacity-25 text-warning border border-warning" style="font-size: 0.68rem;">⏳ In Progress</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger bg-opacity-25 text-danger border border-danger" style="font-size: 0.68rem;">● Pending Review</span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <h6 class="fw-bold text-white mb-1"><?= htmlspecialchars($ticket['subject']) ?></h6>
                                <p class="text-white-50 small mb-2"><?= nl2br(htmlspecialchars($ticket['description'])) ?></p>

                                <?php if (!empty($ticket['admin_reply'])): ?>
                                    <div class="p-2 mt-2 rounded border border-success border-opacity-25" style="background: rgba(34, 197, 94, 0.08);">
                                        <small class="text-success fw-bold d-block" style="font-size: 0.75rem;">Admin Response:</small>
                                        <small class="text-light" style="font-size: 0.82rem;"><?= nl2br(htmlspecialchars($ticket['admin_reply'])) ?></small>
                                    </div>
                                <?php endif; ?>

                                <small class="text-white-50 d-block mt-2" style="font-size: 0.7rem;">
                                    Submitted on <?= date('d M Y, h:i A', strtotime($ticket['created_at'])) ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <div class="text-white-50 mb-2" style="font-size: 2rem;">🛡️</div>
                        <h6 class="text-white fw-bold mb-1">No complaints lodged</h6>
                        <small class="text-white-50">Your reading workspace is running smoothly without issues!</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<!-- AI Chatbot Floating Button -->
<a id="chatbot-btn" href="../chatbot_page.php" title="Ask AI Assistant">AI</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include 'ai_floating_btn.php'; ?>
</body>
</html>