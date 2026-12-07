<?php
require_once __DIR__ . '/config.php';

try {
    echo "Memulai inisialisasi tabel WAF...\n";
    
    // 1. Membuat tabel waf_logs
    $sql_waf_logs = "CREATE TABLE IF NOT EXISTS `waf_logs` (
        `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NULL,
        `ip_address` VARCHAR(45) NOT NULL,
        `request_method` VARCHAR(10) NOT NULL,
        `request_uri` TEXT NOT NULL,
        `payload` LONGTEXT NULL,
        `classification` ENUM('attack', 'suspicious') NOT NULL,
        `attack_type` VARCHAR(50) NOT NULL,
        `confidence_score` DECIMAL(5,2) NULL,
        `action_taken` ENUM('blocked', 'allowed', 'flagged') NOT NULL,
        `user_agent` VARCHAR(512) NULL,
        `latency_ms` DECIMAL(10,2) NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $pdo->exec($sql_waf_logs);
    echo "[OK] Tabel 'waf_logs' berhasil dibuat / sudah ada.\n";

    // Migrasi: Tambahkan kolom latency_ms jika belum ada
    try {
        $pdo->exec("ALTER TABLE `waf_logs` ADD COLUMN `latency_ms` DECIMAL(10,2) NULL AFTER `user_agent`;");
        echo "[OK] Kolom 'latency_ms' berhasil ditambahkan ke tabel 'waf_logs' (Migrasi).\n";
    } catch (PDOException $e) {
        // Kolom sudah ada
    }
    
    // Indexing untuk waf_logs
    $indexes = [
        'idx_waf_logs_ip' => "CREATE INDEX `idx_waf_logs_ip` ON `waf_logs` (`ip_address`)",
        'idx_waf_logs_classification' => "CREATE INDEX `idx_waf_logs_classification` ON `waf_logs` (`classification`)",
        'idx_waf_logs_attack_type' => "CREATE INDEX `idx_waf_logs_attack_type` ON `waf_logs` (`attack_type`)",
        'idx_waf_logs_action_taken' => "CREATE INDEX `idx_waf_logs_action_taken` ON `waf_logs` (`action_taken`)",
        'idx_waf_logs_created_at' => "CREATE INDEX `idx_waf_logs_created_at` ON `waf_logs` (`created_at`)"
    ];
    
    foreach ($indexes as $index_name => $create_index_sql) {
        try {
            $pdo->exec($create_index_sql);
            echo "[OK] Indeks '{$index_name}' berhasil dibuat.\n";
        } catch (PDOException $e) {
            // Indeks mungkin sudah ada
        }
    }
    
    // 2. Membuat tabel waf_blocked_ips
    $sql_blocked_ips = "CREATE TABLE IF NOT EXISTS `waf_blocked_ips` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `ip_address` VARCHAR(45) NOT NULL UNIQUE,
        `reason` VARCHAR(255) NULL,
        `blocked_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `expires_at` TIMESTAMP NULL,
        INDEX `idx_blocked_ips_expires` (`expires_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $pdo->exec($sql_blocked_ips);
    echo "[OK] Tabel 'waf_blocked_ips' berhasil dibuat / sudah ada.\n";
    
    echo "\nInisialisasi basis data WAF SELESAI!\n";

} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
