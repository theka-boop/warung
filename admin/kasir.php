<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Ambil daftar produk
$stmt = $pdo->query("SELECT * FROM products WHERE stok > 0 ORDER BY nama");
$products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Kasir</title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <link rel="alternate icon" href="../assets/favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .kasir-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            padding: 1rem;
        }

        .header-kasir {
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
        }

        .back-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: background-color 0.2s;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .search-box {
            background: white;
            padding: 1rem;
            border-radius: 15px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }

        .search-input {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.2s;
        }

        .search-input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }

        .product-card {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.15);
        }

        .product-name {
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            color: #1e293b;
        }

        .product-stock {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .product-price {
            color: #2563eb;
            font-weight: 600;
        }

        .cart-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            position: sticky;
            top: 1rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .cart-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
            color: #1e293b;
        }

        .price-type-selector {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            padding: 0.5rem;
            background: #f8fafc;
            border-radius: 8px;
        }

        .price-type-selector label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }

        .cart-items {
            max-height: 400px;
            overflow-y: auto;
            margin-bottom: 1rem;
        }

        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.8rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .cart-item-info {
            flex: 1;
        }

        .cart-item-name {
            font-weight: 500;
            margin-bottom: 0.2rem;
        }

        .cart-item-price {
            color: #64748b;
            font-size: 0.9rem;
        }

        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quantity-input {
            width: 60px;
            padding: 0.3rem;
            text-align: center;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
        }

        .remove-btn {
            color: #ef4444;
            cursor: pointer;
        }

        .cart-total {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 1rem 0;
            padding-top: 1rem;
            border-top: 2px solid #e2e8f0;
        }

        .process-btn {
            width: 100%;
            padding: 1rem;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .process-btn:hover {
            background: #1d4ed8;
        }

        .process-btn:disabled {
            background: #94a3b8;
            cursor: not-allowed;
        }

        /* Scrollbar styling */
        .cart-items::-webkit-scrollbar {
            width: 6px;
        }

        .cart-items::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        .cart-items::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-kasir">
            <div class="header-title">
                <i class="fas fa-cash-register"></i> Kasir
            </div>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Dashboard
            </a>
        </div>

        <div class="kasir-container">
            <div class="products-section">
                <div class="search-box">
                    <input type="text" 
                           id="searchProduct" 
                           class="search-input" 
                           placeholder="Cari produk berdasarkan nama...">
                </div>

                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                    <div class="product-card" onclick="addToCart(<?= htmlspecialchars(json_encode($product)) ?>)">
                        <div class="product-name"><?= htmlspecialchars($product['nama']) ?></div>
                        <div class="product-stock">Stok: <?= $product['stok'] ?></div>
                        <div class="product-price">
                            <div>Grosir: Rp <?= number_format($product['harga_grosir'], 0, ',', '.') ?></div>
                            <div>Eceran: Rp <?= number_format($product['harga_eceran'], 0, ',', '.') ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="cart-section">
                <div class="cart-title">
                    <i class="fas fa-shopping-cart"></i> Keranjang Belanja
                </div>

                <div class="price-type-selector">
                    <label>
                        <input type="radio" name="priceType" value="eceran" checked> Eceran
                    </label>
                    <label>
                        <input type="radio" name="priceType" value="grosir"> Grosir
                    </label>
                </div>

                <div id="cartItems" class="cart-items"></div>

                <div class="cart-total">
                    Total: Rp <span id="totalAmount">0</span>
                </div>

                <button class="process-btn" onclick="processTransaction()">
                    <i class="fas fa-check"></i> Proses Transaksi
                </button>
            </div>
        </div>
    </div>

    <script>
        // JavaScript yang sudah ada, bisa ditambahkan fitur pencarian real-time
        let cart = [];
        let priceType = 'eceran';

        document.querySelectorAll('input[name="priceType"]').forEach(input => {
            input.addEventListener('change', (e) => {
                priceType = e.target.value;
                updateCart();
            });
        });

        document.getElementById('searchProduct').addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            document.querySelectorAll('.product-card').forEach(card => {
                const productName = card.querySelector('.product-name').textContent.toLowerCase();
                card.style.display = productName.includes(searchTerm) ? '' : 'none';
            });
        });

        function addToCart(product) {
            const existingItem = cart.find(item => item.id === product.id);
            
            if (existingItem) {
                existingItem.quantity++;
            } else {
                cart.push({
                    id: product.id,
                    nama: product.nama,
                    harga_grosir: product.harga_grosir,
                    harga_eceran: product.harga_eceran,
                    quantity: 1
                });
            }
            
            updateCart();
        }

        function updateQuantity(index, newQuantity) {
            cart[index].quantity = parseInt(newQuantity) || 0;
            updateCart();
        }

        function removeItem(index) {
            cart.splice(index, 1);
            updateCart();
        }

        function updateCart() {
            const cartDiv = document.getElementById('cartItems');
            let total = 0;
            
            cartDiv.innerHTML = cart.map((item, index) => {
                const price = priceType === 'grosir' ? item.harga_grosir : item.harga_eceran;
                const subtotal = price * item.quantity;
                total += subtotal;
                
                return `
                    <div class="cart-item">
                        <div>
                            <div>${item.nama}</div>
                            <div>Rp ${price.toLocaleString('id-ID')} × 
                                <input type="number" min="1" value="${item.quantity}" 
                                    class="quantity-input" 
                                    onchange="updateQuantity(${index}, this.value)">
                            </div>
                        </div>
                        <div>
                            <div>Rp ${subtotal.toLocaleString('id-ID')}</div>
                            <button onclick="removeItem(${index})" class="btn">Hapus</button>
                        </div>
                    </div>
                `;
            }).join('');
            
            document.getElementById('totalAmount').textContent = total.toLocaleString('id-ID');
        }

        function processTransaction() {
            if (cart.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Keranjang Kosong',
                    text: 'Keranjang belanja masih kosong!',
                    confirmButtonColor: '#2563eb'
                });
                return;
            }

            const totalAmount = parseInt(document.getElementById('totalAmount').textContent.replace(/\D/g, ''));

            Swal.fire({
                title: 'Pilih Metode Pembayaran',
                text: 'Total: Rp ' + document.getElementById('totalAmount').textContent,
                icon: 'question',
                showCancelButton: true,
                showDenyButton: true,
                confirmButtonText: '<i class="fas fa-money-bill-wave"></i> Cash',
                denyButtonText: '<i class="fas fa-qrcode"></i> QRIS',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#10b981',
                denyButtonColor: '#3b82f6',
            }).then((result) => {
                if (result.isConfirmed) {
                    // Pilih Cash
                    executeTransaction('cash');
                } else if (result.isDenied) {
                    // Pilih QRIS
                    showQRIS(totalAmount);
                }
            });
        }

        function showQRIS(total) {
            Swal.fire({
                title: 'Inisialisasi QRIS',
                text: 'Menghubungkan ke Pak Kasir...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            const transactionData = {
                items: cart,
                priceType: priceType,
                total: total
            };

            fetch('create_qris_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(transactionData)
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Inisialisasi Gagal',
                        text: data.message || 'Gagal membuat invoice Pak Kasir.',
                        confirmButtonColor: '#2563eb'
                    });
                    return;
                }

                const payUrl = data.pay_url;
                const orderId = data.order_id;
                const externalId = data.pakasir_order_id;

                Swal.fire({
                    title: 'Pembayaran QRIS Pak Kasir',
                    html: `
                        <p style="margin-bottom: 15px; font-size: 1.1rem;">Total Tagihan: <b>Rp ${total.toLocaleString('id-ID')}</b> (ID: ${externalId})</p>
                        <iframe src="${payUrl}" style="width: 100%; height: 500px; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);"></iframe>
                        <p style="margin-top: 15px; font-size: 0.9rem; color: #64748b;">Silakan scan QRIS di dalam frame di atas menggunakan aplikasi e-wallet Anda.</p>
                    `,
                    width: '600px',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-sync-alt"></i> Cek Status Pembayaran',
                    cancelButtonText: 'Batal / Tutup',
                    confirmButtonColor: '#2563eb',
                    cancelButtonColor: '#64748b',
                    allowOutsideClick: false,
                    showLoaderOnConfirm: true,
                    preConfirm: () => {
                        return fetch('check_qris_status.php?order_id=' + orderId)
                            .then(response => {
                                if (!response.ok) {
                                    throw new Error('Terjadi kesalahan jaringan.');
                                }
                                return response.json();
                            })
                            .then(result => {
                                if (!result.success) {
                                    throw new Error(result.message || 'Pembayaran belum terdeteksi.');
                                }
                                return result;
                            })
                            .catch(error => {
                                Swal.showValidationMessage(error.message);
                            });
                    }
                }).then((result) => {
                    if (result.isConfirmed && result.value.success) {
                        // Buka window print struk
                        window.open('print_receipt.php?id=' + result.value.transaction_id, '_blank');
                        
                        // Reset keranjang
                        cart = [];
                        updateCart();
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Pembayaran Sukses!',
                            text: 'Transaksi berhasil dicatat dengan metode QRIS!',
                            confirmButtonColor: '#2563eb'
                        });
                    }
                });
            })
            .catch(error => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan koneksi ke server.',
                    confirmButtonColor: '#2563eb'
                });
                console.error('Error:', error);
            });
        }

        function executeTransaction(paymentMethod) {
            const transaction = {
                items: cart,
                priceType: priceType,
                paymentMethod: paymentMethod, // Menambahkan info metode pembayaran ke backend
                total: parseInt(document.getElementById('totalAmount').textContent.replace(/\D/g, ''))
            };

            fetch('process_transaction.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(transaction)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Buka window print struk
                    window.open('print_receipt.php?id=' + data.transaction_id, '_blank');
                    
                    // Reset keranjang
                    cart = [];
                    updateCart();
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: 'Transaksi berhasil dengan metode ' + paymentMethod.toUpperCase() + '!',
                        confirmButtonColor: '#2563eb'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message,
                        confirmButtonColor: '#2563eb'
                    });
                }
            })
            .catch(error => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat memproses transaksi',
                    confirmButtonColor: '#2563eb'
                });
                console.error('Error:', error);
            });
        }
    </script>
</body>
</html>
