<?php
require_once 'config/database.php';

$payload = file_get_contents('php://input');
$data = json_decode($payload, true);

if ($data && isset($data['event']) && $data['event'] === 'payment.captured') {
    $payment_id = $data['payload']['payment']['entity']['id'] ?? '';
    $order_id = $data['payload']['payment']['entity']['order_id'] ?? '';

    if (!empty($order_id)) {
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET payment_status = 'completed', razorpay_payment_id = ? 
            WHERE razorpay_order_id = ?
        ");
        $stmt->execute([$payment_id, $order_id]);
    }
}
http_response_code(200);
echo json_encode(["status" => "success"]);