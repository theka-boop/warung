<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Filter tanggal
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-7 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

$query = "SELECT t.*, 
          COUNT(ti.id) as total_items,
          GROUP_CONCAT(CONCAT(p.nama, ' (', ti.quantity, ')') SEPARATOR ', ') as items
          FROM transactions t
          LEFT JOIN transaction_items ti ON t.id = ti.transaction_id
          LEFT JOIN products p ON ti.product_id = p.id
          WHERE DATE(t.created_at) BETWEEN ? AND ?
          GROUP BY t.id
          ORDER BY t.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute([$start_date, $end_date]);
$transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Riwayat Transaksi</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .header-history {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-title {
            font-size: 1.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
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
            align-items: center;
            gap: 1rem;
        }

        .date-group {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex: 1;
        }

        .input-group {
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .input-group label {
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: #1e293b;
        }

        .input-group input {
            padding: 0.8rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
            width: 100%;
        }

        .input-group input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .btn-filter {
            background: #2563eb;
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            height: fit-content;
            margin-top: 2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-filter:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }

        .transactions-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .table-responsive {
            overflow-x: auto;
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
            white-space: nowrap;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            color: #475569;
        }

        tr:hover {
            background: #f8fafc;
        }

        .btn-print {
            background: #2563eb;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .btn-print:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }

        .total-amount {
            font-weight: 600;
            color: #2563eb;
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

        .items-list {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        @media (max-width: 768px) {
            .filter-form {
                flex-direction: column;
            }
            
            .date-group {
                flex-direction: column;
                width: 100%;
            }

            .input-group {
                width: 100%;
            }

            .btn-filter {
                width: 100%;
                margin-top: 1rem;
            }
        }

        .header-history {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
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
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .btn-back i {
            font-size: 1rem;
        }

        @media (max-width: 768px) {
            .header-history {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .btn-back {
                width: fit-content;
                margin: 0 auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-history">
            <div class="header-title">
                <i class="fas fa-history"></i>
                Riwayat Transaksi
            </div>
            <a href="dashboard.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Dashboard
            </a>
        </div>

        <div class="filter-container">
            <form method="GET" class="filter-form">
                <div class="date-group">
                    <div class="input-group">
                        <label>Dari Tanggal:</label>
                        <input type="date" 
                               name="start_date" 
                               value="<?= $start_date ?>">
                    </div>
                    
                    <div class="input-group">
                        <label>Sampai Tanggal:</label>
                        <input type="date" 
                               name="end_date" 
                               value="<?= $end_date ?>">
                    </div>
                </div>
                
                <button type="submit" class="btn-filter">
                    <i class="fas fa-filter"></i>
                    Filter
                </button>
            </form>
        </div>

        <div class="transactions-card">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Items</th>
                            <th>Tipe Harga</th>
                            <th>Total</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $index => $trans): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($trans['created_at'])) ?></td>
                            <td class="items-list" title="<?= htmlspecialchars($trans['items']) ?>">
                                <?= htmlspecialchars($trans['items']) ?>
                            </td>
                            <td>
                                <span class="price-type <?= $trans['price_type'] ?>">
                                    <?= ucfirst($trans['price_type']) ?>
                                </span>
                            </td>
                            <td class="total-amount">
                                Rp <?= number_format($trans['total_amount'], 0, ',', '.') ?>
                            </td>
                            <td>
                                <a href="print_receipt.php?id=<?= $trans['id'] ?>" 
                                   class="btn-print" 
                                   target="_blank">
                                    <i class="fas fa-print"></i>
                                    Cetak
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2rem;">
                                Tidak ada transaksi dalam periode ini
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html> 