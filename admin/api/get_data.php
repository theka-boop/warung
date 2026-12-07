<?php
session_start();
require '../../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$type = $_GET['type'] ?? '';

switch ($type) {
    case 'pending_orders':
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
            echo json_encode(['count' => (int)$count]);
        } catch(PDOException $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;
    
    case 'orders_list':
        $status_filter = $_GET['status'] ?? 'all';
        try {
            if ($status_filter === 'all') {
                $stmt = $pdo->query("SELECT o.*, u.username 
                                     FROM orders o 
                                     JOIN users u ON o.user_id = u.id 
                                     ORDER BY o.created_at DESC");
            } else {
                $stmt = $pdo->prepare("SELECT o.*, u.username 
                                       FROM orders o 
                                       JOIN users u ON o.user_id = u.id 
                                       WHERE o.status = ? 
                                       ORDER BY o.created_at DESC");
                $stmt->execute([$status_filter]);
            }
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Ambil order items untuk setiap order
            foreach ($orders as &$order) {
                $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
                $stmt->execute([$order['id']]);
                $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            
            echo json_encode(['orders' => $orders]);
        } catch(PDOException $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;
    
    case 'dashboard_stats':
        try {
            $total_produk = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
            $total_nilai = $pdo->query("SELECT SUM(harga_eceran * stok) as total FROM products")->fetchColumn();
            $total_nilai = $total_nilai ?? 0;
            $pending_count = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
            
            echo json_encode([
                'total_produk' => (int)$total_produk,
                'total_nilai' => (float)$total_nilai,
                'pending_count' => (int)$pending_count
            ]);
        } catch(PDOException $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;
    
    default:
        echo json_encode(['error' => 'Invalid type']);
        break;
}
?>




