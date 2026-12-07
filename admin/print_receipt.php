<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$transaction_id = $_GET['id'] ?? 0;

// Ambil data transaksi
$stmt = $pdo->prepare("
    SELECT t.*, ti.quantity, ti.price, p.nama as product_name
    FROM transactions t
    JOIN transaction_items ti ON t.id = ti.transaction_id
    JOIN products p ON ti.product_id = p.id
    WHERE t.id = ?
");
$stmt->execute([$transaction_id]);
$items = $stmt->fetchAll();

if (empty($items)) {
    die('Transaksi tidak ditemukan');
}

// Ambil nama kasir dari session, jika tidak ada gunakan 'Admin'
$kasir = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Admin';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Struk Pembelian #<?= $transaction_id ?></title>
    <style>
        @page {
            margin: 0;
        }
        body {
            font-family: 'Courier New', monospace;
            width: 80mm;
            margin: 0 auto;
            padding: 3mm;
            font-size: 12px;
        }
        .header {
            text-align: center;
            margin-bottom: 3mm;
        }
        .store-name {
            font-size: 14px;
            font-weight: bold;
        }
        .divider {
            border-top: 1px dashed #000;
            margin: 2mm 0;
        }
        .item {
            margin: 2mm 0;
        }
        .item-detail {
            display: flex;
            justify-content: space-between;
        }
        .total {
            font-weight: bold;
            margin-top: 2mm;
        }
        .footer {
            text-align: center;
            margin-top: 3mm;
            font-size: 10px;
        }
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="store-name"><?= htmlspecialchars($store_name ?? 'Warung Demo') ?></div>
        <?php if (!empty($store_address)): ?>
            <div><?= htmlspecialchars($store_address) ?></div>
        <?php endif; ?>
        <?php if (!empty($store_phone)): ?>
            <div>Telp: <?= htmlspecialchars($store_phone) ?></div>
        <?php endif; ?>
    </div>

    <div class="divider"></div>

    <div>
        No: #<?= $transaction_id ?><br>
        Kasir: <?= htmlspecialchars($kasir) ?><br>
        Tgl: <?= date('d/m/Y H:i', strtotime($items[0]['created_at'])) ?><br>
        Tipe: <?= ucfirst($items[0]['price_type']) ?>
    </div>

    <div class="divider"></div>

    <?php foreach ($items as $item): ?>
    <div class="item">
        <div><?= htmlspecialchars($item['product_name']) ?></div>
        <div class="item-detail">
            <span><?= $item['quantity'] ?> x <?= number_format($item['price'], 0, ',', '.') ?></span>
            <span><?= number_format($item['quantity'] * $item['price'], 0, ',', '.') ?></span>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="divider"></div>

    <div class="total">
        <div class="item-detail">
            <span>TOTAL:</span>
            <span>Rp <?= number_format($items[0]['total_amount'], 0, ',', '.') ?></span>
        </div>
    </div>

    <div class="divider"></div>

    <div class="footer">
        Terima Kasih Atas Kunjungan Anda, semoga sehat selalu
    </div>

    <div class="no-print" style="margin-top: 20px; text-align: center;">
        <button onclick="window.print()">Cetak Struk</button>
        <button onclick="window.close()">Tutup</button>
    </div>

    <script>
        // Otomatis print saat halaman dimuat
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html> 