<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php');
    exit;
}

$key = $_GET['key'] ?? null;

if ($key !== null && isset($_SESSION['cart'][$key])) {
    unset($_SESSION['cart'][$key]);
    $_SESSION['cart'] = array_values($_SESSION['cart']); // Re-index array
    header('Location: cart.php?success=Item berhasil dihapus dari keranjang!');
} else {
    header('Location: cart.php?error=Item tidak ditemukan!');
}
exit;
?>



