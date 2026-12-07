<?php

/**
 * Helper integrasi Pakasir Payment Gateway
 * Docs: https://app.pakasir.com
 */

function pakasir_external_order_id(int $dbOrderId): string
{
    return 'WRN' . str_pad((string) $dbOrderId, 6, '0', STR_PAD_LEFT);
}

function pakasir_parse_db_order_id(string $externalOrderId): ?int
{
    if (preg_match('/^WRN(\d+)$/', $externalOrderId, $m)) {
        return (int) $m[1];
    }
    return null;
}

function pakasir_build_pay_url(string $orderId, int $amount, array $options = []): string
{
    global $pakasir_slug, $pakasir_base_url;

    $url = rtrim($pakasir_base_url, '/')
        . '/pay/'
        . rawurlencode($pakasir_slug)
        . '/'
        . (int) $amount
        . '?order_id=' . rawurlencode($orderId);

    if (!empty($options['redirect'])) {
        $url .= '&redirect=' . rawurlencode($options['redirect']);
    }
    if (!empty($options['qris_only'])) {
        $url .= '&qris_only=1';
    }

    return $url;
}

function pakasir_get_transaction_detail(string $orderId, int $amount): ?array
{
    global $pakasir_slug, $pakasir_api_key, $pakasir_base_url;

    if (empty($pakasir_slug) || empty($pakasir_api_key)) {
        return null;
    }

    $query = http_build_query([
        'project' => $pakasir_slug,
        'amount' => (int) $amount,
        'order_id' => $orderId,
        'api_key' => $pakasir_api_key,
    ]);

    $url = rtrim($pakasir_base_url, '/') . '/api/transactiondetail?' . $query;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    curl_close($ch);

    if ($response === false) {
        return null;
    }

    $data = json_decode($response, true);
    return $data['transaction'] ?? null;
}

function pakasir_is_configured(): bool
{
    global $pakasir_slug, $pakasir_api_key;
    return !empty($pakasir_slug) && $pakasir_slug !== 'slug-proyek-anda'
        && !empty($pakasir_api_key) && $pakasir_api_key !== 'api-key-proyek-anda';
}

/**
 * Verifikasi ketat ke API Pakasir — wajib status completed & data cocok.
 * Fail-closed: API error / belum bayar = false.
 */
function pakasir_verify_payment_completed(string $orderId, int $amount): bool
{
    if (!pakasir_is_configured()) {
        return false;
    }

    $tx = pakasir_get_transaction_detail($orderId, $amount);
    if (!$tx || ($tx['status'] ?? '') !== 'completed') {
        return false;
    }

    global $pakasir_slug;

    return strcasecmp($tx['project'] ?? '', $pakasir_slug) === 0
        && ($tx['order_id'] ?? '') === $orderId
        && (int) ($tx['amount'] ?? 0) === $amount;
}

function pakasir_webhook_is_authorized(): bool
{
    global $pakasir_webhook_secret;

    if (empty($pakasir_webhook_secret) || $pakasir_webhook_secret === 'ganti-dengan-random-string-panjang') {
        return false;
    }

    $key = $_GET['key'] ?? $_SERVER['HTTP_X_PAKASIR_WEBHOOK_KEY'] ?? '';
    return hash_equals($pakasir_webhook_secret, (string) $key);
}

function pakasir_log_security(string $event, array $context = []): void
{
    $logDir = dirname(__DIR__) . '/waf/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    $line = date('Y-m-d H:i:s')
        . ' | ' . ($_SERVER['REMOTE_ADDR'] ?? '-')
        . ' | ' . $event
        . ' | ' . json_encode($context)
        . PHP_EOL;
    file_put_contents($logDir . '/payment_security.log', $line, FILE_APPEND);
}
