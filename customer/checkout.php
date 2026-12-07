<?php
require '../config.php';
require_once __DIR__ . '/../includes/pakasir.php';
require_once __DIR__ . '/../includes/order_service.php';

ensure_orders_payment_schema($pdo);

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php?return=' . urlencode('customer/checkout.php'));
    exit;
}

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

// Ambil alamat customer dari database
$stmt = $pdo->prepare("SELECT cr.alamat FROM users u 
                       LEFT JOIN customer_registrations cr ON u.id = cr.user_id 
                       WHERE u.username = ?");
$stmt->execute([$_SESSION['user']]);
$user_data = $stmt->fetch();
$default_alamat = $user_data['alamat'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metode_pengiriman = $_POST['metode_pengiriman'] ?? 'ambil';
    $alamat_tujuan = trim($_POST['alamat_tujuan'] ?? '');
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? 'cod';

    if ($metode_pengiriman === 'antar' && empty($alamat_tujuan)) {
        $error = 'Alamat tujuan harus diisi untuk pengiriman!';
    } elseif ($metode_pembayaran === 'qris' && !pakasir_is_configured()) {
        $error = 'Pakasir belum dikonfigurasi. Isi pakasir_slug and pakasir_api_key di config.php.';
    } else {
        $subtotal_produk = 0;
        $total_items = 0;
        $items_detail = [];

        foreach ($_SESSION['cart'] as $item) {
            $harga = $item['quantity'] >= 10 ? $item['harga_grosir'] : $item['harga_eceran'];
            $subtotal = $harga * $item['quantity'];
            $subtotal_produk += $subtotal;
            $total_items += $item['quantity'];
            $items_detail[] = [
                'nama' => $item['nama'],
                'quantity' => $item['quantity'],
                'harga' => $harga,
                'subtotal' => $subtotal,
            ];
        }

        if ($metode_pengiriman === 'antar' && $subtotal_produk < 10000) {
            $error = 'Minimal pembelian untuk pengiriman (Antar) adalah Rp 10.000!';
        } else {
            $ongkir = ($metode_pengiriman === 'antar') ? 1000 : 0;
            $total = (int) round($subtotal_produk + $ongkir);

            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    'INSERT INTO orders (user_id, total_amount, metode_pengiriman, alamat_tujuan, status, metode_pembayaran, payment_status)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $_SESSION['user_id'],
                    $total,
                    $metode_pengiriman,
                    $metode_pengiriman === 'antar' ? $alamat_tujuan : null,
                    'pending',
                    $metode_pembayaran,
                    'pending',
                ]);
                $order_id = (int) $pdo->lastInsertId();
                $pakasir_order_id = pakasir_external_order_id($order_id);

                $stmt = $pdo->prepare('UPDATE orders SET pakasir_order_id = ? WHERE id = ?');
                $stmt->execute([$pakasir_order_id, $order_id]);

                $stmt = $pdo->prepare(
                    'INSERT INTO order_items (order_id, product_id, product_name, quantity, price, subtotal)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                foreach ($_SESSION['cart'] as $item) {
                    $harga = $item['quantity'] >= 10 ? $item['harga_grosir'] : $item['harga_eceran'];
                    $subtotal = $harga * $item['quantity'];
                    $stmt->execute([
                        $order_id,
                        $item['product_id'],
                        $item['nama'],
                        $item['quantity'],
                        $harga,
                        $subtotal,
                    ]);
                }

                $pdo->commit();
                $_SESSION['cart'] = [];

                if ($metode_pembayaran === 'qris') {
                    $redirectUrl = rtrim($app_base_url, '/')
                        . '/customer/checkout_success.php?order_id='
                        . urlencode($pakasir_order_id);

                    $payUrl = pakasir_build_pay_url($pakasir_order_id, $total, [
                        'redirect' => $redirectUrl,
                        'qris_only' => true,
                    ]);

                    header('Location: ' . $payUrl);
                    exit;
                }

                $message = build_whatsapp_order_message(
                    $items_detail,
                    $total,
                    $total_items,
                    $metode_pengiriman,
                    $metode_pengiriman === 'antar' ? $alamat_tujuan : null,
                    $metode_pembayaran,
                    $order_id
                );

                header('Location: https://wa.me/' . $admin_whatsapp . '?text=' . urlencode($message));
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Error menyimpan pesanan: ' . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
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
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .header {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header h2 {
            margin: 0;
            font-size: 1.8rem;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #1e293b;
        }

        .radio-group {
            display: flex;
            gap: 1rem;
            margin-top: 0.5rem;
        }

        .radio-option {
            flex: 1;
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .radio-option:hover {
            border-color: #2563eb;
            background: #f0f9ff;
        }

        .radio-option input[type="radio"] {
            margin-right: 0.5rem;
        }

        .radio-option.selected {
            border-color: #2563eb;
            background: #eff6ff;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
            box-sizing: border-box;
        }

        .form-control:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: none;
            cursor: pointer;
            width: 100%;
            justify-content: center;
        }

        .btn-success {
            background: #2563eb;
            color: white;
        }

        .btn-success:hover {
            background: #1d4ed8;
        }

        .btn-secondary {
            background: #64748b;
            color: white;
        }

        .btn-secondary:hover {
            background: #475569;
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .order-summary {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 8px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-item:last-child {
            border-bottom: none;
            font-weight: 600;
            font-size: 1.1rem;
            color: #1e293b;
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 2px solid #e2e8f0;
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 0.5rem;
                margin: 1rem auto;
            }

            .header {
                padding: 1.5rem 1rem;
            }

            .header h2 {
                font-size: 1.5rem;
            }

            .card {
                padding: 1rem;
            }

            .card h3 {
                font-size: 1.2rem;
            }

            .radio-group {
                flex-direction: column;
            }

            .radio-option {
                padding: 0.8rem;
            }

            .form-control {
                padding: 0.7rem;
                font-size: 0.95rem;
            }

            textarea.form-control {
                min-height: 80px;
            }

            .order-summary {
                padding: 0.8rem;
            }

            .summary-item {
                font-size: 0.9rem;
                flex-wrap: wrap;
            }

            .summary-item:last-child {
                font-size: 1rem;
            }

            .btn {
                padding: 0.7rem 1rem;
                font-size: 0.9rem;
            }

            .card:last-child {
                flex-direction: column;
            }

            .radio-option {
                min-height: 60px;
                display: flex;
                align-items: center;
            }

            .form-control {
                min-height: 44px;
            }
        }

        /* Touch-friendly untuk semua device */
        @media (hover: none) and (pointer: coarse) {
            .btn {
                padding: 1rem 1.5rem;
                min-height: 48px;
            }

            .radio-option {
                min-height: 64px;
                padding: 1rem;
            }

            .form-control {
                min-height: 48px;
                font-size: 16px; /* Prevent zoom on iOS */
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-check-circle"></i> Checkout</h2>
        </div>


        <div class="card">
            <h3 style="margin-top: 0; margin-bottom: 1rem;">Ringkasan Pesanan</h3>
            <div class="order-summary">
                <?php 
                $total = 0;
                $total_items = 0;
                foreach ($_SESSION['cart'] as $item): 
                    $harga = $item['quantity'] >= 10 ? $item['harga_grosir'] : $item['harga_eceran'];
                    $subtotal = $harga * $item['quantity'];
                    $total += $subtotal;
                    $total_items += $item['quantity'];
                ?>
                    <div class="summary-item">
                        <span><?= htmlspecialchars($item['nama']) ?> (<?= $item['quantity'] ?>x) <?= $item['quantity'] >= 10 ? '<span style="color:#10b981;font-size:0.8rem;font-weight:bold;">[Grosir]</span>' : '' ?></span>
                        <span>Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="summary-item">
                    <span>Subtotal Produk (<?= $total_items ?> item)</span>
                    <span id="subtotal-produk-val" data-subtotal="<?= $total ?>">Rp <?= number_format($total, 0, ',', '.') ?></span>
                </div>
                <div class="summary-item" id="ongkir-row" style="display: none;">
                    <span>Ongkos Kirim</span>
                    <span id="ongkir-val">Rp 1.000</span>
                </div>
                <div class="summary-item total-row" style="font-weight: bold; border-top: 2px solid #e2e8f0; padding-top: 0.5rem; margin-top: 0.5rem;">
                    <span>Total Bayar</span>
                    <span id="total-bayar-val">Rp <?= number_format($total, 0, ',', '.') ?></span>
                </div>
            </div>
        </div>

        <div style="background: #fffbeb; border: 1px solid #fef3c7; color: #b45309; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; display: none;" id="delivery-warning">
            <i class="fas fa-info-circle"></i> Catatan: Pengiriman (Antar) hanya tersedia untuk minimal belanja <strong>Rp 10.000</strong> dengan biaya ongkir <strong>Rp 1.000</strong>.
        </div>

        <form method="POST" action="" id="checkoutForm">
            <?= csrf_field() ?>
            <div class="card">
                <h3 style="margin-top: 0; margin-bottom: 1rem;">Metode Pengiriman</h3>
                
                <div class="form-group">
                    <div class="radio-group">
                        <label class="radio-option" onclick="selectMethod('ambil')">
                            <input type="radio" name="metode_pengiriman" value="ambil" checked onchange="toggleAddress()">
                            <i class="fas fa-store"></i> Ambil di Tempat
                        </label>
                        <label class="radio-option" onclick="selectMethod('antar')">
                            <input type="radio" name="metode_pengiriman" value="antar" onchange="toggleAddress()">
                            <i class="fas fa-truck"></i> Antar Langsung
                        </label>
                    </div>
                </div>

                <div class="form-group" id="alamat-group" style="display: none;">
                    <label for="alamat_tujuan">Alamat Tujuan *</label>
                    <textarea name="alamat_tujuan" 
                              id="alamat_tujuan" 
                              class="form-control" 
                              placeholder="Tulis alamat lengkap tujuan pengiriman..."><?= htmlspecialchars($default_alamat) ?></textarea>
                    <small style="color: #64748b; font-size: 0.875rem;">Alamat akan digunakan untuk pengiriman pesanan Anda</small>
                </div>
            </div>

            <div class="card">
                <h3 style="margin-top: 0; margin-bottom: 1rem;">Metode Pembayaran</h3>
                
                <div class="form-group">
                    <div class="radio-group">
                        <label class="radio-option payment-option" onclick="selectPayment('cod')">
                            <input type="radio" name="metode_pembayaran" value="cod" checked>
                            <i class="fas fa-money-bill-wave"></i> Cash on Delivery (COD)
                        </label>
                        <label class="radio-option payment-option" onclick="selectPayment('qris')">
                            <input type="radio" name="metode_pembayaran" value="qris">
                            <i class="fas fa-qrcode"></i> QRIS (Pakasir)
                        </label>
                        <?php if (!pakasir_is_configured()): ?>
                        <p style="color:#b45309;font-size:0.85rem;margin-top:0.5rem;">
                            <i class="fas fa-info-circle"></i> QRIS: set <code>pakasir_slug</code> & <code>pakasir_api_key</code> di config.php
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card" style="display: flex; gap: 1rem;">
                <a href="cart.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali ke Keranjang
                </a>
                <button type="submit" class="btn btn-success" id="checkoutSubmitBtn">
                    <i class="fab fa-whatsapp"></i> Lanjutkan ke WhatsApp
                </button>
            </div>
        </form>
    </div>

    <script>
        function selectMethod(method) {
            document.querySelectorAll('.radio-option').forEach(function(el) {
                el.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            document.querySelector('input[value="' + method + '"]').checked = true;
            toggleAddress();
        }

        function toggleAddress() {
            const metode = document.querySelector('input[name="metode_pengiriman"]:checked').value;
            const alamatGroup = document.getElementById('alamat-group');
            const alamatInput = document.getElementById('alamat_tujuan');
            
            const subtotalProdukEl = document.getElementById('subtotal-produk-val');
            const subtotal = parseInt(subtotalProdukEl.getAttribute('data-subtotal'));
            const ongkirRow = document.getElementById('ongkir-row');
            const totalBayarEl = document.getElementById('total-bayar-val');
            const deliveryWarning = document.getElementById('delivery-warning');
            
            if (metode === 'antar') {
                alamatGroup.style.display = 'block';
                alamatInput.required = true;
                ongkirRow.style.display = 'flex';
                deliveryWarning.style.display = 'block';
                
                const totalWithOngkir = subtotal + 1000;
                totalBayarEl.textContent = 'Rp ' + totalWithOngkir.toLocaleString('id-ID');
            } else {
                alamatGroup.style.display = 'none';
                alamatInput.required = false;
                ongkirRow.style.display = 'none';
                deliveryWarning.style.display = 'none';
                
                totalBayarEl.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            }
        }

        function selectPayment(method) {
            document.querySelectorAll('input[name="metode_pembayaran"]').forEach(function(input) {
                input.closest('.radio-option').classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            document.querySelector('input[name="metode_pembayaran"][value="' + method + '"]').checked = true;
            updateCheckoutButton();
        }

        // Set initial state
        document.addEventListener('DOMContentLoaded', function() {
            const checked = document.querySelector('input[name="metode_pengiriman"]:checked');
            if (checked) {
                checked.closest('.radio-option').classList.add('selected');
            }
            
            const paymentChecked = document.querySelector('input[name="metode_pembayaran"]:checked');
            if (paymentChecked) {
                paymentChecked.closest('.radio-option').classList.add('selected');
            }
            
            toggleAddress();
        });

        function updateCheckoutButton() {
            const paymentMethod = document.querySelector('input[name="metode_pembayaran"]:checked').value;
            const btn = document.getElementById('checkoutSubmitBtn');
            if (paymentMethod === 'qris') {
                btn.innerHTML = '<i class="fas fa-qrcode"></i> Bayar dengan Pakasir (QRIS)';
            } else {
                btn.innerHTML = '<i class="fab fa-whatsapp"></i> Lanjutkan ke WhatsApp';
            }
        }

        document.querySelectorAll('input[name="metode_pembayaran"]').forEach(function(input) {
            input.addEventListener('change', updateCheckoutButton);
        });

        document.addEventListener('DOMContentLoaded', updateCheckoutButton);
    </script>
    <script>
        <?php if (isset($error)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: '<?= htmlspecialchars($error, ENT_QUOTES) ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php endif; ?>
    </script>
</body>
</html>

