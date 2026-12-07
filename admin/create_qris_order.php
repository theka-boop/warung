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
    echo json_encode(['success' => false, 'message' => 'Pakasir belum dikonfigurasi. Isi pakasir_slug dan pakasir_api_key di config.php.']);
    exit;
}

// Pastikan skema tabel orders terupdate
ensure_orders_payment_schema($pdo);

// Ambil input JSON
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!isset($data['items']) || empty($data['items']) || !isset($data['total'])) {
    echo json_encode(['success' => false, 'message' => 'Data keranjang kosong atau tidak valid']);
    exit;
}

$priceType = $data['priceType'] ?? 'eceran';
$total = (int) $data['total'];

try {
    $pdo->beginTransaction();

    // Validasi stok produk terlebih dahulu
    foreach ($data['items'] as $item) {
        $stmt = $pdo->prepare("SELECT stok, nama FROM products WHERE id = ?");
        $stmt->execute([$item['id']]);
        $prod = $stmt->fetch();
        if (!$prod) {
            throw new Exception("Produk tidak ditemukan: " . $item['nama']);
        }
        if ($prod['stok'] < $item['quantity']) {
            throw new Exception("Stok produk '" . $prod['nama'] . "' tidak mencukupi (Stok saat ini: " . $prod['stok'] . ")");
        }
    }

    // Insert ke tabel orders
    $stmt = $pdo->prepare(
        'INSERT INTO orders (user_id, total_amount, metode_pengiriman, status, metode_pembayaran, payment_status, price_type)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $_SESSION['user_id'] ?? null,
        $total,
        'ambil',
        'pending',
        'qris',
        'pending',
        $priceType
    ]);
    $orderId = (int) $pdo->lastInsertId();
    $pakasir_order_id = pakasir_external_order_id($orderId);

    // Update pakasir_order_id
    $stmt = $pdo->prepare('UPDATE orders SET pakasir_order_id = ? WHERE id = ?');
    $stmt->execute([$pakasir_order_id, $orderId]);

    // Insert ke tabel order_items
    $stmt = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, quantity, price, subtotal)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    foreach ($data['items'] as $item) {
        $price = $priceType === 'grosir' ? $item['harga_grosir'] : $item['harga_eceran'];
        $subtotal = $price * $item['quantity'];
        $stmt->execute([
            $orderId,
            $item['id'],
            $item['nama'],
            $item['quantity'],
            $price,
            $subtotal
        ]);
    }

    $pdo->commit();

    // Buat URL pembayaran Pakasir
    $payUrl = pakasir_build_pay_url($pakasir_order_id, $total, [
        'qris_only' => true
    ]);

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'pakasir_order_id' => $pakasir_order_id,
        'pay_url' => $payUrl
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
