<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Logika pencarian
$search = isset($_GET['search']) ? $_GET['search'] : '';
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE 
        nama LIKE :search OR 
        deskripsi LIKE :search 
        ORDER BY nama");
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY nama");
}
$products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Daftar Produk</title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <link rel="alternate icon" href="../assets/favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Daftar Produk</h2>
            <div class="header-actions">
                <a href="produk_tambah.php" class="btn btn-success">Tambah Produk</a>
                <a href="dashboard.php" class="btn btn-primary">Kembali ke Dashboard</a>
            </div>
        </div>

        <div class="search-box">
            <form method="GET" action="">
                <input type="text" 
                       name="search" 
                       class="search-input" 
                       placeholder="Cari produk..."
                       value="<?= htmlspecialchars($search ?? '') ?>">
                <button type="submit" class="btn btn-primary">Cari</button>
            </form>
        </div>

        <div class="card">
            <div class="table-container">
                <table>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Deskripsi</th>
                        <th>Harga Grosir</th>
                        <th>Harga Eceran</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                    <?php 
                    if (count($products) > 0):
                        $no = 1;
                        foreach ($products as $product): 
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($product['nama']) ?></td>
                        <td style="max-width: 300px; word-break: break-all;"><?= htmlspecialchars(mb_strimwidth($product['deskripsi'] ?? '', 0, 80, '...')) ?></td>
                        <td>Rp <?= number_format($product['harga_grosir'] ?? 0, 0, ',', '.') ?></td>
                        <td>Rp <?= number_format($product['harga_eceran'] ?? 0, 0, ',', '.') ?></td>
                        <td><?= $product['stok'] ?></td>
                        <td>
                            <a href="produk_edit.php?id=<?= $product['id'] ?>" 
                               class="btn btn-warning">Edit</a>
                            <a href="produk_hapus.php?id=<?= $product['id'] ?>" 
                               class="btn btn-danger"
                               onclick="event.preventDefault(); Swal.fire({title: 'Hapus Produk', text: 'Yakin ingin menghapus produk ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#6b7280', confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal'}).then((result) => { if (result.isConfirmed) { window.location.href = this.href; } }); return false;">Hapus</a>
                        </td>
                    </tr>
                    <?php 
                        endforeach;
                    else:
                    ?>
                    <tr>
                        <td colspan="7" class="text-center">Tidak ada produk yang ditemukan</td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
    <script>
        <?php if (isset($_GET['success'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '<?= htmlspecialchars($_GET['success'], ENT_QUOTES) ?>',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                const url = new URL(window.location);
                url.searchParams.delete('success');
                window.history.replaceState({}, document.title, url.pathname + url.search);
            });
        <?php endif; ?>
    </script>
</body>
</html>
