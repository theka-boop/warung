<?php
require '../config.php';
require_once __DIR__ . '/../includes/order_service.php';
require_once __DIR__ . '/../includes/pakasir.php';

ensure_orders_payment_schema($pdo);

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php?return=' . urlencode('customer/orders.php'));
    exit;
}

$order_id = (int) ($_GET['id'] ?? 0);
if (!$order_id) {
    header('Location: orders.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: orders.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statusClass = 'status-' . preg_replace('/[^a-z]/', '', $order['status']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?></title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php include 'header.php'; include 'sidebar.php'; ?>
    <style>
        .container { max-width: 700px; margin: 2rem auto; padding: 0 1rem; }
        .header {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 1.5rem 2rem;
            border-radius: 15px;
            margin-bottom: 1.5rem;
        }
        .header h2 { margin: 0; font-size: 1.5rem; }
        .card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.65rem 0;
            border-bottom: 1px solid #e2e8f0;
            gap: 1rem;
        }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: #64748b; }
        .order-status {
            padding: 0.35rem 0.85rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
        }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-confirmed { background: #dbeafe; color: #1e40af; }
        .status-paid { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .item-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            padding-top: 1rem;
            margin-top: 0.5rem;
            border-top: 2px solid #e2e8f0;
            font-weight: 700;
            font-size: 1.1rem;
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.65rem 1.2rem;
            background: #64748b;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin-top: 0.5rem;
        }
        .btn-pay {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.65rem 1.2rem;
            background: #059669;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin-top: 0.5rem;
            margin-right: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-file-invoice"></i> Detail Pesanan</h2>
            <p style="margin:0.35rem 0 0;opacity:0.9;">#<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?></p>
        </div>

        <div class="card">
            <h3 style="margin-top:0;">Informasi Pesanan</h3>
            <div class="info-row">
                <span class="info-label">Status</span>
                <span class="order-status <?= $statusClass ?>"><?= order_status_label($order['status']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Tanggal</span>
                <span><?= date('d F Y, H:i', strtotime($order['created_at'])) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Pengiriman</span>
                <span><?= $order['metode_pengiriman'] === 'antar' ? 'Antar ke alamat' : 'Ambil di tempat' ?></span>
            </div>
            <?php if ($order['metode_pengiriman'] === 'antar' && !empty($order['alamat_tujuan'])): ?>
            <div class="info-row">
                <span class="info-label">Alamat</span>
                <span style="text-align:right;max-width:60%;"><?= nl2br(htmlspecialchars($order['alamat_tujuan'])) ?></span>
            </div>
            <?php endif; ?>
            <div class="info-row">
                <span class="info-label">Pembayaran</span>
                <span><?= order_payment_label($order['metode_pembayaran'] ?? 'cod') ?></span>
            </div>
            <?php if (!empty($order['pakasir_order_id'])): ?>
            <div class="info-row">
                <span class="info-label">ID Pembayaran</span>
                <span style="font-family:monospace;font-size:0.85rem;"><?= htmlspecialchars($order['pakasir_order_id']) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3 style="margin-top:0;">Daftar Produk</h3>
            <?php foreach ($order_items as $item): ?>
                <div class="item-row">
                    <div>
                        <strong><?= htmlspecialchars($item['product_name']) ?></strong><br>
                        <small style="color:#64748b;"><?= (int) $item['quantity'] ?> × Rp <?= number_format($item['price'], 0, ',', '.') ?></small>
                    </div>
                    <span>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></span>
                </div>
            <?php endforeach; ?>
            <div class="total-row">
                <span>Total</span>
                <span>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
            </div>
        </div>

        <?php
        $showPay = ($order['metode_pembayaran'] ?? '') === 'qris'
            && $order['status'] === 'pending'
            && ($order['payment_status'] ?? 'pending') !== 'paid'
            && !empty($order['pakasir_order_id']);
        if ($showPay && pakasir_is_configured()):
            $payUrl = pakasir_build_pay_url($order['pakasir_order_id'], (int) $order['total_amount'], [
                'redirect' => rtrim($app_base_url, '/') . '/customer/checkout_success.php?order_id=' . urlencode($order['pakasir_order_id']),
                'qris_only' => true,
            ]);
        ?>
            <a href="<?= htmlspecialchars($payUrl) ?>" class="btn-pay"><i class="fas fa-qrcode"></i> Bayar Sekarang</a>
        <?php endif; ?>

        <a href="orders.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Riwayat</a>
    </div>
</body>
</html>
