<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$order_id = $_GET['id'] ?? 0;
$action = $_GET['action'] ?? '';

if (!$order_id || !$action) {
    header('Location: orders.php');
    exit;
}

// Ambil data order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php?error=order_not_found');
    exit;
}

try {
    $pdo->beginTransaction();
    
    if ($action === 'confirm') {
        // Konfirmasi pesanan (ubah status menjadi confirmed)
        $stmt = $pdo->prepare("UPDATE orders SET status = 'confirmed', updated_at = NOW() WHERE id = ?");
        $result = $stmt->execute([$order_id]);
        
        if (!$result || $stmt->rowCount() === 0) {
            throw new Exception("Gagal mengupdate status pesanan");
        }
        
        $pdo->commit();
        
        header('Location: orders.php?status=confirmed&msg=confirmed');
        exit;
        
    } elseif ($action === 'paid') {
        // Konfirmasi pembayaran (ubah status menjadi paid dan masukkan ke transactions)
        
        // Update status order menjadi paid
        $stmt = $pdo->prepare("UPDATE orders SET status = 'paid', updated_at = NOW() WHERE id = ?");
        $result = $stmt->execute([$order_id]);
        
        if (!$result || $stmt->rowCount() === 0) {
            throw new Exception("Gagal mengupdate status pesanan");
        }
        
        // Ambil order items
        $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt->execute([$order_id]);
        $order_items = $stmt->fetchAll();
        
        // Insert ke transactions
        $stmt = $pdo->prepare("INSERT INTO transactions (total_amount, price_type, created_at) VALUES (?, 'eceran', NOW())");
        $stmt->execute([$order['total_amount']]);
        $transaction_id = $pdo->lastInsertId();
        
        // Insert transaction items
        $stmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($order_items as $item) {
            $stmt->execute([
                $transaction_id,
                $item['product_id'],
                $item['quantity'],
                $item['price']
            ]);
            
            // Update stok produk
            $stmt_update = $pdo->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
            $stmt_update->execute([$item['quantity'], $item['product_id']]);
        }
        
        $pdo->commit();
        
        header('Location: orders.php?status=paid&msg=paid');
        exit;
        
    } elseif ($action === 'cancel') {
        // Batalkan pesanan
        $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
        $result = $stmt->execute([$order_id]);
        
        if (!$result || $stmt->rowCount() === 0) {
            throw new Exception("Gagal membatalkan pesanan");
        }
        
        $pdo->commit();
        
        header('Location: orders.php?status=cancelled&msg=cancelled');
        exit;
    }
    
    // Fallback commit (seharusnya tidak sampai sini)
    if ($pdo->inTransaction()) {
        $pdo->commit();
    }
    
} catch(PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: orders.php?error=' . urlencode($e->getMessage()));
    exit;
}

header('Location: orders.php');
exit;
?>

