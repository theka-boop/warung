<?php
require '../config.php';
require_once __DIR__ . '/../includes/pakasir.php';
require_once __DIR__ . '/../includes/order_service.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php?return=' . urlencode('customer/checkout_success.php'));
    exit;
}

ensure_orders_payment_schema($pdo);

$externalId = $_GET['order_id'] ?? '';
$dbOrderId = pakasir_parse_db_order_id($externalId);

if (!$dbOrderId && isset($_GET['id'])) {
    $dbOrderId = (int) $_GET['id'];
    $externalId = pakasir_external_order_id($dbOrderId);
}

if (!$dbOrderId) {
    header('Location: katalog.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->execute([$dbOrderId, $_SESSION['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: katalog.php');
    exit;
}

// Sinkronkan status hanya jika API Pakasir mengonfirmasi completed (bukan dari URL/redirect saja)
if (
    ($order['metode_pembayaran'] ?? '') === 'qris'
    && ($order['payment_status'] ?? '') !== 'paid'
    && pakasir_verify_payment_completed($externalId, (int) $order['total_amount'])
) {
    try {
        complete_order_payment($pdo, $dbOrderId);
        $stmt->execute([$dbOrderId, $_SESSION['user_id']]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // tetap tampilkan halaman pending
    }
}

$isPaid = ($order['status'] === 'paid' || $order['payment_status'] === 'paid');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pembayaran</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php include 'header.php'; include 'sidebar.php'; ?>
    <style>
        .container { max-width: 600px; margin: 2rem auto; padding: 0 1rem; }
        .card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .icon { font-size: 4rem; margin-bottom: 1rem; }
        .success { color: #16a34a; }
        .pending { color: #d97706; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1.5rem;
            padding: 0.8rem 1.5rem;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <?php if ($isPaid): ?>
                <div class="icon success"><i class="fas fa-check-circle"></i></div>
                <h2>Pembayaran Berhasil</h2>
                <p>Order <strong>#<?= str_pad((string) $dbOrderId, 6, '0', STR_PAD_LEFT) ?></strong> telah dibayar.</p>
                <p>Total: <strong>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></strong></p>
                <p style="color:#64748b;">Admin akan memproses pesanan Anda segera.</p>
            <?php else: ?>
                <div class="icon pending"><i class="fas fa-clock"></i></div>
                <h2>Menunggu Pembayaran</h2>
                <p>Order <strong>#<?= str_pad((string) $dbOrderId, 6, '0', STR_PAD_LEFT) ?></strong></p>
                <p>Jika sudah bayar, halaman ini akan terupdate otomatis.</p>
                <meta http-equiv="refresh" content="5">
            <?php endif; ?>
            <div style="display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap;">
                <a href="orders.php" class="btn"><i class="fas fa-receipt"></i> Riwayat Pesanan</a>
                <a href="katalog.php" class="btn" style="background:#64748b;"><i class="fas fa-store"></i> Katalog</a>
            </div>
        </div>
    </div>
</body>
</html>
