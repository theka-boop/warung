<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'];
    $deskripsi = $_POST['deskripsi'];
    $harga_grosir = $_POST['harga_grosir'];
    $harga_eceran = $_POST['harga_eceran'];
    $stok = $_POST['stok'];
    $gambar = null;

    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/products/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_extension = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $gambar = uniqid('prod_') . '.' . $file_extension;
        move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir . $gambar);
    }

    $stmt = $pdo->prepare("INSERT INTO products (nama, deskripsi, harga_grosir, harga_eceran, stok, gambar) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$nama, $deskripsi, $harga_grosir, $harga_eceran, $stok, $gambar]);

    header('Location: produk_list.php?success=Produk berhasil ditambahkan!');
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Tambah Produk</title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <link rel="alternate icon" href="../assets/favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Tambah Produk Baru</h2>
        </div>

        <div class="card">
            <form method="POST" class="form" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Nama Produk:</label>
                    <input type="text" name="nama" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi:</label>
                    <textarea name="deskripsi" class="form-control"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Gambar Produk:</label>
                    <input type="file" name="gambar" class="form-control" accept="image/*">
                </div>
                
                <div class="form-group">
                    <label>Harga Grosir (Rp):</label>
                    <input type="number" name="harga_grosir" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Harga Eceran (Rp):</label>
                    <input type="number" name="harga_eceran" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Stok:</label>
                    <input type="number" name="stok" class="form-control" required>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-success">Simpan</button>
                    <a href="produk_list.php" class="btn btn-secondary">Kembali</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
