<?php
session_start();
require '../../config.php';

header('Content-Type: application/json');

$type = $_GET['type'] ?? '';

switch ($type) {
    case 'cart_count':
        $cart_count = 0;
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'customer' && isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                $cart_count += $item['quantity'];
            }
        }
        echo json_encode(['count' => $cart_count]);
        break;
    
    case 'products':
        $search_query = $_GET['search'] ?? '';
        $where_clause = "WHERE stok > 0";
        $params = [];
        
        if (!empty($search_query)) {
            $where_clause .= " AND (nama LIKE ? OR deskripsi LIKE ?)";
            $search_term = "%{$search_query}%";
            $params = [$search_term, $search_term];
        }
        
        $sql = "SELECT * FROM products {$where_clause} ORDER BY nama";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['products' => $products]);
        break;
    
    default:
        echo json_encode(['error' => 'Invalid type']);
        break;
}
?>




