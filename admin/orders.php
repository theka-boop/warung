<?php
session_start();
require '../config.php';
require_once __DIR__ . '/../includes/whatsapp.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Filter status
$status_filter = $_GET['status'] ?? 'all';

// Query orders dengan error handling
try {
    if ($status_filter === 'all') {
        $stmt = $pdo->query("SELECT o.*, u.username, cr.no_hp 
                             FROM orders o 
                             JOIN users u ON o.user_id = u.id 
                             LEFT JOIN customer_registrations cr ON u.id = cr.user_id 
                             ORDER BY o.created_at DESC");
    } else {
        $stmt = $pdo->prepare("SELECT o.*, u.username, cr.no_hp 
                               FROM orders o 
                               JOIN users u ON o.user_id = u.id 
                               LEFT JOIN customer_registrations cr ON u.id = cr.user_id 
                               WHERE o.status = ? 
                               ORDER BY o.created_at DESC");
        $stmt->execute([$status_filter]);
    }
    $orders = $stmt->fetchAll();
} catch(PDOException $e) {
    $orders = [];
    $error_msg = "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Masuk</title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <link rel="alternate icon" href="../assets/favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php include 'header.php'; ?>
    <style>
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .header {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header h2 {
            margin: 0;
            font-size: 1.8rem;
        }

        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 0.7rem 1.5rem;
            border: 2px solid #e2e8f0;
            background: white;
            border-radius: 8px;
            text-decoration: none;
            color: #64748b;
            font-weight: 500;
            transition: all 0.3s;
        }

        .filter-tab:hover {
            border-color: #2563eb;
            color: #2563eb;
        }

        .filter-tab.active {
            background: #2563eb;
            color: white;
            border-color: #2563eb;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
            margin-bottom: 1rem;
        }

        .order-info {
            flex: 1;
        }

        .order-id {
            font-size: 1.2rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 0.5rem;
        }

        .order-meta {
            display: flex;
            gap: 1.5rem;
            color: #64748b;
            font-size: 0.9rem;
        }

        .order-status {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-confirmed {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-paid {
            background: #d1fae5;
            color: #065f46;
        }

        .status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .order-details {
            margin-top: 1rem;
        }

        .order-items {
            margin-bottom: 1rem;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-total {
            display: flex;
            justify-content: space-between;
            padding-top: 1rem;
            border-top: 2px solid #e2e8f0;
            font-weight: 600;
            font-size: 1.1rem;
            color: #1e293b;
        }

        .order-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-success {
            background: #10b981;
            color: white;
        }

        .btn-success:hover {
            background: #059669;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .btn-secondary {
            background: #64748b;
            color: white;
        }

        .btn-secondary:hover {
            background: #475569;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .delivery-info {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
        }

        .delivery-info strong {
            display: block;
            margin-bottom: 0.5rem;
            color: #1e293b;
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 0.5rem;
                margin: 1rem auto;
            }

            .header {
                padding: 1.5rem 1rem;
                flex-direction: column;
                gap: 1rem;
            }

            .header h2 {
                font-size: 1.5rem;
            }

            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .order-meta {
                flex-direction: column;
                gap: 0.5rem;
            }

            .order-actions {
                width: 100%;
            }

            .btn {
                flex: 1;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header" style="background: linear-gradient(135deg, #2563eb, #1d4ed8); color: white; padding: 1.5rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); display: flex; justify-content: space-between; align-items: center;">
            <h2 style="margin: 0; font-size: 1.8rem;"><i class="fas fa-shopping-bag"></i> Pesanan Masuk</h2>
            <a href="dashboard.php" class="btn btn-secondary" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3);">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>


        <div class="filter-tabs">
            <a href="orders.php?status=all" class="filter-tab <?= $status_filter === 'all' ? 'active' : '' ?>">
                Semua
            </a>
            <a href="orders.php?status=pending" class="filter-tab <?= $status_filter === 'pending' ? 'active' : '' ?>">
                Pending
            </a>
            <a href="orders.php?status=confirmed" class="filter-tab <?= $status_filter === 'confirmed' ? 'active' : '' ?>">
                Dikonfirmasi
            </a>
            <a href="orders.php?status=paid" class="filter-tab <?= $status_filter === 'paid' ? 'active' : '' ?>">
                Sudah Dibayar
            </a>
        </div>

        <?php if (empty($orders)): ?>
            <div class="card">
                <div style="text-align: center; padding: 3rem; color: #64748b;">
                    <i class="fas fa-inbox" style="font-size: 4rem; margin-bottom: 1rem; color: #cbd5e1;"></i>
                    <h3>Tidak ada pesanan</h3>
                    <p>Belum ada pesanan dengan status ini</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <?php
                // Ambil order items
                $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
                $stmt->execute([$order['id']]);
                $order_items = $stmt->fetchAll();
                ?>
                <div class="card">
                    <div class="order-header">
                        <div class="order-info">
                            <div class="order-id">Order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></div>
                            <div class="order-meta">
                                <span><i class="fas fa-user"></i> <?= htmlspecialchars($order['username']) ?></span>
                                <span><i class="fas fa-calendar"></i> <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></span>
                                <span><i class="fas fa-truck"></i> <?= ucfirst($order['metode_pengiriman']) ?></span>
                                <?php if (!empty($order['no_hp'])): ?>
                                    <span><i class="fab fa-whatsapp"></i> <?= htmlspecialchars($order['no_hp']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <span class="order-status status-<?= $order['status'] ?>">
                                <?php
                                $status_text = [
                                    'pending' => 'Menunggu Konfirmasi',
                                    'confirmed' => 'Dikonfirmasi',
                                    'paid' => 'Sudah Dibayar',
                                    'cancelled' => 'Dibatalkan'
                                ];
                                echo $status_text[$order['status']] ?? ucfirst($order['status']);
                                ?>
                            </span>
                        </div>
                    </div>

                    <div class="order-details">
                        <div class="order-items">
                            <?php foreach ($order_items as $item): ?>
                                <div class="order-item">
                                    <span><?= htmlspecialchars($item['product_name']) ?> (<?= $item['quantity'] ?>x)</span>
                                    <span>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="order-total">
                            <span>Total:</span>
                            <span>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
                        </div>

                        <?php if ($order['metode_pengiriman'] === 'antar' && $order['alamat_tujuan']): ?>
                            <div class="delivery-info">
                                <strong><i class="fas fa-map-marker-alt"></i> Alamat Pengiriman:</strong>
                                <?= htmlspecialchars($order['alamat_tujuan']) ?>
                            </div>
                        <?php endif; ?>

                        <div class="order-actions">
                            <?php if ($order['status'] === 'pending'): ?>
                                <a href="order_confirm.php?id=<?= $order['id'] ?>&action=confirm" 
                                   class="btn btn-success"
                                   onclick="event.preventDefault(); Swal.fire({title: 'Konfirmasi Pesanan', text: 'Konfirmasi pesanan ini?', icon: 'question', showCancelButton: true, confirmButtonColor: '#10b981', cancelButtonColor: '#6b7280', confirmButtonText: 'Ya, Konfirmasi', cancelButtonText: 'Batal'}).then((result) => { if (result.isConfirmed) { window.location.href = this.href; } }); return false;">
                                    <i class="fas fa-check"></i> Konfirmasi Pesanan
                                </a>
                                <a href="order_confirm.php?id=<?= $order['id'] ?>&action=cancel" 
                                   class="btn btn-danger"
                                   onclick="event.preventDefault(); Swal.fire({title: 'Batalkan Pesanan', text: 'Batalkan pesanan ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#6b7280', confirmButtonText: 'Ya, Batalkan', cancelButtonText: 'Batal'}).then((result) => { if (result.isConfirmed) { window.location.href = this.href; } }); return false;">
                                    <i class="fas fa-times"></i> Batalkan
                                </a>
                            <?php elseif ($order['status'] === 'confirmed'): ?>
                                <a href="order_confirm.php?id=<?= $order['id'] ?>&action=paid" 
                                   class="btn btn-success"
                                   onclick="event.preventDefault(); Swal.fire({title: 'Konfirmasi Pembayaran', text: 'Konfirmasi pembayaran sudah diterima?', icon: 'question', showCancelButton: true, confirmButtonColor: '#10b981', cancelButtonColor: '#6b7280', confirmButtonText: 'Ya, Konfirmasi', cancelButtonText: 'Batal'}).then((result) => { if (result.isConfirmed) { window.location.href = this.href; } }); return false;">
                                    <i class="fas fa-money-bill-wave"></i> Konfirmasi Pembayaran
                                </a>
                                <a href="order_confirm.php?id=<?= $order['id'] ?>&action=cancel" 
                                   class="btn btn-danger"
                                   onclick="event.preventDefault(); Swal.fire({title: 'Batalkan Pesanan', text: 'Batalkan pesanan ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#6b7280', confirmButtonText: 'Ya, Batalkan', cancelButtonText: 'Batal'}).then((result) => { if (result.isConfirmed) { window.location.href = this.href; } }); return false;">
                                    <i class="fas fa-times"></i> Batalkan
                                </a>
                            <?php elseif ($order['status'] === 'paid'): ?>
                                <span class="btn btn-success" style="cursor: default;">
                                    <i class="fas fa-check-circle"></i> Sudah Dibayar
                                </span>
                            <?php endif; ?>
                            <?php
                            if (!empty($order['no_hp'])):
                                $orderIdLabel = str_pad($order['id'], 6, '0', STR_PAD_LEFT);
                                $waOrderMsg = "Halo {$order['username']}, terkait pesanan Order #{$orderIdLabel} di Warung. ";
                                if ($order['status'] === 'pending') {
                                    $waOrderMsg .= 'Mohon konfirmasi ketersediaan pesanan Anda. Terima kasih.';
                                } elseif ($order['status'] === 'confirmed') {
                                    $waOrderMsg .= 'Pesanan sudah dikonfirmasi. Silakan lanjutkan pembayaran jika belum. Terima kasih.';
                                } else {
                                    $waOrderMsg .= 'Ada informasi terkait pesanan Anda. Terima kasih.';
                                }
                                $waOrderUrl = whatsapp_chat_url($order['no_hp'], $waOrderMsg);
                                if ($waOrderUrl):
                            ?>
                            <a href="<?= htmlspecialchars($waOrderUrl) ?>" target="_blank" rel="noopener" class="btn" style="background:#25D366;color:#fff;">
                                <i class="fab fa-whatsapp"></i> Hubungi Pelanggan
                            </a>
                            <?php endif; endif; ?>
                            <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-primary">
                                <i class="fas fa-eye"></i> Detail
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <script>
        <?php if (isset($_GET['msg'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '<?php 
                    if ($_GET['msg'] === 'confirmed') {
                        echo 'Pesanan berhasil dikonfirmasi!';
                    } elseif ($_GET['msg'] === 'paid') {
                        echo 'Pembayaran dikonfirmasi! Data sudah masuk ke riwayat transaksi.';
                    } elseif ($_GET['msg'] === 'cancelled') {
                        echo 'Pesanan dibatalkan.';
                    }
                ?>',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                // Hapus parameter dari URL
                const url = new URL(window.location);
                url.searchParams.delete('msg');
                window.history.replaceState({}, document.title, url.pathname + url.search);
            });
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: '<?= htmlspecialchars($_GET['error'], ENT_QUOTES) ?>',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                // Hapus parameter dari URL
                const url = new URL(window.location);
                url.searchParams.delete('error');
                window.history.replaceState({}, document.title, url.pathname + url.search);
            });
        <?php endif; ?>
        
        // Auto-refresh orders list setiap 10 detik
        let isRefreshing = false;
        function refreshOrdersList() {
            if (isRefreshing) return;
            isRefreshing = true;
            
            const statusFilter = new URLSearchParams(window.location.search).get('status') || 'all';
            fetch(`api/get_data.php?type=orders_list&status=${statusFilter}`)
                .then(response => response.json())
                .then(data => {
                    if (!data.error && data.orders) {
                        // Hanya refresh jika ada perubahan jumlah orders
                        const currentCount = document.querySelectorAll('.card').length;
                        if (currentCount !== data.orders.length) {
                            // Reload halaman jika jumlah berbeda (ada order baru/dihapus)
                            location.reload();
                        }
                    }
                })
                .catch(error => console.error('Error refreshing orders:', error))
                .finally(() => {
                    isRefreshing = false;
                });
        }
        
        // Refresh setiap 10 detik
        setInterval(refreshOrdersList, 10000);
        
        // Refresh pertama kali setelah 3 detik
        setTimeout(refreshOrdersList, 3000);
    </script>
</body>
</html>

