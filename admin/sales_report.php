<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$price_type = isset($_GET['price_type']) ? $_GET['price_type'] : '';

// Query dasar
$query = "SELECT 
            p.nama as product_name,
            SUM(ti.quantity) as total_quantity,
            SUM(ti.quantity * ti.price) as total_sales,
            t.price_type
          FROM transactions t
          JOIN transaction_items ti ON t.id = ti.transaction_id
          JOIN products p ON ti.product_id = p.id
          WHERE DATE(t.created_at) BETWEEN ? AND ?";

$params = [$start_date, $end_date];

if ($price_type) {
    $query .= " AND t.price_type = ?";
    $params[] = $price_type;
}

$query .= " GROUP BY p.id, t.price_type ORDER BY total_sales DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$sales = $stmt->fetchAll();

// Hitung total
$total_revenue = array_sum(array_column($sales, 'total_sales'));
?>

<!DOCTYPE html>
<html>
<head>
    <title>Laporan Penjualan</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .header-sales {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header-title {
            font-size: 1.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-back {
            background: rgba(255, 255, 255, 0.2);
            color: white !important;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .btn-back:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .btn-back i {
            font-size: 1rem;
            color: white !important;
        }

        .filter-container {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .filter-form {
            display: flex;
            align-items: flex-end;
            gap: 1rem;
        }

        .input-group {
            flex: 1;
        }

        .input-group label {
            display: block;
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: #1e293b;
        }

        .input-group input,
        .input-group select {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .btn-filter {
            background: #2563eb;
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
            height: fit-content;
        }

        .btn-filter:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }

        .summary-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .summary-title {
            color: #64748b;
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }

        .summary-amount {
            font-size: 2rem;
            font-weight: 600;
            color: #2563eb;
        }

        .sales-table {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8fafc;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #1e293b;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            color: #475569;
        }

        tr:hover {
            background: #f8fafc;
        }

        .price-type {
            text-transform: capitalize;
            padding: 0.3rem 0.8rem;
            border-radius: 999px;
            font-size: 0.85rem;
            background: #e2e8f0;
            display: inline-block;
        }

        .price-type.grosir {
            background: #dbeafe;
            color: #1e40af;
        }

        .price-type.eceran {
            background: #dcfce7;
            color: #166534;
        }

        @media (max-width: 768px) {
            .header-sales {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .btn-back {
                width: fit-content;
                margin: 0 auto;
            }

            .filter-form {
                flex-direction: column;
            }
            
            .input-group {
                width: 100%;
            }

            .btn-filter {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-sales">
            <div class="header-title">
                <i class="fas fa-chart-line"></i>
                Laporan Penjualan
            </div>
            <a href="dashboard.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Dashboard
            </a>
        </div>

        <div class="filter-container">
            <form method="GET" class="filter-form">
                <div class="input-group">
                    <label>Dari Tanggal:</label>
                    <input type="date" name="start_date" value="<?= $start_date ?>">
                </div>
                
                <div class="input-group">
                    <label>Sampai Tanggal:</label>
                    <input type="date" name="end_date" value="<?= $end_date ?>">
                </div>
                
                <div class="input-group">
                    <label>Tipe Harga:</label>
                    <select name="price_type">
                        <option value="">Semua</option>
                        <option value="grosir" <?= $price_type == 'grosir' ? 'selected' : '' ?>>Grosir</option>
                        <option value="eceran" <?= $price_type == 'eceran' ? 'selected' : '' ?>>Eceran</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-filter">
                    <i class="fas fa-filter"></i>
                    Filter
                </button>
            </form>
        </div>

        <div class="summary-card">
            <div class="summary-title">Total Pendapatan</div>
            <div class="summary-amount">
                Rp <?= number_format($total_revenue, 0, ',', '.') ?>
            </div>
        </div>

        <div class="sales-table">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Produk</th>
                        <th>Tipe Harga</th>
                        <th>Jumlah Terjual</th>
                        <th>Total Penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sales as $index => $sale): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($sale['product_name']) ?></td>
                        <td>
                            <span class="price-type <?= $sale['price_type'] ?>">
                                <?= ucfirst($sale['price_type']) ?>
                            </span>
                        </td>
                        <td><?= $sale['total_quantity'] ?></td>
                        <td class="amount">
                            Rp <?= number_format($sale['total_sales'], 0, ',', '.') ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($sales)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 2rem;">
                            Tidak ada data penjualan dalam periode ini
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html> 