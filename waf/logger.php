<?php

function write_log($payload, $result, $latency_ms = null)
{
    global $pdo;

    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $request_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $request_uri = $_SERVER['REQUEST_URI'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $user_id = $_SESSION['user_id'] ?? null;

    $classification = 'attack';
    $attack_type = 'Unknown';
    $action_taken = 'blocked';
    $confidence = null;

    if ($result === 'BLOCK-CSRF') {
        $attack_type = 'CSRF';
    } elseif ($result === 'BLOCK-BRUTEFORCE') {
        $attack_type = 'Brute Force';
    } elseif (strpos($result, 'BLOCK-ML:') === 0) {
        $parts = explode(':', $result);
        $attack_type = isset($parts[1]) ? strtoupper($parts[1]) : 'ML Detected';
        $confidence = isset($parts[2]) ? (float)$parts[2] : null;
    } elseif (strpos($result, 'ERROR-ML:') === 0) {
        $classification = 'suspicious';
        $attack_type = 'ML Engine Error';
        $action_taken = 'allowed';
    } else {
        $attack_type = $result;
    }

    $db_success = false;

    if (isset($pdo)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO `waf_logs` 
                (`user_id`, `ip_address`, `request_method`, `request_uri`, `payload`, `classification`, `attack_type`, `confidence_score`, `action_taken`, `user_agent`, `latency_ms`) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id,
                $ip_address,
                $request_method,
                $request_uri,
                $payload,
                $classification,
                $attack_type,
                $confidence,
                $action_taken,
                $user_agent,
                $latency_ms
            ]);
            $db_success = true;
        } catch (PDOException $e) {
            // Jika DB error, biarkan fallback menulis ke file log lokal
        }
    }

    // Jika gagal atau PDO belum di-set, tulis ke file log lokal sebagai cadangan
    if (!$db_success) {
        $log =
            date("Y-m-d H:i:s")
            . " | "
            . $ip_address
            . " | "
            . $result
            . " | "
            . ($latency_ms !== null ? "{$latency_ms}ms" : "N/A")
            . " | "
            . $payload
            . PHP_EOL;

        $log_dir = __DIR__ . "/logs";
        if (!is_dir($log_dir)) {
            mkdir($log_dir, 0777, true);
        }

        file_put_contents(
            $log_dir . "/waf.log",
            $log,
            FILE_APPEND
        );
    }
}
?>
