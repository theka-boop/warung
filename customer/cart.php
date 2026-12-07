<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php?return=' . urlencode('customer/cart.php'));
    exit;
}

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Update quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $key => $quantity) {
        $quantity = max(1, intval($quantity));
        if (isset($_SESSION['cart'][$key])) {
            // Cek stok produk
            $stmt = $pdo->prepare("SELECT stok FROM products WHERE id = ?");
            $stmt->execute([$_SESSION['cart'][$key]['product_id']]);
            $product = $stmt->fetch();
            
            if ($product && $quantity <= $product['stok']) {
                $_SESSION['cart'][$key]['quantity'] = $quantity;
            }
        }
    }
    header('Location: cart.php');
    exit;
}

// Hitung total
$total = 0;
$total_items = 0;
foreach ($_SESSION['cart'] as $item) {
    $harga = $item['quantity'] >= 10 ? $item['harga_grosir'] : $item['harga_eceran'];
    $subtotal = $harga * $item['quantity'];
    $total += $subtotal;
    $total_items += $item['quantity'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja</title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <link rel="alternate icon" href="../assets/favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php include 'header.php'; ?>
    <?php 
    // Hitung cart count untuk sidebar
    $cart_count = 0;
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $cart_count += $item['quantity'];
        }
    }
    include 'sidebar.php'; 
    ?>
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

        .btn {
            padding: 0.7rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background: #2563eb;
        }

        .btn-success {
            background: #2563eb;
            color: white;
        }

        .btn-success:hover {
            background: #1d4ed8;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }

        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-info {
            flex: 1;
        }

        .item-name {
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 0.5rem;
        }

        .item-price {
            color: #64748b;
            font-size: 0.9rem;
        }

        .item-quantity {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .quantity-input {
            width: 60px;
            padding: 0.5rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            text-align: center;
        }

        .item-subtotal {
            font-weight: 600;
            color: #2563eb;
            min-width: 120px;
            text-align: right;
        }

        .cart-summary {
            background: #f8fafc;
            padding: 1.5rem;
            border-radius: 8px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .summary-total {
            font-size: 1.2rem;
            font-weight: 600;
            color: #1e293b;
            border-top: 2px solid #e2e8f0;
            padding-top: 1rem;
        }

        .empty-cart {
            text-align: center;
            padding: 3rem;
            color: #64748b;
        }

        .empty-cart i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #cbd5e1;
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
                align-items: flex-start;
            }

            .header h2 {
                font-size: 1.5rem;
            }

            .card {
                padding: 1rem;
            }

            .cart-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
                padding: 1rem 0;
            }

            .item-info {
                width: 100%;
            }

            .item-quantity {
                width: 100%;
                justify-content: space-between;
            }

            .quantity-input {
                width: 80px;
            }

            .item-subtotal {
                width: 100%;
                text-align: left;
                margin-top: 0.5rem;
            }

            .cart-summary {
                padding: 1rem;
            }

            .summary-row {
                font-size: 0.9rem;
            }

            .summary-total {
                font-size: 1.1rem;
            }

            .btn {
                padding: 0.8rem 1rem;
                font-size: 0.95rem;
                min-height: 48px; /* Minimum touch target size */
            }

            .quantity-input {
                min-height: 44px;
                font-size: 1rem;
            }
        }

        /* Touch-friendly untuk semua device */
        @media (hover: none) and (pointer: coarse) {
            .btn {
                padding: 1rem 1.5rem;
                min-height: 48px;
            }

            .quantity-input {
                min-height: 48px;
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-shopping-cart"></i> Keranjang Belanja</h2>
            <a href="katalog.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Lanjut Belanja
            </a>
        </div>

        <?php if (empty($_SESSION['cart'])): ?>
            <div class="card">
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Keranjang Anda Kosong</h3>
                    <p>Silakan pilih produk yang ingin Anda beli</p>
                    <a href="katalog.php" class="btn btn-primary" style="margin-top: 1rem;">
                        <i class="fas fa-store"></i> Lihat Katalog
                    </a>
                </div>
            </div>
        <?php else: ?>
            <form method="POST" action="">
                <?= csrf_field() ?>
                <div class="card">
                    <?php foreach ($_SESSION['cart'] as $key => $item): ?>
                        <div class="cart-item">
                            <div class="item-info">
                                <div class="item-name"><?= htmlspecialchars($item['nama']) ?></div>
                                <div class="item-price">
                                    <?php if ($item['quantity'] >= 10): ?>
                                        <span style="color: #10b981; font-weight: bold;">[Grosir]</span> Rp <?= number_format($item['harga_grosir'], 0, ',', '.') ?> / item
                                    <?php else: ?>
                                        Rp <?= number_format($item['harga_eceran'], 0, ',', '.') ?> / item
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="item-quantity">
                                <input type="number" 
                                       name="quantity[<?= $key ?>]" 
                                       value="<?= $item['quantity'] ?>" 
                                       min="1"
                                       class="quantity-input"
                                       required>
                            </div>
                            <div class="item-subtotal">
                                <?php 
                                $harga_aktif = $item['quantity'] >= 10 ? $item['harga_grosir'] : $item['harga_eceran'];
                                ?>
                                Rp <?= number_format($harga_aktif * $item['quantity'], 0, ',', '.') ?>
                            </div>
                            <a href="remove_from_cart.php?key=<?= $key ?>" 
                               class="btn btn-danger"
                               onclick="event.preventDefault(); Swal.fire({title: 'Hapus Item', text: 'Hapus item ini dari keranjang?', icon: 'question', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#6b7280', confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal'}).then((result) => { if (result.isConfirmed) { window.location.href = this.href; } }); return false;">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="card">
                    <div class="cart-summary">
                        <div class="summary-row">
                            <span>Total Item:</span>
                            <strong><?= $total_items ?> item</strong>
                        </div>
                        <div class="summary-row summary-total">
                            <span>Total Harga:</span>
                            <strong>Rp <?= number_format($total, 0, ',', '.') ?></strong>
                        </div>
                    </div>
                </div>

                <div class="card" style="display: flex; gap: 1rem; justify-content: space-between;">
                    <button type="submit" name="update_cart" class="btn btn-primary">
                        <i class="fas fa-sync"></i> Update Keranjang
                    </button>
                    <a href="checkout.php" class="btn btn-success">
                        <i class="fas fa-credit-card"></i> Checkout
                    </a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>

