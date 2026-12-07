<?php
session_start();
require '../config.php';

// Katalog bisa diakses tanpa login (public)
$is_logged_in = isset($_SESSION['role']) && $_SESSION['role'] === 'customer';

// Handle search
$search_query = $_GET['search'] ?? '';
$where_clause = "WHERE stok > 0";
$params = [];

if (!empty($search_query)) {
    $where_clause .= " AND (nama LIKE ? OR deskripsi LIKE ?)";
    $search_term = "%{$search_query}%";
    $params = [$search_term, $search_term];
}

$sql = "SELECT * FROM products {$where_clause} ORDER BY nama";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Hitung jumlah item di keranjang (hanya jika sudah login)
$cart_count = 0;
if ($is_logged_in && isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Produk</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <link rel="alternate icon" href="../assets/favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary: #4F46E5;
            --primary-hover: #4338CA;
            --secondary: #ec4899;
            --bg-color: #F8FAFC;
            --card-bg: #FFFFFF;
            --text-main: #1E293B;
            --text-muted: #64748B;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-color);
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        .header-katalog {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 3rem 2rem;
            border-radius: 24px;
            margin-bottom: 3rem;
            text-align: center;
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .header-katalog::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml;utf8,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><circle cx="50" cy="50" r="40" stroke="rgba(255,255,255,0.1)" stroke-width="2" fill="none"/></svg>') repeat;
            opacity: 0.5;
        }

        .header-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0;
            color: white;
            position: relative;
            z-index: 1;
            letter-spacing: -0.5px;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
            padding: 1rem 0 3rem 0;
        }

        .product-card {
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.5);
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
        }

        .product-image-container {
            width: 100%;
            height: 220px;
            background-color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .product-card:hover .product-image {
            transform: scale(1.05);
        }

        .product-image-placeholder {
            color: #cbd5e1;
            font-size: 4rem;
        }
        
        .product-info-wrapper {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .product-name {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 0.75rem;
            line-height: 1.3;
        }

        .product-description {
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            flex-grow: 1;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .price-info {
            background: #f1f5f9;
            padding: 1.2rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--primary);
        }

        .price-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }
        
        .price-row:last-child {
            margin-bottom: 0;
        }

        .price-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: 500;
        }

        .price-grosir {
            color: var(--text-main);
            font-weight: 700;
            font-size: 1.1rem;
        }

        .price-eceran {
            color: var(--text-main);
            font-weight: 700;
            font-size: 1.1rem;
        }

        .min-order {
            font-size: 0.85rem;
            color: #ec4899;
            font-weight: 600;
            margin-top: -0.25rem;
            margin-bottom: 0.5rem;
            text-align: right;
        }

        .stock-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            color: var(--text-muted);
            font-weight: 500;
            font-size: 0.95rem;
        }

        .stock-info i {
            color: var(--primary);
        }

        .btn-beli {
            background: linear-gradient(135deg, var(--primary), var(--primary-hover));
            color: white;
            padding: 1rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            text-align: center;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            font-size: 1.05rem;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
        }

        .btn-beli:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(79, 70, 229, 0.4);
        }

        .btn-beli i {
            font-size: 1rem;
        }

        .cart-badge {
            position: fixed;
            bottom: 2.5rem;
            right: 2.5rem;
            background: linear-gradient(135deg, var(--secondary), #be185d);
            color: white;
            padding: 1rem 1.75rem;
            border-radius: 50px;
            box-shadow: 0 10px 25px rgba(236, 72, 153, 0.4);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 600;
            z-index: 1000;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-size: 1.1rem;
        }

        .cart-badge:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 30px rgba(236, 72, 153, 0.5);
        }

        .search-container {
            background: var(--card-bg);
            padding: 1rem;
            border-radius: 20px;
            margin-bottom: 2.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }

        .search-form {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .search-input-wrapper {
            flex: 1;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 1rem 1rem 1rem 3.5rem;
            border: 2px solid transparent;
            background-color: #f1f5f9;
            border-radius: 12px;
            font-size: 1.05rem;
            transition: all 0.3s;
            outline: none;
            font-family: inherit;
        }

        .search-input:focus {
            border-color: var(--primary);
            background-color: white;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1.2rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 1.2rem;
        }

        .search-btn {
            background: var(--primary);
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
            font-family: inherit;
        }

        .search-btn:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
        }

        .clear-search {
            background: #f1f5f9;
            color: var(--text-muted);
            padding: 1rem 1.5rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
        }

        .clear-search:hover {
            background: #e2e8f0;
            color: var(--text-main);
        }

        .search-results-info {
            color: #64748b;
            margin-top: 0.5rem;
            font-size: 0.9rem;
        }

        .no-results {
            text-align: center;
            padding: 3rem 1rem;
            color: #64748b;
        }

        .no-results i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #cbd5e1;
        }

        .no-results h3 {
            margin: 0 0 0.5rem 0;
            color: #1e293b;
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 0.5rem;
                margin: 1rem auto;
            }

            .header-katalog {
                padding: 1.5rem 1rem;
            }

            .header-title {
                font-size: 1.5rem;
            }

            .product-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .product-card {
                padding: 1rem;
            }

            .product-name {
                font-size: 1.1rem;
            }

            .price-info {
                padding: 0.8rem;
            }

            .cart-badge {
                bottom: 1rem;
                right: 1rem;
                padding: 0.8rem 1.2rem;
                font-size: 0.9rem;
            }

            .btn-beli {
                padding: 1rem;
                font-size: 1rem;
                min-height: 48px; /* Minimum touch target size */
            }

            .search-container {
                padding: 1rem;
            }

            .search-form {
                flex-direction: column;
                gap: 0.75rem;
            }

            .search-input-wrapper {
                width: 100%;
            }

            .search-btn,
            .clear-search {
                width: 100%;
                justify-content: center;
                padding: 1rem;
                min-height: 48px;
            }
        }

        /* Touch-friendly untuk semua device */
        @media (hover: none) and (pointer: coarse) {
            .btn-beli {
                padding: 1rem;
                min-height: 48px;
            }

            .cart-badge {
                padding: 1rem 1.5rem;
                min-height: 48px;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <?php if ($is_logged_in): ?>
        <?php include 'sidebar.php'; ?>
    <?php endif; ?>

    <div class="container">
        <div class="header-katalog">
            <h1 class="header-title">
                <i class="fas fa-shopping-bag"></i> Katalog Produk
            </h1>
        </div>

        <div class="search-container">
            <form method="GET" action="" class="search-form">
                <div class="search-input-wrapper">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" 
                           name="search" 
                           class="search-input" 
                           placeholder="Cari produk..." 
                           value="<?= $search_query ?>"
                           autocomplete="off">
                </div>
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i>
                    <span>Cari</span>
                </button>
                <?php if (!empty($search_query)): ?>
                    <a href="katalog.php" class="clear-search">
                        <i class="fas fa-times"></i>
                        <span>Hapus</span>
                    </a>
                <?php endif; ?>
            </form>
            <?php if (!empty($search_query)): ?>
                <div class="search-results-info">
                    <i class="fas fa-info-circle"></i>
                    Menampilkan <?= count($products) ?> hasil untuk "<strong><?= $search_query ?></strong>"
                </div>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['success']) && $_GET['success'] === 'ditambahkan_ke_keranjang'): ?>
            <div style="background: #dbeafe; color: #1e40af; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; border: 1px solid #93c5fd;">
                <i class="fas fa-check-circle"></i> Produk berhasil ditambahkan ke keranjang!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div style="background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; border: 1px solid #fecaca;">
                <i class="fas fa-exclamation-circle"></i> 
                <?php 
                if ($_GET['error'] === 'stok_tidak_cukup') {
                    echo 'Stok produk tidak mencukupi!';
                } elseif ($_GET['error'] === 'produk_tidak_ditemukan') {
                    echo 'Produk tidak ditemukan!';
                }
                ?>
            </div>
        <?php endif; ?>

        <?php if (empty($products)): ?>
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h3>Produk tidak ditemukan</h3>
                <p>
                    <?php if (!empty($search_query)): ?>
                        Tidak ada produk yang cocok dengan "<strong><?= $search_query ?></strong>"
                    <?php else: ?>
                        Belum ada produk yang tersedia
                    <?php endif; ?>
                </p>
                <?php if (!empty($search_query)): ?>
                    <a href="katalog.php" style="display: inline-block; margin-top: 1rem; color: #2563eb; text-decoration: none;">
                        <i class="fas fa-arrow-left"></i> Kembali ke semua produk
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
            <div class="product-card">
                <div class="product-image-container">
                    <?php if (!empty($product['gambar'])): ?>
                        <img src="../uploads/products/<?= htmlspecialchars($product['gambar']) ?>" alt="<?= htmlspecialchars($product['nama']) ?>" class="product-image">
                    <?php else: ?>
                        <i class="fas fa-box product-image-placeholder"></i>
                    <?php endif; ?>
                </div>
                <div class="product-info-wrapper">
                    <h2 class="product-name"><?= $product['nama'] ?></h2>
                    <p class="product-description"><?= $product['deskripsi'] ?? '' ?></p>
                    
                    <div class="price-info">
                        <div class="price-row">
                            <span class="price-label">Harga Grosir:</span>
                            <span class="price-grosir">Rp <?= number_format($product['harga_grosir'] ?? 0, 0, ',', '.') ?></span>
                        </div>
                        <div class="min-order">(min. 10 pcs)</div>
                        
                        <div class="price-row">
                            <span class="price-label">Harga Eceran:</span>
                            <span class="price-eceran">Rp <?= number_format($product['harga_eceran'] ?? 0, 0, ',', '.') ?></span>
                        </div>
                    </div>

                    <div class="stock-info">
                        <i class="fas fa-box-open"></i>
                        <span>Sisa Stok: <?= $product['stok'] ?></span>
                    </div>

                    <?php if ($is_logged_in): ?>
                        <form method="POST" action="add_to_cart.php?id=<?= $product['id'] ?>" style="margin: 0; margin-top: auto;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn-beli">
                                <i class="fas fa-cart-plus"></i>
                                Tambah ke Keranjang
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="../login.php?return=<?= urlencode('customer/katalog.php') ?>&message=Silakan login atau daftar terlebih dahulu untuk menambahkan produk ke keranjang" class="btn-beli" style="margin-top: auto;">
                            <i class="fas fa-sign-in-alt"></i>
                            Login untuk Beli
                        </a>
                    <?php endif; ?>
                </div>
            </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a href="cart.php" class="cart-badge" id="cartBadge" style="display: <?= $cart_count > 0 ? 'flex' : 'none' ?>;">
            <i class="fas fa-shopping-cart"></i>
            Keranjang (<span id="cartCount"><?= $cart_count ?></span>)
        </a>
    </div>
    <script>
        <?php if (isset($_GET['success'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '<?= $_GET['success'] === 'ditambahkan_ke_keranjang' ? 'Produk berhasil ditambahkan ke keranjang!' : htmlspecialchars($_GET['success'], ENT_QUOTES) ?>',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                const url = new URL(window.location);
                url.searchParams.delete('success');
                window.history.replaceState({}, document.title, url.pathname + url.search);
            });
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: '<?php 
                    if ($_GET['error'] === 'produk_tidak_ditemukan') {
                        echo 'Produk tidak ditemukan!';
                    } elseif ($_GET['error'] === 'stok_tidak_cukup') {
                        echo 'Stok tidak cukup!';
                    } else {
                        echo htmlspecialchars($_GET['error'], ENT_QUOTES);
                    }
                ?>',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                const url = new URL(window.location);
                url.searchParams.delete('error');
                window.history.replaceState({}, document.title, url.pathname + url.search);
            });
        <?php endif; ?>
        
        // Auto-update cart count setiap 3 detik (hanya jika sudah login)
        <?php if ($is_logged_in): ?>
        function updateCartCount() {
            fetch('api/get_data.php?type=cart_count')
                .then(response => response.json())
                .then(data => {
                    if (!data.error) {
                        const cartBadge = document.getElementById('cartBadge');
                        const cartCount = document.getElementById('cartCount');
                        
                        if (data.count > 0) {
                            cartCount.textContent = data.count;
                            cartBadge.style.display = 'flex';
                        } else {
                            cartBadge.style.display = 'none';
                        }
                    }
                })
                .catch(error => console.error('Error updating cart count:', error));
        }
        
        // Update setiap 3 detik
        setInterval(updateCartCount, 3000);
        
        // Update pertama kali setelah 1 detik
        setTimeout(updateCartCount, 1000);
        <?php endif; ?>
    </script>
</body>
</html>