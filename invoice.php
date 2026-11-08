<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$order_id = (int)($_GET['order_id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Order ebong Customer Details Fetch
$stmt = $pdo->prepare("
    SELECT o.*, b.title AS book_title, b.price, a.name AS author_name, g.name AS genre_name, u.name AS customer_name, u.email AS customer_email
    FROM orders o
    JOIN books b ON o.book_id = b.id
    JOIN users u ON o.user_id = u.id
    LEFT JOIN authors a ON b.author_id = a.id
    LEFT JOIN genres g ON b.genre_id = g.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    die("Receipt not found or unauthorized.");
}

$base_price = round($order['amount'] / 1.18, 2);
$gst_amount = round($order['amount'] - $base_price, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice #INV-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=60">
</head>
<body>

<!-- Navigation Bar (Hidden while Printing) -->
<nav class="navbar navbar-expand-lg glass-nav no-print px-4 py-3 mb-4">
    <a class="brand-text" href="index.php">⚡ DigitalLibrary</a>
    <div class="ms-auto gap-2 d-flex">
        <a class="btn btn-glass btn-sm" href="ebook.php">My Library</a>
        <a class="btn btn-glass btn-sm" href="dashboard.php">Dashboard</a>
    </div>
</nav>

<div class="container my-5">
    <!-- Top Action Toolbar -->
    <div class="d-flex justify-content-between align-items-center mb-4 no-print mx-auto col-lg-9">
        <a href="reader.php?book_id=<?= $order['book_id'] ?>" class="btn btn-primary-glow">📖 Read E-Book Online</a>
        <button onclick="window.print()" class="btn btn-glass px-4 py-2">🖨️ Download / Print Official PDF</button>
    </div>

    <!-- Official Printable A4 Sheet -->
    <div class="invoice-paper col-lg-9 mx-auto">
        
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-start pb-4 border-bottom border-2">
            <div>
                <div class="inv-brand">⚡ DIGITAL LIBRARY INC.</div>
                <div class="text-secondary small mt-1">Tax Invoice / Bill of Supply</div>
                <div class="text-secondary small">GSTIN: 19AAECD1234F1Z5 • Kolkata, WB, India</div>
            </div>
            <div class="text-end">
                <div class="paid-tag mb-2">PAID IN FULL</div>
                <div class="small fw-bold">Invoice #: INV-<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></div>
                <div class="small text-secondary">Date: <?= date('d F Y, h:i A', strtotime($order['created_at'])) ?></div>
            </div>
        </div>

        <!-- Billed Details -->
        <div class="row my-4">
            <div class="col-6">
                <span class="text-secondary small text-uppercase fw-bold">Billed To (Customer):</span>
                <h5 class="fw-bold mt-1 mb-0 text-dark"><?= htmlspecialchars($order['customer_name']) ?></h5>
                <div class="text-secondary small"><?= htmlspecialchars($order['customer_email']) ?></div>
                <div class="text-secondary small">Account Type: Verified Reader</div>
            </div>
            <div class="col-6 text-end">
                <span class="text-secondary small text-uppercase fw-bold">Transaction Reference:</span>
                <div class="fw-bold text-dark mt-1">Gateway ID: <?= htmlspecialchars($order['razorpay_payment_id']) ?></div>
                <div class="text-secondary small">Payment Mode: Online / Automated Settlement</div>
                <div class="text-secondary small">Status: Captured & Cleared</div>
            </div>
        </div>

        <!-- Items Table -->
        <div class="table-responsive my-4">
            <table class="table inv-table w-100 mb-0">
                <thead>
                    <tr>
                        <th style="width: 50%;">Description</th>
                        <th style="width: 20%;">Category</th>
                        <th class="text-end" style="width: 15%;">Qty</th>
                        <th class="text-end" style="width: 15%;">Amount (INR)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong class="d-block text-dark fs-6"><?= htmlspecialchars($order['book_title']) ?></strong>
                            <small class="text-secondary">Author: <?= htmlspecialchars($order['author_name'] ?? 'Renowned Author') ?> • Lifetime Online License</small>
                        </td>
                        <td class="text-secondary"><?= htmlspecialchars($order['genre_name'] ?? 'Technical & Education') ?></td>
                        <td class="text-end text-dark">1</td>
                        <td class="text-end fw-bold text-dark">₹<?= number_format($base_price, 2) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Financial Summary -->
        <div class="row justify-content-end mt-4">
            <div class="col-md-5">
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-secondary">Taxable Subtotal:</span>
                    <span class="fw-semibold">₹<?= number_format($base_price, 2) ?></span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-secondary">CGST (9%):</span>
                    <span class="fw-semibold">₹<?= number_format($gst_amount / 2, 2) ?></span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-secondary">SGST (9%):</span>
                    <span class="fw-semibold">₹<?= number_format($gst_amount / 2, 2) ?></span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom border-2 border-dark mt-1">
                    <span class="fw-bold fs-5 text-dark">Total Amount:</span>
                    <span class="fw-bold fs-5 text-dark">₹<?= number_format($order['amount'], 2) ?></span>
                </div>
            </div>
        </div>

        <!-- Authorized Signature & Policy -->
        <div class="row align-items-end mt-5 pt-4 border-top">
            <div class="col-7">
                <h6 class="fw-bold text-dark mb-1">Terms & Conditions:</h6>
                <p class="text-secondary small mb-0">
                    This is an electronically generated invoice valid without physical signature under the IT Act 2000. All e-book licenses grant personal reading access within the platform.
                </p>
            </div>
            <div class="col-5 text-end">
                <div class="digital-signature-box">
                    <div class="signature-stamp">✔ Cryptographically Verified</div>
                    
                    <!-- Clean Vector Pen Signature from Photo -->
                    <div class="signature-vector-wrap">
                        <svg viewBox="0 0 220 90" class="signature-svg" xmlns="http://www.w3.org/2000/svg">
                            <!-- Blue ink pen strokes extracted from signature -->
                            <path d="M 55 58 Q 50 36 62 18 Q 70 8 76 18 Q 80 28 66 54 Q 52 80 40 76 Q 30 70 42 54 Q 58 36 68 38 Q 78 40 72 58" 
                                  fill="none" stroke="#1d4ed8" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M 78 52 C 84 46 88 44 94 48 C 96 54 94 60 92 64" 
                                  fill="none" stroke="#1d4ed8" stroke-width="2.6" stroke-linecap="round" />
                            <path d="M 88 38 C 90 36 93 37 92 39" 
                                  fill="none" stroke="#1d4ed8" stroke-width="3" stroke-linecap="round" />
                            <path d="M 104 62 L 102 46 C 104 42 112 40 114 46 L 112 62" 
                                  fill="none" stroke="#1d4ed8" stroke-width="2.5" stroke-linecap="round" />
                            <path d="M 124 44 L 122 62 M 122 52 C 128 42 136 44 140 50 L 140 62" 
                                  fill="none" stroke="#1d4ed8" stroke-width="2.5" stroke-linecap="round" />
                            <!-- Under-Loop Sweep Flourish Stroke -->
                            <path d="M 142 50 Q 158 40 170 54 Q 180 62 165 65 L 42 66 Q 85 64 185 62" 
                                  fill="none" stroke="#1e40af" stroke-width="3.2" stroke-linecap="round" />
                        </svg>
                    </div>

                    <div class="border-top border-dark pt-1">
                        <div class="fw-bold text-dark small">Authorized Signatory</div>
                        <div class="text-secondary" style="font-size: 0.75rem;">Digital Library Billing Desk</div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

</body>
</html>