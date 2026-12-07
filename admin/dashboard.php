<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Mengambil total produk
$total_produk = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();

// Mengambil total nilai inventory (menggunakan harga_eceran sebagai patokan)
$total_nilai = $pdo->query("SELECT SUM(harga_eceran * stok) as total FROM products")->fetchColumn();
$total_nilai = $total_nilai ?? 0; // Jika null, set menjadi 0

// Mengambil produk dengan stok paling sedikit
$low_stock = $pdo->query("SELECT * FROM products WHERE stok <= 5 ORDER BY stok ASC LIMIT 5")->fetchAll();

// Mengambil produk terbaru
$new_products = $pdo->query("SELECT * FROM products ORDER BY id DESC LIMIT 5")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <link rel="alternate icon" href="../assets/favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php include 'header.php'; ?>
    <style>

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: #2563eb;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: #1e293b;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #64748b;
            font-size: 0.9rem;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 768px) {
            .menu-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .menu-grid {
                grid-template-columns: 1fr;
            }
        }

        .menu-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            text-decoration: none;
            color: #1e293b;
            transition: all 0.3s;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
            position: relative;
        }

        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.15);
        }

        .menu-icon {
            font-size: 2.5rem;
            color: #2563eb;
        }

        .menu-label {
            font-weight: 500;
            font-size: 1.1rem;
        }

        .data-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #1e293b;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background-color: #f8fafc;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #64748b;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }

        tr:hover {
            background-color: #f8fafc;
        }

    </style>
</head>
<body>
    <div class="container">
        <div class="stats-container">
            <div class="stat-card">
                <i class="fas fa-box stat-icon"></i>
                <div class="stat-value"><?= $total_produk ?></div>
                <div class="stat-label">Total Produk</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-money-bill-wave stat-icon"></i>
                <div class="stat-value">Rp <?= number_format($total_nilai, 0, ',', '.') ?></div>
                <div class="stat-label">Total Nilai Inventory</div>
            </div>
        </div>

        <div class="menu-grid">
            <a href="kasir.php" class="menu-card">
                <i class="fas fa-cash-register menu-icon"></i>
                <span class="menu-label">Kasir</span>
            </a>
            <a href="produk_list.php" class="menu-card">
                <i class="fas fa-boxes menu-icon"></i>
                <span class="menu-label">Kelola Produk</span>
            </a>
            <a href="customer_list.php" class="menu-card">
                <i class="fas fa-users menu-icon"></i>
                <span class="menu-label">Kelola Customer</span>
            </a>
            <a href="orders.php" class="menu-card">
                <i class="fas fa-shopping-bag menu-icon"></i>
                <span class="menu-label">Pesanan Masuk</span>
                <span id="pendingOrdersBadge" style="position: absolute; top: 0.5rem; right: 0.5rem; background: #ef4444; color: white; padding: 0.2rem 0.5rem; border-radius: 12px; font-size: 0.75rem; display: none;">0</span>
            </a>
            <a href="transaction_history.php" class="menu-card">
                <i class="fas fa-history menu-icon"></i>
                <span class="menu-label">Riwayat Transaksi</span>
            </a>
            <a href="sales_report.php" class="menu-card">
                <i class="fas fa-chart-line menu-icon"></i>
                <span class="menu-label">Laporan Penjualan</span>
            </a>
            <a href="waf_monitor.php" class="menu-card">
                <i class="fas fa-shield-alt menu-icon" style="color: #ef4444;"></i>
                <span class="menu-label">Monitoring WAF</span>
            </a>
        </div>

        <div class="data-section">
            <div class="section-header">
                <div class="section-title">
                    <i class="fas fa-exclamation-triangle"></i> Stok Menipis
                </div>
            </div>
            <div class="table-container">
                <table>
                    <tr>
                        <th>Produk</th>
                        <th>Stok</th>
                        <th>Harga Grosir</th>
                        <th>Harga Eceran</th>
                    </tr>
                    <?php foreach ($low_stock as $product): ?>
                    <tr>
                        <td><?= htmlspecialchars($product['nama']) ?></td>
                        <td><?= $product['stok'] ?></td>
                        <td>Rp <?= number_format($product['harga_grosir'] ?? 0, 0, ',', '.') ?></td>
                        <td>Rp <?= number_format($product['harga_eceran'] ?? 0, 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>

        <div class="data-section">
            <div class="section-header">
                <div class="section-title">
                    <i class="fas fa-star"></i> Produk Terbaru
                </div>
            </div>
            <div class="table-container">
                <table>
                    <tr>
                        <th>Produk</th>
                        <th>Stok</th>
                        <th>Harga Grosir</th>
                        <th>Harga Eceran</th>
                    </tr>
                    <?php foreach ($new_products as $product): ?>
                    <tr>
                        <td><?= htmlspecialchars($product['nama']) ?></td>
                        <td><?= $product['stok'] ?></td>
                        <td>Rp <?= number_format($product['harga_grosir'] ?? 0, 0, ',', '.') ?></td>
                        <td>Rp <?= number_format($product['harga_eceran'] ?? 0, 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
    </div>
    <script>
        // Auto-refresh data setiap 5 detik
        function updateDashboardData() {
            fetch('api/get_data.php?type=dashboard_stats')
                .then(response => response.json())
                .then(data => {
                    if (!data.error) {
                        // Update total produk
                        const statValues = document.querySelectorAll('.stat-value');
                        if (statValues.length > 0) {
                            statValues[0].textContent = data.total_produk;
                        }
                        
                        // Update total nilai inventory
                        if (statValues.length > 1) {
                            statValues[1].textContent = 'Rp ' + data.total_nilai.toLocaleString('id-ID');
                        }
                        
                        // Update pending orders badge
                        const badge = document.getElementById('pendingOrdersBadge');
                        if (data.pending_count > 0) {
                            badge.textContent = data.pending_count;
                            badge.style.display = 'block';
                        } else {
                            badge.style.display = 'none';
                        }
                    }
                })
                .catch(error => console.error('Error updating dashboard:', error));
        }
        
        // Update setiap 5 detik
        setInterval(updateDashboardData, 5000);
        
        // Update pertama kali setelah 1 detik
        setTimeout(updateDashboardData, 1000);
    </script>
</body>
</html>