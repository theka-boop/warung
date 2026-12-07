<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$id = $_GET['id'];
$action = $_GET['action'] ?? '';

if ($action === 'confirm') {
    // Update status menjadi confirmed
    $stmt = $pdo->prepare("UPDATE customer_registrations SET status = 'confirmed' WHERE user_id = ?");
    $stmt->execute([$id]);
    
    // Jika belum ada di customer_registrations, buat baru dengan status confirmed
    if ($stmt->rowCount() === 0) {
        $stmt = $pdo->prepare("INSERT INTO customer_registrations (user_id, alamat, no_hp, status) VALUES (?, 'Dikonfirmasi admin', '', 'confirmed')");
        $stmt->execute([$id]);
    }
    
    header('Location: customer_list.php?msg=confirmed');
    exit;
} elseif ($action === 'reject') {
    // Update status menjadi rejected
    $stmt = $pdo->prepare("UPDATE customer_registrations SET status = 'rejected' WHERE user_id = ?");
    $stmt->execute([$id]);
    
    // Jika belum ada di customer_registrations, buat baru dengan status rejected
    if ($stmt->rowCount() === 0) {
        $stmt = $pdo->prepare("INSERT INTO customer_registrations (user_id, alamat, no_hp, status) VALUES (?, 'Ditolak admin', '', 'rejected')");
        $stmt->execute([$id]);
    }
    
    header('Location: customer_list.php?msg=rejected');
    exit;
}

header('Location: customer_list.php');
exit;
?>

