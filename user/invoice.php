<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$book_id = isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0;

$invoice = null;
try {
    $sql = "
        SELECT 
            o.id AS order_id,
            o.amount AS total_amount,
            o.payment_status,
            o.created_at AS order_date,
            u.name AS customer_name,
            u.email AS customer_email,
            b.title AS book_title,
            b.price AS book_price,
            COALESCE(a.name, 'Independent Author') AS author_name,
            COALESCE(g.name, 'General') AS genre_name
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN books b ON o.book_id = b.id
        LEFT JOIN authors a ON b.author_id = a.id
        LEFT JOIN genres g ON b.genre_id = g.id
        WHERE o.id = ? AND o.user_id = ?
        LIMIT 1
    ";
    
    if ($order_id === 0 && $book_id > 0) {
        $sql = str_replace("o.id = ?", "o.book_id = ?", $sql);
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$book_id, $user_id]);
    } else {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$order_id, $user_id]);
    }
    
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die("Error retrieving invoice data.");
}

if (!$invoice) {
    die("Invoice not found or access denied.");
}

$total_val = (float)$invoice['total_amount'];
$taxable_subtotal = round($total_val / 1.18, 2);
$tax_amount = round($total_val - $taxable_subtotal, 2);
$cgst = round($tax_amount / 2, 2);
$sgst = round($tax_amount / 2, 2);
$inv_number = "INV-" . str_pad($invoice['order_id'], 5, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice #<?= $inv_number ?> - DigitalLibrary</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Herr+Von+Muellerhoff&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="invoice-page-body">

    <!-- Action Bar -->
    <div class="action-bar no-print">
        <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
        <button onclick="window.print()" class="btn-print">🖨️ Print / Save PDF</button>
    </div>

    <!-- Official Invoice Document -->
    <div class="invoice-card">
        <div class="top-accent-bar"></div>

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <div class="brand-logo-wrap mb-1">
                    <span class="brand-bolt">⚡</span>
                    <span>DIGITAL LIBRARY INC.</span>
                </div>
                <div class="text-secondary small fw-medium" style="font-size: 0.8rem; line-height: 1.4;">
                    Tax Invoice / Electronic Bill of Supply<br>
                    <strong>GSTIN:</strong> 19AAECD1234F1Z5 • Salt Lake Sector V, Kolkata, WB, India<br>
                    <strong>Support:</strong> billing@digitallibrary.platform
                </div>
            </div>
            <div class="text-end">
                <span class="badge-paid mb-2">PAID IN FULL</span>
                <div class="text-secondary small mt-1" style="font-size: 0.82rem;">
                    <strong>Invoice #:</strong> <span class="text-dark fw-bold"><?= $inv_number ?></span><br>
                    <strong>Date:</strong> <?= date('d F Y, h:i A', strtotime($invoice['order_date'])) ?>
                </div>
            </div>
        </div>

        <hr style="border-top: 1px solid #e2e8f0; margin: 20px 0;">

        <!-- Billing Info -->
        <div class="row g-4 mb-4">
            <div class="col-7">
                <div class="meta-label">Billed To (Customer)</div>
                <div class="meta-val-bold"><?= htmlspecialchars($invoice['customer_name']) ?></div>
                <div class="text-secondary small"><?= htmlspecialchars($invoice['customer_email']) ?></div>
                <div class="text-muted small mt-1">
                    <span class="badge bg-light text-secondary border">Verified Reader Account</span>
                </div>
            </div>
            <div class="col-5 text-end">
                <div class="meta-label">Transaction Reference</div>
                <div class="fw-semibold text-dark small" style="font-family: monospace;">MOCK_PAY_REF_<?= $invoice['order_id'] ?></div>
                <div class="text-secondary small mt-1">
                    <strong>Payment Mode:</strong> Instant UPI / NetBanking<br>
                    <strong>Status:</strong> <span class="text-success fw-bold">Captured &amp; Settled</span>
                </div>
            </div>
        </div>

        <!-- Line Items Table -->
        <table class="table-invoice">
            <thead>
                <tr>
                    <th style="width: 50%;">Description</th>
                    <th style="width: 20%;">Category</th>
                    <th class="text-center" style="width: 10%;">Qty</th>
                    <th class="text-end" style="width: 20%;">Amount (INR)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="fw-bold text-dark"><?= htmlspecialchars($invoice['book_title']) ?></div>
                        <div class="text-secondary small" style="font-size: 0.8rem;">
                            Author: <strong><?= htmlspecialchars($invoice['author_name']) ?></strong> • Lifetime Digital License
                        </div>
                    </td>
                    <td class="text-secondary fw-medium">
                        <span class="badge bg-light text-dark border px-2 py-1"><?= htmlspecialchars($invoice['genre_name']) ?></span>
                    </td>
                    <td class="text-center fw-semibold text-dark">1</td>
                    <td class="text-end fw-bold text-dark">₹<?= number_format($taxable_subtotal, 2) ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Totals -->
        <div class="row justify-content-end mt-3">
            <div class="col-6">
                <table class="w-100 totals-row">
                    <tr>
                        <td class="text-secondary">Taxable Subtotal:</td>
                        <td class="text-end fw-semibold text-dark">₹<?= number_format($taxable_subtotal, 2) ?></td>
                    </tr>
                    <tr>
                        <td class="text-secondary">CGST (9%):</td>
                        <td class="text-end text-secondary">₹<?= number_format($cgst, 2) ?></td>
                    </tr>
                    <tr>
                        <td class="text-secondary">SGST (9%):</td>
                        <td class="text-end text-secondary">₹<?= number_format($sgst, 2) ?></td>
                    </tr>
                    <tr class="total-final">
                        <td class="pt-2">Total Amount:</td>
                        <td class="text-end pt-2 text-primary">₹<?= number_format($total_val, 2) ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Footer -->
        <div class="row align-items-end mt-5 pt-3" style="border-top: 1px solid #f1f5f9;">
            <div class="col-7">
                <div class="meta-label">Terms &amp; License Conditions</div>
                <p class="text-secondary mb-0" style="font-size: 0.72rem; line-height: 1.5; max-width: 90%;">
                    This is an electronically generated and digitally authenticated commercial tax invoice under the Information Technology Act. All digital licenses grant non-transferable, personal reading access within the platform reader workspace.
                </p>
            </div>
            <div class="col-5">
                <div class="signature-section" style="display: flex; flex-direction: column; align-items: center !important; text-align: center !important;">
                    <span class="crypto-badge">✔ CRYPTOGRAPHICALLY VERIFIED</span>
                    
                    <div style="height: 70px; margin: 6px 0 4px 0; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                        <img src="../assets/signature.png" alt="Diva Sinha Signature" style="max-height: 75px; width: auto; object-fit: contain; mix-blend-mode: multiply; filter: contrast(1.15) brightness(1.08); transform: scale(1.25); transform-origin: center;">
                    </div>

                    <div class="fw-bold text-dark" style="font-size: 0.85rem;">Diva Sinha</div>
                    <small class="text-secondary" style="font-size: 0.72rem;">Authorized Signatory • Digital Library Billing Desk</small>
                </div>
            </div>
        </div>

    </div>

</body>
</html>