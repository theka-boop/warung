# Keamanan Pembayaran Pakasir

## Simulasi serangan: bayar palsu

Penyerang bisa mencoba menandai order sebagai **paid** tanpa transfer uang.

### Vektor 1: Webhook palsu (KRITIS — sudah ditambal)

**Sebelum perbaikan:** Siapa saja bisa `POST` ke `pakasir_webhook.php` dengan JSON:

```json
{
  "project": "Warung",
  "order_id": "WRN000115",
  "amount": 50000,
  "status": "completed"
}
```

Jika verifikasi API gagal/null, sistem tetap memanggil `complete_order_payment()` → stok berkurang, status **paid**.

**Setelah perbaikan:**

1. Wajib `?key=` rahasia (`pakasir_webhook_secret` di `config.php`)
2. Wajib `pakasir_verify_payment_completed()` ke API Pakasir
3. Hanya order **QRIS** yang bisa diselesaikan via webhook
4. Log di `waf/logs/payment_security.log`

### Vektor 2: Manipulasi URL redirect

User membuka `checkout_success.php?order_id=WRN000115` tanpa bayar.

**Mitigasi:** Status DB hanya diupdate jika API Pakasir mengembalikan `status: completed`.

### Vektor 3: Tebak order_id

Format `WRN000115` bisa ditebak. Mitigasi: verifikasi amount + API + webhook secret.

---

## Menjalankan simulasi (localhost)

```bash
php tools/simulate_fake_payment_attack.php WRN000115 50000
```

Ganti `WRN000115` dan nominal sesuai order pending QRIS Anda.

---

## Konfigurasi wajib

1. `config.php` → set `$pakasir_webhook_secret` (string acak panjang)
2. Dashboard Pakasir → Webhook URL:

```
http://localhost/warung/customer/pakasir_webhook.php?key=RAHASIA_ANDA
```

3. Jangan commit `config.php` dengan API key ke repo publik.
