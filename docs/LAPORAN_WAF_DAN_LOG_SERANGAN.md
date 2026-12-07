# Laporan WAF — Log Serangan, Jenis Ancaman, dan Celah Keamanan

**Aplikasi:** Sistem Warung (PHP + MySQL)  
**Komponen keamanan:** `waf/waf.php` (rule-based + ML), `waf/csrf.php`, `waf/brute_force.php`, hardening pembayaran Pakasir  
**Lokasi log:**
- `waf/logs/waf.log` — blokir WAF (CSRF, brute force, ML)
- `waf/logs/payment_security.log` — serangan / percobaan manipulasi pembayaran

---

## 1. Alasan membuat WAF

Aplikasi warung menangani **login pelanggan/admin**, **form POST** (keranjang, checkout), **input pencarian**, dan **pembayaran QRIS**. Tanpa lapisan pertahanan di depan (`config.php` → `waf/waf.php`), aplikasi rentan terhadap:

1. **SQL Injection** pada form login — membaca/mengubah data user.
2. **Cross-Site Scripting (XSS)** pada parameter `search` — skrip jahat di browser korban.
3. **Cross-Site Request Forgery (CSRF)** — memaksa user login menjalankan aksi (tambah keranjang, checkout) tanpa sadar.
4. **Brute force** — menebak password login dengan banyak percobaan.
5. **Manipulasi pembayaran** — webhook palsu menandai order sudah dibayar.

WAF dibuat untuk **mendeteksi, memblokir, dan mencatat** percobaan tersebut sebelum mencapai logika bisnis aplikasi, serta sebagai **bukti audit** (log bertimestamp + IP + payload).

---

## 2. Arsitektur pertahanan

```mermaid
flowchart LR
    subgraph client [Pelaku / Browser]
        A[Request HTTP]
    end
    subgraph waf [WAF - config.php]
        B[CSRF Token]
        C[Brute Force Counter]
        D[ML Predict :5000]
    end
    subgraph app [Aplikasi Warung]
        E[login / katalog / checkout]
    end
    subgraph payment [Pembayaran]
        F[pakasir_webhook.php]
        G[Verifikasi API Pakasir]
    end
    A --> B
    B -->|lolos| C
    C -->|lolos| D
    D -->|lolos| E
    A --> F
    F --> G
```

| Lapisan | File | Fungsi |
|---------|------|--------|
| Global WAF | `waf/waf.php` | Dipanggil dari `config.php` setiap request |
| CSRF | `waf/csrf.php` | Token session + validasi POST form |
| Brute force | `waf/brute_force.php` | >5 request / 60 detik per IP (login/signup) |
| ML WAF | Server `127.0.0.1:5000` | Klasifikasi payload injection (login/signup POST) |
| Pembayaran | `customer/pakasir_webhook.php` | Secret key + verifikasi API (di luar rule CSRF) |

---

## 3. Jenis serangan, celah, mitigasi, dan contoh log

### 3.1 SQL Injection (SQLi)

| Item | Keterangan |
|------|------------|
| **Jenis serangan** | SQL Injection — OWASP A03:2021 Injection |
| **Tujuan penyerang** | Bypass login (`' OR 1=1 --`), ekstraksi data user |
| **Celah di aplikasi** | Field `username` / `password` di `login.php` dikirim ke query; tanpa WAF/ML, pola SQLi bisa masuk ke prepared statement boundary atau error-based leak (tergantung implementasi) |
| **Titik masuk** | `POST login.php`, `POST signup.php` |
| **Mitigasi WAF** | **BLOCK-ML** — model ML mengklasifikasi payload sebagai serangan |
| **Mitigasi aplikasi** | Prepared statements di `login.php` (sudah ada); WAF sebagai lapisan tambahan |

**Contoh log (`waf/logs/waf.log`):**

```
2026-05-18 09:51:05 | ::1 | BLOCK-ML | {"username":"' OR 1=1 --","password":"tt",...}
2026-05-18 10:05:39 | ::1 | BLOCK-ML | {"username":"\"admin' OR '1'='1' --\"","password":"\"randompassword\"",...}
2026-05-20 04:01:03 | ::1 | BLOCK-ML | {"username":"select * from users where id  =  1 or \\.<\\ or 1  =  1 -- 1","password":"rani321",...}
```

**Payload contoh:** `' OR 1=1 --`, `admin' OR '1'='1' --`, `SELECT * FROM users WHERE ...`

---

### 3.2 Cross-Site Scripting (XSS)

| Item | Keterangan |
|------|------------|
| **Jenis serangan** | Stored/Reflected XSS — OWASP A03:2021 Injection |
| **Tujuan penyerang** | Menjalankan JavaScript di browser korban (cookie stealing, deface, phishing) |
| **Celah di aplikasi** | Parameter GET `search` di `customer/katalog.php` ditampilkan ke halaman tanpa sanitasi ketat di sisi WAF |
| **Titik masuk** | `GET katalog.php?search=...` |
| **Mitigasi WAF** | **BLOCK-ML** (saat ML dijalankan pada semua request; sekarang ML dibatasi login — XSS search perlu `htmlspecialchars` di view) |
| **Mitigasi aplikasi** | `htmlspecialchars()` saat output (disarankan di katalog) |

**Contoh log:**

```
2026-05-18 10:03:20 | ::1 | BLOCK-ML | {"search":"<script>alert(1)<\/script>)"}
2026-05-18 10:03:23 | ::1 | BLOCK-ML | {"search":"<script>alert(1)<\/script>)"}
```

**Payload contoh:** `<script>alert(1)</script>`

---

### 3.3 Cross-Site Request Forgery (CSRF)

| Item | Keterangan |
|------|------------|
| **Jenis serangan** | CSRF — OWASP A01:2021 Broken Access Control |
| **Tujuan penyerang** | Memaksa browser korban yang sudah login mengirim POST (tambah keranjang, checkout) dari situs jahat |
| **Celah di aplikasi** | Form POST tanpa `csrf_token` — WAF mewajibkan token, form lama tidak mengirimnya |
| **Titik masuk** | `POST customer/add_to_cart.php`, `POST checkout.php`, dll. |
| **Mitigasi WAF** | **BLOCK-CSRF** jika `$_POST['csrf_token']` tidak cocok dengan `$_SESSION['csrf_token']` |
| **Mitigasi aplikasi** | `csrf_field()` di setiap form POST |

**Contoh log (request legitimate yang terblokir sebelum token ditambahkan):**

```
2026-05-20 11:48:40 | ::1 | BLOCK-CSRF | {"id":"160","quantity":"1"}
2026-05-20 11:54:54 | ::1 | BLOCK-CSRF | {"id":"115","quantity":"1"}
2026-05-20 12:26:45 | ::1 | BLOCK-CSRF | {"id":"115","quantity":"1"}
```

**Celah spesifik:** `customer/katalog.php` form tambah keranjang hanya mengirim `quantity`, tanpa `csrf_token` → WAF benar memblokir; ini bukti WAF bekerja, bukan serangan eksternal.

**Setelah perbaikan:** Form menyertakan `<?= csrf_field() ?>` — request sah lolos.

---

### 3.4 Brute Force / Rate Abuse

| Item | Keterangan |
|------|------------|
| **Jenis serangan** | Brute force credential stuffing — OWASP A07:2021 Identification and Authentication Failures |
| **Tujuan penyerang** | Menebak username/password dengan banyak percobaan login |
| **Celah (versi awal WAF)** | `is_bruteforce()` menghitung **semua** request lewat `config.php`, termasuk polling `cart_count` setiap 3 detik |
| **Titik masuk** | Awalnya: semua halaman; sekarang: hanya `POST login.php` & `signup.php` |
| **Mitigasi WAF** | **BLOCK-BRUTEFORCE** — lebih dari 5 request dalam 60 detik per IP |
| **File aturan** | `waf/brute_force.php`, counter di `waf/blocked_ips.json` |

**Contoh log — percobaan login berulang:**

```
2026-05-18 09:35:34 | ::1 | BLOCK-BRUTEFORCE | {"username":"bsfbsfb","password":"sfbsbsfb",...}
2026-05-18 09:35:49 | ::1 | BLOCK-BRUTEFORCE | {"username":"bfsbfsb","password":"bsfbsfb",...}
```

**Contoh log — false positive (polling API, sebelum perbaikan):**

```
2026-05-20 11:48:08 | ::1 | BLOCK-BRUTEFORCE | {"type":"cart_count"}
2026-05-20 11:48:11 | ::1 | BLOCK-BRUTEFORCE | {"type":"cart_count"}
```

**Celah desain:** Brute force terpasang global → fitur sah `api/get_data.php?type=cart_count` ikut terhitung. **Perbaikan:** brute force hanya di endpoint autentikasi.

---

### 3.5 False positive ML pada transaksi sah

| Item | Keterangan |
|------|------------|
| **Bukan serangan** | Request normal tambah keranjang dengan CSRF valid |
| **Gejala** | **BLOCK-ML** pada payload `id`, `quantity`, `csrf_token` |
| **Celah desain** | ML dijalankan pada **semua POST**, model menganggap pola tertentu sebagai ancaman |
| **Perbaikan** | ML hanya pada `login.php` & `signup.php`; endpoint keranjang di-whitelist |

**Contoh log:**

```
2026-05-20 12:28:14 | ::1 | BLOCK-ML | {"id":"160","csrf_token":"16d43...","quantity":"1"}
2026-05-20 12:33:55 | ::1 | BLOCK-ML | {"id":"160","csrf_token":"16d43...","quantity":"1"}
```

---

### 3.6 Manipulasi pembayaran (Business Logic / Webhook Spoofing)

| Item | Keterangan |
|------|------------|
| **Jenis serangan** | **Webhook spoofing** + **payment status manipulation** (bukan bagian WAF klasik, tetapi ancaman kritis aplikasi) |
| **Tujuan penyerang** | Order status `paid` tanpa transfer uang → barang dikirim / stok berkurang |
| **Celah (sebelum hardening)** | `customer/pakasir_webhook.php` menerima POST JSON tanpa secret; verifikasi API **fail-open** (jika API null, tetap `complete_order_payment()`) |
| **Titik masuk** | `POST customer/pakasir_webhook.php` |
| **Celah tambahan** | `checkout_success.php?order_id=WRN...` — user bisa klik redirect tanpa bayar (hanya UI jika DB belum update) |
| **Mitigasi** | Secret `?key=`, `pakasir_verify_payment_completed()`, hanya order QRIS, log `payment_security.log` |

**Simulasi serangan:** `php tools/simulate_fake_payment_attack.php WRN000115 50000`

**Contoh log (`waf/logs/payment_security.log`):**

```
2026-05-20 13:05:44 | ::1 | WEBHOOK_UNAUTHORIZED | {"uri":"/warung/customer/pakasir_webhook.php"}
2026-05-20 13:05:44 | ::1 | WEBHOOK_UNAUTHORIZED | {"uri":"/warung/customer/pakasir_webhook.php?key=attacker-fake-key"}
```

**Payload serangan (ditolak setelah perbaikan):**

```json
{
  "project": "Warung",
  "order_id": "WRN000115",
  "amount": 50000,
  "status": "completed"
}
```

---

## 4. Ringkasan mapping: Log → Jenis serangan → Celah

| Kode log | Jenis serangan (IST) | Celah utama | File terkait |
|----------|----------------------|-------------|--------------|
| `BLOCK-ML` | SQLi, XSS (injection) | Input login/search tidak difilter | `login.php`, `katalog.php` |
| `BLOCK-CSRF` | CSRF | Form POST tanpa token session | `add_to_cart.php`, form di `katalog.php` |
| `BLOCK-BRUTEFORCE` | Brute force / rate limit | Banyak percobaan login / desain counter global | `login.php`, `waf/brute_force.php` |
| `WEBHOOK_UNAUTHORIZED` | Payment fraud / webhook spoof | Webhook tanpa autentikasi | `pakasir_webhook.php` |

---

## 5. Format log WAF (untuk analisis)

Setiap baris di `waf/logs/waf.log`:

```
[TIMESTAMP] | [IP] | [HASIL] | [PAYLOAD JSON]
```

| Field | Contoh | Arti |
|-------|--------|------|
| TIMESTAMP | `2026-05-20 12:26:45` | Waktu kejadian |
| IP | `::1` | Alamat pelaku (localhost saat uji) |
| HASIL | `BLOCK-CSRF` | Keputusan WAF |
| PAYLOAD | `{"id":"115","quantity":"1"}` | Data request (`$_REQUEST`) |

---

## 6. Kesimpulan untuk laporan / presentasi

1. **WAF diperlukan** karena aplikasi e-commerce warung memiliki banyak titik masuk (login, form, API polling, pembayaran).
2. **Log nyata** di `waf/logs/waf.log` membuktikan percobaan **SQLi**, **XSS**, **CSRF**, dan **brute force** pernah terjadi atau terdeteksi.
3. **Celah terbesar bisnis:** manipulasi webhook pembayaran — ditangani di lapisan Pakasir + `payment_security.log`, melengkapi WAF.
4. **Perbaikan iteratif:** false positive (cart_count, ML pada keranjang) menunjukkan WAF perlu aturan kontekstual (per-endpoint), tidak hanya global.

**Kutipan untuk abstrak/laporan:**

> *"Web Application Firewall pada proyek warung mengintegrasikan validasi CSRF berbasis session, pembatasan laju percobaan login (brute force), dan deteksi injection berbasis machine learning pada endpoint autentikasi. Log serangan menunjukkan blokir terhadap payload SQL injection dan XSS, serta percobaan manipulasi webhook pembayaran yang ditolak setelah hardening verifikasi API Pakasir."*

---

## 7. Cara menghasilkan log baru (uji laboratorium)

| Uji | Cara | Log yang diharapkan |
|-----|------|---------------------|
| SQLi | Login dengan username `' OR 1=1 --` | `BLOCK-ML` |
| XSS | `katalog.php?search=<script>alert(1)</script>` | `BLOCK-ML` (jika ML aktif di GET) atau sanitasi view |
| CSRF | POST `add_to_cart.php` tanpa token | `BLOCK-CSRF` |
| Brute force | Login salah >5x dalam 1 menit | `BLOCK-BRUTEFORCE` |
| Bayar palsu | `php tools/simulate_fake_payment_attack.php WRN000xxx AMOUNT` | `WEBHOOK_UNAUTHORIZED` |

---

*Dokumen ini dapat dilampirkan sebagai bukti pendukung implementasi WAF pada sistem warung.*
