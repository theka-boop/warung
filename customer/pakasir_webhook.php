<?php
/**
 * Webhook Pakasir (hardened)
 * URL di dashboard Pakasir:
 * {app_base_url}/customer/pakasir_webhook.php?key={pakasir_webhook_secret}
 */
require '../config.php';
require_once __DIR__ . '/../includes/pakasir.php';
require_once __DIR__ . '/../includes/order_service.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (!pakasir_webhook_is_authorized()) {
    pakasir_log_security('WEBHOOK_UNAUTHORIZED', ['uri' => $_SERVER['REQUEST_URI'] ?? '']);
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized webhook']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);

if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

$project = $payload['project'] ?? '';
$orderIdExternal = $payload['order_id'] ?? '';
$amount = (int) ($payload['amount'] ?? 0);
$status = $payload['status'] ?? '';

if (strcasecmp($project, $pakasir_slug) !== 0) {
    pakasir_log_security('WEBHOOK_BAD_PROJECT', $payload);
    http_response_code(403);
    echo json_encode(['error' => 'Invalid project']);
    exit;
}

$dbOrderId = pakasir_parse_db_order_id($orderIdExternal);
if (!$dbOrderId) {
    http_response_code(404);
    echo json_encode(['error' => 'Order not found']);
    exit;
}

ensure_orders_payment_schema($pdo);

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND pakasir_order_id = ?');
$stmt->execute([$dbOrderId, $orderIdExternal]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    pakasir_log_security('WEBHOOK_ORDER_MISMATCH', $payload);
    http_response_code(404);
    echo json_encode(['error' => 'Order mismatch']);
    exit;
}

if (($order['metode_pembayaran'] ?? '') !== 'qris') {
    pakasir_log_security('WEBHOOK_NOT_QRIS', ['order_id' => $dbOrderId]);
    http_response_code(400);
    echo json_encode(['error' => 'Not a QRIS order']);
    exit;
}

if ((int) $order['total_amount'] !== $amount) {
    pakasir_log_security('WEBHOOK_AMOUNT_MISMATCH', $payload);
    http_response_code(400);
    echo json_encode(['error' => 'Amount mismatch']);
    exit;
}

if ($status !== 'completed') {
    echo json_encode(['ok' => true, 'message' => 'Status ignored']);
    exit;
}

// Wajib konfirmasi ke API Pakasir (cegah webhook palsu)
if (!pakasir_verify_payment_completed($orderIdExternal, $amount)) {
    pakasir_log_security('WEBHOOK_VERIFY_FAILED', $payload);
    http_response_code(400);
    echo json_encode(['error' => 'Payment not verified with Pakasir API']);
    exit;
}

try {
    complete_order_payment($pdo, $dbOrderId);
    pakasir_log_security('WEBHOOK_PAYMENT_OK', ['order_id' => $dbOrderId]);
    echo json_encode(['ok' => true, 'order_id' => $dbOrderId]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
