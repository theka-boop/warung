<?php
/**
 * Proof of Concept: Timing Attack on Standard Comparison vs hash_equals
 *
 * Jalankan dengan: php tools/timing_attack_proof.php
 */

if (php_sapi_name() !== 'cli') {
    die("Jalankan dari CLI: php tools/timing_attack_proof.php\n");
}

$secret = "SuperSecretWebhookKey1234567890abcdef"; // 36 characters
$iterations = 20000000; // Amplifikasi agar perbedaan waktu terlihat jelas

echo "=== TIMING ATTACK DEMO ===\n";
echo "Secret key length: " . strlen($secret) . " characters\n";
echo "Number of comparisons per test: " . number_format($iterations) . "\n\n";

// Test 1: Menggunakan operator === (Short-circuiting / Vulnerable)
echo "[1] Menguji perbandingan standar (===):\n";

// Kasus A: Karakter pertama langsung salah (sangat cepat keluar dari loop)
$wrongKey = "X" . str_repeat("0", strlen($secret) - 1);
$start = microtime(true);
for ($i = 0; $i < $iterations; $i++) {
    $res = ($secret === $wrongKey);
}
$timeWrong = microtime(true) - $start;
echo "    - Karakter pertama salah: " . number_format($timeWrong, 6) . " detik\n";

// Kasus B: Hampir semua karakter benar, hanya karakter terakhir salah (lebih lambat)
$almostRightKey = substr($secret, 0, strlen($secret) - 1) . "X";
$start = microtime(true);
for ($i = 0; $i < $iterations; $i++) {
    $res = ($secret === $almostRightKey);
}
$timeAlmost = microtime(true) - $start;
echo "    - Hampir semua benar (hanya karakter terakhir salah): " . number_format($timeAlmost, 6) . " detik\n";

$diff = $timeAlmost - $timeWrong;
$percentage = ($diff / $timeWrong) * 100;
echo "    -> Perbedaan waktu: " . number_format($diff, 6) . " detik (" . number_format($percentage, 2) . "% lebih lambat)\n";
echo "    -> KESIMPULAN: Penyerang bisa menebak karakter per karakter dengan mengukur waktu respon.\n\n";


// Test 2: Menggunakan hash_equals() (Constant-time / Secure)
echo "[2] Menguji perbandingan aman (hash_equals):\n";

// Kasus A: Karakter pertama langsung salah
$start = microtime(true);
for ($i = 0; $i < $iterations; $i++) {
    $res = hash_equals($secret, $wrongKey);
}
$timeWrongSecure = microtime(true) - $start;
echo "    - Karakter pertama salah: " . number_format($timeWrongSecure, 6) . " detik\n";

// Kasus B: Hampir semua karakter benar, hanya karakter terakhir salah
$start = microtime(true);
for ($i = 0; $i < $iterations; $i++) {
    $res = hash_equals($secret, $almostRightKey);
}
$timeAlmostSecure = microtime(true) - $start;
echo "    - Hampir semua benar (hanya karakter terakhir salah): " . number_format($timeAlmostSecure, 6) . " detik\n";

$diffSecure = abs($timeAlmostSecure - $timeWrongSecure);
$percentageSecure = ($diffSecure / $timeWrongSecure) * 100;
echo "    -> Perbedaan waktu: " . number_format($diffSecure, 6) . " detik (" . number_format($percentageSecure, 2) . "% perbedaan)\n";
echo "    -> KESIMPULAN: Waktu eksekusi stabil/konstan tidak peduli di mana letak kesalahannya.\n";
