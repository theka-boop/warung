<?php
session_start();
require '../config.php';
require_once __DIR__ . '/../includes/pakasir.php';
require_once __DIR__ . '/../includes/order_service.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!pakasir_is_configured()) {
    echo json_encode(['success' => false, 'message' => 'Pakasir belum dikonfigurasi.']);
    exit;
}

$orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;

if (!$orderId) {
    echo json_encode(['success' => false, 'message' => 'ID pesanan tidak valid']);
    exit;
}

// Pastikan skema database dan kolom terupdate
ensure_orders_payment_schema($pdo);

// Ambil data order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Pesanan tidak ditemukan']);
    exit;
}

$externalId = $order['pakasir_order_id'];
$amount = (int) $order['total_amount'];

// Jika status lokal sudah 'paid', langsung ambil transaction_id
if ($order['status'] === 'paid' || $order['payment_status'] === 'paid') {
    $stmtTx = $pdo->prepare("SELECT id FROM transactions WHERE order_id = ?");
    $stmtTx->execute([$orderId]);
    $tx = $stmtTx->fetch(PDO::FETCH_ASSOC);
    $transactionId = $tx ? (int) $tx['id'] : null;

    echo json_encode([
        'success' => true,
        'message' => 'Pembayaran sudah lunas.',
        'transaction_id' => $transactionId
    ]);
    exit;
}

// Panggil API Pakasir untuk memverifikasi pembayaran
if (pakasir_verify_payment_completed($externalId, $amount)) {
    try {
        $transactionId = complete_order_payment($pdo, $orderId);
        
        echo json_encode([
            'success' => true,
            'message' => 'Pembayaran berhasil dikonfirmasi!',
            'transaction_id' => $transactionId
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Gagal memproses transaksi: ' . $e->getMessage()]);
        exit;
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Pembayaran belum terdeteksi. Silakan lakukan pembayaran terlebih dahulu.'
    ]);
    exit;
}
