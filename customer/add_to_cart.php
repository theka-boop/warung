<?php
require '../config.php';

// Cek apakah sudah login, jika belum redirect ke login dengan return URL
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    $return_url = urlencode('customer/katalog.php');
    header('Location: ../login.php?return=' . $return_url . '&message=Silakan login atau daftar terlebih dahulu untuk menambahkan produk ke keranjang');
    exit;
}

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$product_id = $_GET['id'] ?? 0;
$quantity = $_POST['quantity'] ?? 1;

// Validasi quantity
$quantity = max(1, intval($quantity));

// Ambil data produk
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: katalog.php?error=produk_tidak_ditemukan');
    exit;
}

// Cek stok
if ($product['stok'] < $quantity) {
    header('Location: katalog.php?error=stok_tidak_cukup');
    exit;
}

// Cek apakah produk sudah ada di keranjang
$found = false;
foreach ($_SESSION['cart'] as $key => $item) {
    if ($item['product_id'] == $product_id) {
        // Update quantity
        $new_quantity = $item['quantity'] + $quantity;
        if ($new_quantity <= $product['stok']) {
            $_SESSION['cart'][$key]['quantity'] = $new_quantity;
        } else {
            header('Location: katalog.php?error=stok_tidak_cukup');
            exit;
        }
        $found = true;
        break;
    }
}

// Jika belum ada, tambahkan ke keranjang
if (!$found) {
    $_SESSION['cart'][] = [
        'product_id' => $product_id,
        'nama' => $product['nama'],
        'harga_eceran' => $product['harga_eceran'],
        'harga_grosir' => $product['harga_grosir'],
        'quantity' => $quantity
    ];
}

header('Location: katalog.php?success=Produk berhasil ditambahkan ke keranjang!');
exit;
?>

