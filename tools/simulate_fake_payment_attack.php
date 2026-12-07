<?php
/**
 * Simulasi serangan: webhook palsu "pembayaran sukses" tanpa bayar.
 * Hanya untuk pengujian keamanan aplikasi Anda sendiri (localhost).
 *
 * Usage: php tools/simulate_fake_payment_attack.php WRN000001 50000
 */
if (php_sapi_name() !== 'cli') {
    die("Jalankan dari CLI: php tools/simulate_fake_payment_attack.php WRN000001 50000\n");
}

$orderId = $argv[1] ?? 'WRN000001';
$amount = (int) ($argv[2] ?? 0);

require dirname(__DIR__) . '/config.php';

$base = rtrim($app_base_url, '/');
$webhookUrl = $base . '/customer/pakasir_webhook.php';

echo "=== Simulasi Serangan: Fake Payment Webhook ===\n\n";
echo "Target order_id : {$orderId}\n";
echo "Amount          : {$amount}\n";
echo "Project slug    : {$pakasir_slug}\n\n";

$fakePayload = json_encode([
    'project' => $pakasir_slug,
    'order_id' => $orderId,
    'amount' => $amount,
    'status' => 'completed',
    'payment_method' => 'qris',
    'completed_at' => date('c'),
]);

// --- Serangan 1: Webhook tanpa secret key (seperti sebelum hardening) ---
echo "[1] POST webhook TANPA key rahasia...\n";
$ch = curl_init($webhookUrl);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => $fakePayload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
]);
$response1 = curl_exec($ch);
$code1 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "    HTTP {$code1} → {$response1}\n\n";

// --- Serangan 2: Webhook dengan key salah ---
echo "[2] POST webhook dengan key PALSU...\n";
$ch = curl_init($webhookUrl . '?key=attacker-fake-key');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => $fakePayload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
]);
$response2 = curl_exec($ch);
$code2 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "    HTTP {$code2} → {$response2}\n\n";

// --- Serangan 3: Akses checkout_success (hanya tampilan, tidak boleh update DB tanpa API) ---
echo "[3] GET checkout_success (manipulasi redirect Pakasir)...\n";
echo "    URL: {$base}/customer/checkout_success.php?order_id=" . urlencode($orderId) . "\n";
echo "    (Perlu session login customer — cek di browser apakah status tetap 'Menunggu')\n\n";

echo "=== Hasil yang diharapkan SETELAH perbaikan ===\n";
echo "- [1] dan [2] harus HTTP 403/400, order TIDAK berubah ke paid\n";
echo "- [3] Halaman sukses hanya jika pakasir_verify_payment_completed() true\n";
echo "- Pembayaran resmi hanya lewat webhook + key + verifikasi API Pakasir\n\n";
echo "Log keamanan: waf/logs/payment_security.log\n";
