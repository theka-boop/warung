<?php
require 'config.php';

try {
    // Cek apakah kolom gambar sudah ada
    $stmt = $pdo->query("SHOW COLUMNS FROM products LIKE 'gambar'");
    $exists = $stmt->fetch();

    if (!$exists) {
        // Tambahkan kolom gambar
        $pdo->exec("ALTER TABLE products ADD COLUMN gambar VARCHAR(255) NULL AFTER deskripsi");
        echo "Kolom gambar berhasil ditambahkan.\n";
    } else {
        echo "Kolom gambar sudah ada.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
