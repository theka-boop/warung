<?php
/**
 * Template Konfigurasi Aplikasi Warung & WAF
 *
 * Salin file ini menjadi `config.php`, lalu sesuaikan nilai-nilai di bawah ini
 * sesuai lingkungan lokal/produksi Anda.
 * Jangan pernah meng-commit `config.php` ke repository publik!
 */

$host = 'localhost';
$dbname = 'db_toko';
$username = 'root';
$password = '';

// Informasi Toko (ditampilkan pada struk kasir)
$store_name = 'Warung Demo';
$store_address = 'Jl. Contoh Raya No. 123';
$store_phone = '081234567890';

// Nomor WhatsApp Admin (format: 6281234567890 tanpa tanda + dan spasi)
$admin_whatsapp = '6281234567890';

// Pakasir Payment Gateway - isi dari dashboard proyek di https://app.pakasir.com
$pakasir_slug = 'slug-proyek-anda';
$pakasir_api_key = 'api-key-proyek-anda';
$pakasir_base_url = 'https://app.pakasir.com';

// Rahasia webhook — daftarkan URL: {app_base_url}/customer/pakasir_webhook.php?key=RAHASIA_INI
$pakasir_webhook_secret = 'ganti-dengan-random-string-panjang';

// URL dasar aplikasi (untuk redirect & webhook), tanpa trailing slash
$app_base_url = 'http://localhost/warung';

// Endpoint ML WAF Inference Service (opsional, kosongkan untuk menonaktifkan pemindaian ML eksternal)
$waf_ml_api_url = 'https://your-ml-waf-service.example.com/predict';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/brute_force.php';
require_once __DIR__ . '/waf/waf.php';

// Mode Keamanan: true = Aman (WAF ML + Proteksi CSRF + Brute Force + Prepared Statement)
// Ubah ke false hanya di lingkungan uji lokal untuk simulasi/pengujian penetrasi (Before/After)
define('SECURE_MODE', true);

// Proteksi CSRF Terpusat di Tingkat Aplikasi (aktif jika SECURE_MODE = true dan USE_CSRF_WAF = true)
if (defined('SECURE_MODE') && SECURE_MODE && defined('USE_CSRF_WAF') && USE_CSRF_WAF) {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'POST' && !empty($_POST)) {
        $script_name = basename($_SERVER['SCRIPT_NAME'] ?? '');
        // Kecualikan endpoint webhook eksternal Pakasir (diautentikasi dengan webhook secret)
        if ($script_name !== 'pakasir_webhook.php') {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (!validate_csrf_token()) {
                http_response_code(403);
                die("Access Denied: CSRF Token Validation Failed (Application Level).");
            }
        }
    }
}
