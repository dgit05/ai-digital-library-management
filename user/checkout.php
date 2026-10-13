<?php
session_start();
require_once '../config/database.php';

// User Login Check
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: ../login.php?error=login_required");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$book_id = isset($_REQUEST['book_id']) ? (int)$_REQUEST['book_id'] : 0;

if ($book_id <= 0) {
    header("Location: ../index.php");
    exit;
}

// Fetch User Info
$u_stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
$u_stmt->execute([$user_id]);
$current_user = $u_stmt->fetch();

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
    die("Book not found in catalog. <a href='../index.php'>Back to Store</a>");
}

$amount = (float)$book['price'];
$is_processed = false;
$is_success = false;
$txn_id = '';
$order_id = 0;
$selected_method = 'UPI';

// --- PAYMENT PROCESSING LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_payment') {
    $payment_status = trim($_POST['payment_status'] ?? 'failed');
    $selected_method = trim($_POST['payment_method'] ?? 'UPI');
    $txn_id = "TXN" . strtoupper(bin2hex(random_bytes(5)));
    $display_ref = "ORD" . strtoupper(bin2hex(random_bytes(4)));

    if ($payment_status === 'success') {
        try {
            $ins = $pdo->prepare("INSERT INTO orders (user_id, book_id, amount, payment_status, transaction_id, payment_method, order_number) VALUES (?, ?, ?, 'completed', ?, ?, ?)");
            $ins->execute([$user_id, $book_id, $amount, $txn_id, $selected_method, $display_ref]);
        } catch (PDOException $e) {
            $ins = $pdo->prepare("INSERT INTO orders (user_id, book_id, amount, payment_status) VALUES (?, ?, ?, 'completed')");
            $ins->execute([$user_id, $book_id, $amount]);
        }
        $order_id = $pdo->lastInsertId();

        // Initialize Reading Progress
        try {
            $prog_stmt = $pdo->prepare("INSERT IGNORE INTO reading_progress (user_id, book_id, current_page, total_pages) VALUES (?, ?, 1, 100)");
            $prog_stmt->execute([$user_id, $book_id]);
        } catch (Exception $e) {}

        $is_success = true;
    } else {
        // Failed transaction record
        try {
            $ins = $pdo->prepare("INSERT INTO orders (user_id, book_id, amount, payment_status) VALUES (?, ?, ?, 'failed')");
            $ins->execute([$user_id, $book_id, $amount]);
        } catch (PDOException $e) {}
        $order_id = $pdo->lastInsertId();
        $is_success = false;
    }
    $is_processed = true;
} else {
    // Check if already purchased
    $check_order = $pdo->prepare("SELECT id FROM orders WHERE user_id = ? AND book_id = ? AND payment_status = 'completed'");
    $check_order->execute([$user_id, $book_id]);
    if ($check_order->fetch()) {
        header("Location: ebook.php?book_id=" . $book_id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_processed ? ($is_success ? 'Payment Verified & E-Bill' : 'Transaction Failed') : 'Secure Checkout' ?> - DigitalLibrary</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-full-page">

<nav class="navbar navbar-expand-lg glass-nav px-4 py-3 no-print">
    <div class="container-fluid d-flex align-items-center justify-content-between">
        <a class="brand-signature" href="../index.php">
            <span class="brand-bolt">⚡</span>
            <span class="brand-text-gradient">DigitalLibrary</span>
        </a>
        <a href="../index.php" class="btn btn-glass btn-sm">← Back to Store</a>
    </div>
</nav>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-7 col-md-9">

            <?php if ($is_processed && $is_success): ?>
                <!-- 1. SUCCESS SCREEN + INSTANT E-BILL GENERATION -->
                <div class="payment-status-box p-4 p-md-5 text-center">
                    <div class="mb-2 payment-status-icon">🎉</div>
                    <span class="badge bg-success bg-opacity-25 text-success border border-success px-3 py-1 mb-2">PAYMENT VERIFIED</span>
                    <h3 class="fw-bold text-white mb-2">License Authorized!</h3>
                    <p class="text-white-50 small mb-4">Your transaction was successful. You can read the e-book right now or download the official tax invoice / e-bill.</p>
                    
                    <!-- E-Bill Summary Card -->
                    <div class="p-3 rounded text-start mb-4 payment-receipt-card" id="eBillCard">
                        <div class="d-flex justify-content-between border-bottom border-secondary border-opacity-25 pb-2 mb-2">
                            <span class="text-white fw-bold small">E-BILL / TAX INVOICE</span>
                            <span class="text-info font-monospace small">#<?= htmlspecialchars($txn_id) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-white-50 small">Customer Name:</span>
                            <span class="text-white small"><?= htmlspecialchars($current_user['name'] ?? 'User') ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-white-50 small">Book Item:</span>
                            <span class="text-white small fw-bold"><?= htmlspecialchars($book['title']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-white-50 small">Payment Mode:</span>
                            <span class="text-white small"><?= htmlspecialchars($selected_method) ?> (Sandbox Test)</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-white-50 small">Date & Time:</span>
                            <span class="text-white-50 small"><?= date('d M Y, h:i A') ?></span>
                        </div>
                        <div class="d-flex justify-content-between border-top border-secondary border-opacity-25 pt-2 mt-2">
                            <span class="text-white small fw-bold">Total Paid (Inclusive of Taxes):</span>
                            <span class="text-warning fw-bold fs-6">₹<?= number_format($amount, 2) ?></span>
                        </div>
                    </div>

                    <!-- Action Controls -->
                    <div class="d-flex flex-column gap-2">
                        <a href="ebook.php?book_id=<?= $book['id'] ?>" class="btn btn-primary-glow py-2 fw-semibold">
                            📖 Open Online Reader Now
                        </a>
                        <a href="invoice.php?order_id=<?= $order_id ?>&txn=<?= urlencode($txn_id) ?>&method=<?= urlencode($selected_method) ?>&book_id=<?= $book['id'] ?>" target="_blank" class="btn btn-invoice-glow py-2">
                            🧾 Print / Download Official E-Bill (PDF)
                        </a>
                        <a href="dashboard.php" class="btn btn-glass py-2 small">
                            Go to My Space
                        </a>
                    </div>
                </div>

            <?php elseif ($is_processed && !$is_success): ?>
                <!-- 2. TRANSACTION FAILURE SCREEN -->
                <div class="payment-status-box p-4 p-md-5 text-center">
                    <div class="mb-2 payment-status-icon">❌</div>
                    <span class="badge bg-danger bg-opacity-25 text-danger border border-danger px-3 py-1 mb-2">TRANSACTION FAILED</span>
                    <h3 class="fw-bold text-white mb-2">Payment Declined</h3>
                    <p class="text-white-50 small mb-4">The payment request could not be processed by the bank gateway. No amount was debited from your account.</p>

                    <div class="p-3 rounded text-start mb-4 payment-receipt-card">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-white-50 small">Reason:</span>
                            <span class="text-danger small fw-semibold">User Cancellation / Simulated Gateway Drop</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-white-50 small">Attempted Item:</span>
                            <span class="text-white small"><?= htmlspecialchars($book['title']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-white-50 small">Amount:</span>
                            <span class="text-warning small">₹<?= number_format($amount, 2) ?></span>
                        </div>
                    </div>

                    <!-- Direct Retry Options -->
                    <div class="d-grid gap-2">
                        <a href="checkout.php?book_id=<?= $book['id'] ?>" class="btn btn-primary-glow py-2">
                            🔄 Retry Payment with Another Method
                        </a>
                        <a href="../index.php" class="btn btn-glass py-2">
                            Return to Catalog
                        </a>
                    </div>
                </div>

            <?php else: ?>
                <!-- 3. INITIAL CHECKOUT SCREEN -->
                <div class="checkout-box p-4 p-md-5">
                    <div class="d-flex justify-content-between align-items-center border-bottom border-secondary border-opacity-25 pb-3 mb-4">
                        <div>
                            <h4 class="fw-bold text-white mb-1">Instant Checkout</h4>
                            <small class="text-white-50">Authorized Sandbox Gateway</small>
                        </div>
                        <span class="razorpay-badge">⚡ Razorpay Test Mode</span>
                    </div>

                    <!-- Book Summary -->
                    <div class="d-flex align-items-center gap-3 p-3 rounded mb-4 checkout-summary-bar">
                        <div class="checkout-book-icon">📖</div>
                        <div class="flex-grow-1">
                            <h6 class="text-white fw-bold mb-1"><?= htmlspecialchars($book['title']) ?></h6>
                            <small class="text-white-50">By <?= htmlspecialchars($book['author_name'] ?? 'Author') ?> | <?= htmlspecialchars($book['genre_name'] ?? 'General') ?></small>
                        </div>
                        <div class="text-end">
                            <span class="text-white-50 small d-block">Payable Total</span>
                            <h4 class="text-warning fw-bold mb-0">₹<?= number_format($amount, 2) ?></h4>
                        </div>
                    </div>

                    <!-- Payment Methods Grid -->
                    <h6 class="text-white fw-semibold mb-3">Select Test Payment Method:</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-md-3">
                            <div class="gateway-card active text-center" onclick="selectMethod('UPI', event)">
                                <div class="fs-4 mb-1">📱</div>
                                <span class="text-white small fw-semibold d-block">UPI / QR</span>
                                <small class="text-success gateway-subtext">Instant</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="gateway-card text-center" onclick="selectMethod('Card', event)">
                                <div class="fs-4 mb-1">💳</div>
                                <span class="text-white small fw-semibold d-block">Debit / Credit</span>
                                <small class="text-white-50 gateway-subtext">Visa, MC, RuPay</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="gateway-card text-center" onclick="selectMethod('NetBanking', event)">
                                <div class="fs-4 mb-1">🏦</div>
                                <span class="text-white small fw-semibold d-block">NetBanking</span>
                                <small class="text-white-50 gateway-subtext">All Banks</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="gateway-card text-center" onclick="selectMethod('Wallet', event)">
                                <div class="fs-4 mb-1">👛</div>
                                <span class="text-white small fw-semibold d-block">Wallets</span>
                                <small class="text-white-50 gateway-subtext">Paytm / PhonePe</small>
                            </div>
                        </div>
                    </div>

                    <!-- Process Form -->
                    <form id="paymentForm" method="POST" action="checkout.php">
                        <input type="hidden" name="action" value="process_payment">
                        <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                        <input type="hidden" name="payment_method" id="selectedMethod" value="UPI">
                        <input type="hidden" name="payment_status" id="paymentStatus" value="success">

                        <div class="d-flex gap-3">
                            <button type="button" onclick="triggerPayment('success', event)" class="btn btn-primary-glow flex-grow-1 py-3 fw-bold">
                                🔒 Complete Test Payment (₹<?= number_format($amount, 2) ?>)
                            </button>
                            <button type="button" onclick="triggerPayment('failed', event)" class="btn btn-outline-danger py-3 px-4 fw-bold" title="Test Failure Response">
                                Test Failure
                            </button>
                        </div>
                    </form>

                    <div class="text-center mt-4">
                        <small class="text-white-50 gateway-disclaimer">
                            🛡 Simulated Sandbox Environment. No real bank accounts or money required.
                        </small>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
function selectMethod(method, ev) {
    document.getElementById('selectedMethod').value = method;
    document.querySelectorAll('.gateway-card').forEach(el => el.classList.remove('active'));
    ev.currentTarget.classList.add('active');
}

function triggerPayment(status, ev) {
    document.getElementById('paymentStatus').value = status;
    const btn = ev.currentTarget;
    btn.innerHTML = (status === 'success') ? "⏳ Processing Transaction..." : "⚠️ Triggering Failure...";
    btn.disabled = true;
    setTimeout(() => {
        document.getElementById('paymentForm').submit();
    }, 700);
}
</script>

</body>
</html>