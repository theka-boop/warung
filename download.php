<?php
session_start();

// Simulasi halaman unduh berkas yang rentan Directory Traversal untuk pengujian
if (isset($_GET['file'])) {
    $filename = $_GET['file'];
    
    // RENTAN: Membaca berkas langsung tanpa sanitasi/basename
    $filepath = __DIR__ . '/uploads/' . $filename;

    if (file_exists($filepath) && is_file($filepath)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($filepath) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    } else {
        echo "Error: Berkas '" . htmlspecialchars($filename) . "' tidak ditemukan di path: " . htmlspecialchars($filepath);
    }
} else {
    echo "Gunakan parameter ?file=nama_berkas untuk mengunduh.";
}
