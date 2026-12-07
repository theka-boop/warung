<?php
require '../config.php';
require_once __DIR__ . '/../includes/order_service.php';
require_once __DIR__ . '/../includes/pakasir.php';

ensure_orders_payment_schema($pdo);

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php?return=' . urlencode('customer/orders.php'));
    exit;
}

$status_filter = $_GET['status'] ?? 'all';
$userId = (int) $_SESSION['user_id'];

try {
    if ($status_filter === 'all') {
        $stmt = $pdo->prepare(
            'SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC'
        );
        $stmt->execute([$userId]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT * FROM orders WHERE user_id = ? AND status = ? ORDER BY created_at DESC'
        );
        $stmt->execute([$userId, $status_filter]);
    }
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
    $error_msg = $e->getMessage();
}

$cart_count = 0;
if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan</title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php include 'header.php'; include 'sidebar.php'; ?>
    <style>
        .container { max-width: 900px; margin: 2rem auto; padding: 0 1rem; }
        .header {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .header h2 { margin: 0; font-size: 1.8rem; }
        .filter-tabs { display: flex; gap: 0.5rem; margin-bottom: 1.5rem; flex-wrap: wrap; }
        .filter-tab {
            padding: 0.6rem 1.2rem;
            border: 2px solid #e2e8f0;
            background: white;
            border-radius: 8px;
            text-decoration: none;
            color: #64748b;
            font-weight: 500;
            font-size: 0.9rem;
        }
        .filter-tab:hover, .filter-tab.active {
            background: #2563eb;
            color: white;
            border-color: #2563eb;
        }
        .card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            flex-wrap: wrap;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
            margin-bottom: 1rem;
        }
        .order-id { font-size: 1.15rem; font-weight: 600; color: #1e293b; }
        .order-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            color: #64748b;
            font-size: 0.875rem;
            margin-top: 0.35rem;
        }
        .order-status {
            padding: 0.4rem 0.9rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
            white-space: nowrap;
        }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-confirmed { background: #dbeafe; color: #1e40af; }
        .status-paid { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.95rem;
        }
        .order-item:last-child { border-bottom: none; }
        .order-total {
            display: flex;
            justify-content: space-between;
            padding-top: 0.75rem;
            margin-top: 0.5rem;
            border-top: 2px solid #e2e8f0;
            font-weight: 600;
        }
        .btn-detail {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            margin-top: 1rem;
            padding: 0.55rem 1rem;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.9rem;
        }
        .btn-detail:hover { background: #1d4ed8; }
        .empty-state { text-align: center; padding: 3rem; color: #64748b; }
        .payment-badge {
            display: inline-block;
            background: #f1f5f9;
            color: #475569;
            padding: 0.2rem 0.6rem;
            border-radius: 6px;
            font-size: 0.8rem;
            margin-top: 0.25rem;
        }
        @media (max-width: 768px) {
            .container { margin: 1rem auto; }
            .header { padding: 1.25rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-receipt"></i> Riwayat Pesanan</h2>
            <p style="margin: 0.5rem 0 0; opacity: 0.9; font-size: 0.95rem;">Semua pesanan Anda di warung ini</p>
        </div>

        <div class="filter-tabs">
            <a href="orders.php?status=all" class="filter-tab <?= $status_filter === 'all' ? 'active' : '' ?>">Semua</a>
            <a href="orders.php?status=pending" class="filter-tab <?= $status_filter === 'pending' ? 'active' : '' ?>">Menunggu</a>
            <a href="orders.php?status=confirmed" class="filter-tab <?= $status_filter === 'confirmed' ? 'active' : '' ?>">Dikonfirmasi</a>
            <a href="orders.php?status=paid" class="filter-tab <?= $status_filter === 'paid' ? 'active' : '' ?>">Sudah Dibayar</a>
            <a href="orders.php?status=cancelled" class="filter-tab <?= $status_filter === 'cancelled' ? 'active' : '' ?>">Dibatalkan</a>
        </div>

        <?php if (isset($error_msg)): ?>
            <div class="card" style="color:#991b1b;background:#fee2e2;"><?= htmlspecialchars($error_msg) ?></div>
        <?php elseif (empty($orders)): ?>
            <div class="card empty-state">
                <i class="fas fa-shopping-bag" style="font-size:3rem;color:#cbd5e1;margin-bottom:1rem;"></i>
                <h3>Belum ada pesanan</h3>
                <p><?= $status_filter === 'all' ? 'Anda belum pernah memesan.' : 'Tidak ada pesanan dengan status ini.' ?></p>
                <a href="katalog.php" class="btn-detail" style="margin-top:1.5rem;"><i class="fas fa-store"></i> Belanja Sekarang</a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order):
                $stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
                $stmt->execute([$order['id']]);
                $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $statusClass = 'status-' . preg_replace('/[^a-z]/', '', $order['status']);
            ?>
            <div class="card">
                <div class="order-header">
                    <div>
                        <div class="order-id">Order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></div>
                        <div class="order-meta">
                            <span><i class="fas fa-calendar"></i> <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></span>
                            <span><i class="fas fa-truck"></i> <?= $order['metode_pengiriman'] === 'antar' ? 'Antar' : 'Ambil di tempat' ?></span>
                            <span class="payment-badge"><i class="fas fa-wallet"></i> <?= order_payment_label($order['metode_pembayaran'] ?? 'cod') ?></span>
                        </div>
                    </div>
                    <span class="order-status <?= $statusClass ?>">
                        <?= order_status_label($order['status']) ?>
                    </span>
                </div>

                <div class="order-items">
                    <?php foreach (array_slice($order_items, 0, 3) as $item): ?>
                        <div class="order-item">
                            <span><?= htmlspecialchars($item['product_name']) ?> × <?= (int) $item['quantity'] ?></span>
                            <span>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></span>
                        </div>
                    <?php endforeach; ?>
                    <?php if (count($order_items) > 3): ?>
                        <div class="order-item" style="color:#64748b;font-style:italic;">
                            <span>+<?= count($order_items) - 3 ?> produk lainnya</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="order-total">
                    <span>Total</span>
                    <span>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
                </div>

                <?php
                $showPayLink = ($order['metode_pembayaran'] ?? '') === 'qris'
                    && $order['status'] === 'pending'
                    && ($order['payment_status'] ?? 'pending') !== 'paid'
                    && !empty($order['pakasir_order_id'])
                    && pakasir_is_configured();
                if ($showPayLink):
                    $payUrl = pakasir_build_pay_url(
                        $order['pakasir_order_id'],
                        (int) $order['total_amount'],
                        [
                            'redirect' => rtrim($app_base_url, '/') . '/customer/checkout_success.php?order_id=' . urlencode($order['pakasir_order_id']),
                            'qris_only' => true,
                        ]
                    );
                ?>
                    <a href="<?= htmlspecialchars($payUrl) ?>" class="btn-detail" style="background:#059669;margin-right:0.5rem;">
                        <i class="fas fa-qrcode"></i> Lanjutkan Pembayaran
                    </a>
                <?php endif; ?>

                <a href="order_detail.php?id=<?= (int) $order['id'] ?>" class="btn-detail">
                    <i class="fas fa-eye"></i> Lihat Detail
                </a>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
