<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$id = $_GET['id'];

// Jangan hapus admin
$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if ($user && $user['role'] === 'customer') {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: customer_list.php?success=Customer berhasil dihapus!');
} else {
    header('Location: customer_list.php?error=Gagal menghapus customer!');
}
exit;
?>

