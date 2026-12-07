<?php

function check_ip_block_status($ip)
{
    global $pdo;

    if (isset($pdo)) {
        try {
            $stmt = $pdo->prepare("SELECT `id`, `expires_at` FROM `waf_blocked_ips` WHERE `ip_address` = ?");
            $stmt->execute([$ip]);
            $blocked = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($blocked) {
                // Jika expires_at bernilai NULL (blokir permanen) atau expires_at di masa depan
                if ($blocked['expires_at'] === null || strtotime($blocked['expires_at']) > time()) {
                    return true;
                } else {
                    // Blokir sudah kadaluwarsa, hapus dari database
                    $stmt_del = $pdo->prepare("DELETE FROM `waf_blocked_ips` WHERE `id` = ?");
                    $stmt_del->execute([$blocked['id']]);
                }
            }
        } catch (PDOException $e) {
            // Abaikan error database
        }
    }
    return false;
}

function block_ip($ip, $reason, $duration_seconds = 300)
{
    global $pdo;

    if (isset($pdo)) {
        try {
            $expires_at = date('Y-m-d H:i:s', time() + $duration_seconds);
            $stmt_ins = $pdo->prepare("INSERT INTO `waf_blocked_ips` (`ip_address`, `reason`, `expires_at`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `expires_at` = VALUES(`expires_at`), `reason` = VALUES(`reason`)");
            $stmt_ins->execute([$ip, $reason, $expires_at]);
            return true;
        } catch (PDOException $e) {
            // Abaikan error database
        }
    }
    return false;
}

function is_bruteforce($ip)
{
    global $pdo;

    // 1. Cek status blokir IP di database MySQL
    if (check_ip_block_status($ip)) {
        return true;
    }

    // 2. Pencatatan rate limit lokal menggunakan JSON (Fallback & Performa)
    $file = __DIR__ . "/blocked_ips.json";
    if (!file_exists($file)) {
        file_put_contents($file, json_encode([]));
    }

    $data = json_decode(file_get_contents($file), true);
    $time = time();

    if (!isset($data[$ip])) {
        $data[$ip] = [];
    }

    // Simpan request
    $data[$ip][] = $time;

    // Filter hanya 60 detik terakhir
    $data[$ip] = array_filter(
        $data[$ip],
        function($t) use ($time) {
            return ($time - $t) < 60;
        }
    );

    file_put_contents($file, json_encode($data));

    // Jika melebihi limit (5 request dalam 60 detik)
    if (count($data[$ip]) > 5) {
        // Daftarkan IP ke daftar blokir database selama 5 menit (300 detik)
        block_ip($ip, 'Brute force attempts', 300);
        return true;
    }

    return false;
}
