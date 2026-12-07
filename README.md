# Warung POS & E-Commerce with Hybrid ML Web Application Firewall (WAF)

Aplikasi web **Point of Sale (POS) & Pemesanan Online** berbasis **PHP Native + MySQL (PDO)** yang dilengkapi dengan **Web Application Firewall (WAF) Hibrida** berbasis *Machine Learning*, integrasi pembayaran **QRIS (Pakasir Payment Gateway)** yang telah diperkeras (*hardened webhook*), notifikasi pesanan **WhatsApp**, serta validasi registrasi pelanggan berbasis **Geolocation (Haversine Region Lock)**.

---

## Fitur Utama

### 1. E-Commerce Pelanggan (`customer/`)
- **Katalog Publik & Pencarian Produk**: Menampilkan produk tersedia beserta harga **eceran** dan **grosir** otomatis (pembelian `>= 10` item menggunakan harga grosir).
- **Keranjang & Checkout**: Mendukung metode pengambilan (*Ambil di tempat* / *Antar ke alamat*) dan metode pembayaran **COD** atau **QRIS**.
- **Integrasi Pembayaran QRIS & Webhook Hardened**: Pembayaran QRIS terhubung ke Pakasir Payment Gateway dengan verifikasi sisi server (`pakasir_verify_payment_completed()`), autentikasi *webhook secret* menggunakan `hash_equals()`, serta pembaruan stok atomik (`SELECT ... FOR UPDATE` + transaksi database).
- **Notifikasi Pesanan WhatsApp**: Pembuatan pesan rincian pesanan terformat otomatis melalui tautan `wa.me`.
- **Geolocation Region Lock**: Validasi koordinat GPS menggunakan rumus *Haversine* saat pendaftaran pelanggan baru (`includes/region_lock.php`).

### 2. Dashboard Admin & POS Kasir (`admin/`)
- **Kasir (Point of Sale)**: Transaksi langsung dengan pilihan harga eceran/grosir, pembuatan order QRIS + *polling* status bayar, pengurangan stok otomatis, dan **cetak struk thermal 80mm** (`admin/print_receipt.php`).
- **Manajemen Produk, Pelanggan & Pesanan**: CRUD produk, persetujuan registrasi pelanggan (`pending` / `confirmed` / `rejected`), konfirmasi pesanan masuk, serta laporan penjualan & riwayat transaksi.
- **Dashboard Monitoring WAF (`admin/waf_monitor.php`)**:
  - Visualisasi statistik serangan dan latensi inferensi menggunakan **Chart.js**.
  - Toggle modul proteksi secara *real-time* (`USE_ML_WAF`, `USE_CSRF_WAF`, `USE_BRUTEFORCE_WAF`).
  - Riwayat log serangan dari database (`waf_logs`) dengan fallback log lokal.

### 3. Arsitektur Keamanan & Hybrid WAF (`waf/` & `includes/`)
- **ML-Based Payload Inspection (`waf/waf.php`)**: Mengirim payload permintaan HTTP ke layanan API *Machine Learning* untuk mendeteksi serangan injeksi (SQL Injection, XSS, dll.) dan memblokir IP penyerang sementara secara otomatis.
- **Proteksi CSRF Terpusat (`includes/csrf.php`)**: Token CSRF berbasis sesi dengan validasi `hash_equals()` pada permintaan `POST`.
- **Proteksi Brute Force & Rate Limiting (`includes/brute_force.php`)**: Pembatasan frekuensi request per IP (>5 request / 60 detik) dengan penyimpanan blokir pada MySQL (`waf_blocked_ips`) dan cadangan JSON.
- **Simulasi Before/After (`SECURE_MODE`)**: Mendukung pengalihan mode aman/rentan pada lingkungan pengujian lokal untuk audit keamanan serta dilengkapi skrip *Proof of Concept* di `tools/` (`simulate_fake_payment_attack.php` & `timing_attack_proof.php`).

---

## Teknologi yang Digunakan

- **Backend**: PHP 8+ (PDO MySQL, cURL, Session)
- **Database**: MySQL / MariaDB
- **Frontend**: HTML5, CSS3, Vanilla JavaScript, Chart.js, SweetAlert2, Font Awesome
- **Keamanan**: Custom Inline WAF Middleware, ML Inference API (External REST), CSRF Token, Rate Limiter, Constant-time comparison (`hash_equals`)
- **Integrasi**: Pakasir Payment Gateway (QRIS & Webhook), WhatsApp (`wa.me`), Browser Geolocation API

---

## Struktur Direktori

```text
warung/
├── admin/                  # Dashboard admin, POS kasir, laporan, & WAF monitor
├── assets/                 # Stylesheet dan favicon
├── customer/               # Katalog, keranjang, checkout, profil, & webhook Pakasir
├── database/
│   └── schema.sql          # Skema database MySQL (struktur tabel lengkap)
├── docs/                   # Dokumentasi arsitektur UML, keamanan pembayaran, & diagram (.drawio)
├── includes/               # Modul CSRF, brute force, region lock, Pakasir, WhatsApp, order service
├── tools/                  # Skrip PoC pengujian keamanan (timing attack & fake webhook)
├── uploads/                # Direktori upload gambar produk (diabaikan oleh Git)
├── waf/                    # Middleware WAF, logger, & direktori log
├── config.example.php      # Template konfigurasi (salin menjadi config.php)
├── login.php               # Autentikasi admin & customer
├── signup.php              # Pendaftaran customer dengan validasi GPS & WhatsApp
└── setup_waf_db.php        # Inisialisasi tabel WAF (waf_logs & waf_blocked_ips)
```

---

## Cara Menjalankan di Lokal

1. **Clone repository**
   ```bash
   git clone https://github.com/theka-boop/warung.git
   cd warung
   ```

2. **Siapkan database**
   - Buat database baru atau jalankan skrip SQL berikut di MySQL/MariaDB:
     ```bash
     mysql -u root -p < database/schema.sql
     ```
   - Anda juga dapat menjalankan `php setup_waf_db.php` untuk memastikan tabel dan indeks WAF terbentuk.

3. **Konfigurasi aplikasi**
   - Salin `config.example.php` menjadi `config.php`:
     ```bash
     cp config.example.php config.php
     ```
   - Sesuaikan kredensial database, nomor WhatsApp admin, API key/slug Pakasir, `pakasir_webhook_secret`, serta `waf_ml_api_url` (jika menggunakan layanan ML WAF).
   - Pastikan `SECURE_MODE` bernilai `true` untuk penggunaan normal.

4. **Jalankan server lokal**
   - Letakkan proyek di document root web server (mis. `C:\laragon\www\warung` atau `htdocs/warung`), atau jalankan PHP built-in server:
     ```bash
     php -S localhost:8000
     ```
   - Akses aplikasi melalui `http://localhost/warung` (atau `http://localhost:8000`).

---

## Dokumentasi & Diagram

- [Dokumentasi Arsitektur Sistem WAF (UML)](docs/arsitektur_waf_uml.md)
- [Laporan WAF, Log Serangan & Mitigasi](docs/LAPORAN_WAF_DAN_LOG_SERANGAN.md)
- [Analisis Keamanan Pembayaran Pakasir](docs/KEAMANAN_PEMBAYARAN.md)
- [Panduan Activity Diagram](README_ACTIVITY_DIAGRAM.md) | [BPMN](README_BPMN.md) | [Flowchart](README_FLOWCHART.md)
