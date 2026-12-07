<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Terima data JSON
$json = file_get_contents('php://input');
$data = json_decode($json, true);

try {
    $pdo->beginTransaction();

    // Insert ke tabel transactions
    $stmt = $pdo->prepare("INSERT INTO transactions (total_amount, price_type, created_at) VALUES (?, ?, NOW())");
    $stmt->execute([$data['total'], $data['priceType']]);
    $transactionId = $pdo->lastInsertId();

    // Insert items ke tabel transaction_items
    $stmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    
    foreach ($data['items'] as $item) {
        $price = $data['priceType'] === 'grosir' ? $item['harga_grosir'] : $item['harga_eceran'];
        $stmt->execute([$transactionId, $item['id'], $item['quantity'], $price]);

        // Update stok
        $updateStmt = $pdo->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
        $updateStmt->execute([$item['quantity'], $item['id']]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'transaction_id' => $transactionId]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} 