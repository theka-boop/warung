<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/logger.php';

// Jika SECURE_MODE mati, lewati seluruh fungsi WAF (untuk pengujian BEFORE)
if (defined('SECURE_MODE') && !SECURE_MODE) {
    return;
}

define('USE_ML_WAF', true);          // true = Aktif, false = Nonaktif
define('USE_CSRF_WAF', true);        // true = Aktif, false = Nonaktif
define('USE_BRUTEFORCE_WAF', true);  // true = Aktif, false = Nonaktif

$payload = json_encode($_REQUEST);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// Cek status blokir IP secara global
if (check_ip_block_status($ip)) {
    http_response_code(403);
    die('Blocked by WAF: Your IP has been temporarily blocked.');
}

function waf_script_name()
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '');
}

function waf_is_readonly_api()
{
    return strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/get_data.php') !== false;
}

function waf_is_safe_post_endpoint()
{
    return in_array(waf_script_name(), [
        'add_to_cart.php',
        'cart.php',
        'checkout.php',
        'remove_from_cart.php',
        'process_transaction.php',
        'logout.php',
        'pakasir_webhook.php',
    ], true);
}

function waf_should_run_ml()
{
    if (!USE_ML_WAF) {
        return false;
    }

    // OPTIMASI: Jangan jalankan ML jika tidak ada parameter GET/POST/Cookie yang dikirim
    if (empty($_REQUEST)) {
        return false;
    }

    if (waf_is_readonly_api() || waf_is_safe_post_endpoint()) {
        return false;
    }

    // Izinkan semua request lainnya (GET & POST di semua halaman, termasuk katalog) untuk dipindai ML
    return true;
}

# =========================
# ML WAF - mendeteksi serangan web
# =========================

if (waf_should_run_ml() && !empty($waf_ml_api_url)) {
    $data = json_encode(['payload' => $payload]);

    $ch = curl_init($waf_ml_api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);

    $start_time = microtime(true);
    $response = curl_exec($ch);
    $latency_ms = round((microtime(true) - $start_time) * 1000, 2);

    if ($response === false) {
        $curl_err = curl_error($ch);
        write_log($payload, "ERROR-ML:Curl failed - " . $curl_err, $latency_ms);
    }
    curl_close($ch);

    if ($response !== false) {
        $result = json_decode($response, true);
        if (isset($result['status']) && $result['status'] === 'BLOCK') {
            $prediction = $result['prediction'] ?? 'unknown';
            $confidence = $result['confidence'] ?? '0.00';
            write_log($payload, "BLOCK-ML:{$prediction}:{$confidence}", $latency_ms);
            
            // Blokir IP penyerang selama 20 detik
            block_ip($ip, "ML Blocked: " . strtoupper($prediction), 20);
            
            http_response_code(403);
            die('Blocked by WAF');
        }
    }
}
