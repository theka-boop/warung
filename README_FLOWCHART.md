# Flowchart Alur Bisnis Kasir dan Pemesanan Daring

File ini berisi flowchart untuk **Bab 3** yang menggambarkan:
1. **Alur Bisnis Kasir (Point of Sale)**
2. **Alur Bisnis Pemesanan Daring**

## Cara Membuka Flowchart

1. Buka browser dan kunjungi [https://app.diagrams.net/](https://app.diagrams.net/) (Draw.io)
2. Klik **File** → **Open from** → **Device**
3. Pilih file `flowchart_kasir_dan_pemesanan.drawio`
4. Flowchart akan terbuka dan siap untuk dilihat atau diedit

## 1. Alur Bisnis Kasir (Point of Sale)

### Deskripsi Proses:
Flowchart ini menggambarkan proses transaksi yang dilakukan admin melalui sistem kasir (POS) untuk penjualan langsung di toko.

### Langkah-langkah:

1. **Mulai Transaksi Kasir**
   - Admin membuka halaman kasir

2. **Buka Halaman Kasir**
   - Sistem menampilkan daftar produk yang tersedia

3. **Pilih Produk dari Daftar**
   - Admin memilih produk yang akan dijual

4. **Produk Ditambahkan ke Keranjang?**
   - **Ya**: Lanjut ke pemilihan tipe harga
   - **Tidak**: Kembali ke pilih produk

5. **Pilih Tipe Harga**
   - **Eceran**: Menggunakan harga eceran
   - **Grosir**: Menggunakan harga grosir

6. **Tambah ke Keranjang**
   - Produk ditambahkan ke keranjang dengan harga sesuai tipe

7. **Tambah Produk Lain?**
   - **Ya**: Kembali ke pilih produk
   - **Tidak**: Lanjut ke proses transaksi

8. **Klik Proses Transaksi**
   - Admin mengkonfirmasi transaksi

9. **Simpan Transaksi ke Database**
   - Data transaksi disimpan ke tabel `transactions`

10. **Update Stok Produk**
    - Stok produk dikurangi sesuai jumlah yang dibeli

11. **Cetak Struk Transaksi**
    - Sistem mencetak struk transaksi

12. **Transaksi Selesai**
    - Proses transaksi kasir selesai

---

## 2. Alur Bisnis Pemesanan Daring

### Deskripsi Proses:
Flowchart ini menggambarkan proses pemesanan produk oleh customer melalui sistem online, mulai dari login hingga pengiriman pesan ke WhatsApp admin.

### Langkah-langkah:

1. **Customer Login**
   - Customer melakukan login ke sistem

2. **Buka Halaman Katalog Produk**
   - Customer melihat daftar produk yang tersedia

3. **Pilih Produk yang Ingin Dibeli**
   - Customer memilih produk dari katalog

4. **Cek Stok Produk**
   - Sistem mengecek ketersediaan stok
   - **Stok Tersedia**: Lanjut ke tambah keranjang
   - **Stok Tidak Cukup**: Kembali ke pilih produk

5. **Tambah Produk ke Keranjang**
   - Produk ditambahkan ke session keranjang

6. **Tambah Produk Lain?**
   - **Ya**: Kembali ke pilih produk
   - **Tidak**: Lanjut ke lihat keranjang

7. **Lihat Keranjang Belanja**
   - Customer melihat ringkasan produk di keranjang

8. **Klik Checkout**
   - Customer memulai proses checkout

9. **Pilih Metode Pengiriman**
   - **Antar**: Customer harus mengisi alamat tujuan
   - **Ambil di Tempat**: Langsung lanjut ke simpan order

10. **Isi Alamat Tujuan** (jika pilih Antar)
    - Customer mengisi alamat lengkap untuk pengiriman

11. **Simpan Order ke Database**
    - Order disimpan dengan status "Pending"
    - Data tersimpan di tabel `orders` dan `order_items`

12. **Kirim Pesan ke WhatsApp Admin**
    - Sistem mengirimkan detail pesanan ke WhatsApp admin
    - Berisi: daftar produk, jumlah, total, metode pengiriman, alamat (jika antar)

13. **Kosongkan Keranjang**
    - Session keranjang dikosongkan setelah order dibuat

14. **Menunggu Konfirmasi Admin**
    - Customer menunggu admin mengkonfirmasi pesanan
    - Admin akan memproses pesanan melalui sistem admin

### Proses Admin Setelah Pesanan Masuk:

15. **Admin Menerima Notifikasi WhatsApp**
    - Admin menerima notifikasi pesanan baru melalui WhatsApp

16. **Admin Buka Halaman Daftar Pesanan**
    - Admin membuka halaman manajemen pesanan di sistem

17. **Admin Konfirmasi Pesanan?**
    - **Ya**: Lanjut ke konfirmasi pesanan
    - **Tidak**: Batalkan pesanan

18. **Konfirmasi Pesanan** (Status: Confirmed)
    - Admin mengkonfirmasi pesanan, status berubah menjadi "Confirmed"

19. **Batalkan Pesanan** (Status: Cancelled)
    - Jika admin menolak, pesanan dibatalkan
    - Proses selesai

20. **Pembayaran Diterima?**
    - **Ya**: Lanjut ke proses pembayaran
    - **Belum**: Kembali menunggu pembayaran

21. **Tandai Sudah Dibayar** (Status: Paid)
    - Admin mengkonfirmasi pembayaran sudah diterima
    - Status pesanan berubah menjadi "Paid"

22. **Update Stok Produk**
    - Stok produk dikurangi sesuai jumlah yang dipesan

23. **Buat Transaksi di Database**
    - Data transaksi dibuat di tabel `transactions` dan `transaction_items`

24. **Pesanan Selesai**
    - Proses pemesanan daring selesai
    - Produk siap dikirim atau diambil customer

---

## Legenda Flowchart

### Bentuk Simbol:

- **Oval (Elips)** - **Start/End**: Titik awal dan akhir proses
  - Warna hijau = Start/End normal
  - Warna merah = End dengan kondisi khusus

- **Rectangle (Persegi Panjang)** - **Process**: Proses/langkah yang dilakukan
  - Warna kuning = Aktivitas/proses

- **Diamond (Belah Ketupat)** - **Decision**: Keputusan/percabangan
  - Warna biru = Titik keputusan
  - Biasanya memiliki label "Ya" dan "Tidak"

- **Panah** - **Flow**: Alur proses dari satu langkah ke langkah berikutnya
  - Panah hitam = Alur normal
  - Label pada panah = Kondisi/keputusan

---

## Catatan Penting untuk Penulisan Bab 3

### Untuk Alur Bisnis Kasir:
- Fokus pada proses transaksi langsung di toko
- Jelaskan perbedaan harga eceran dan grosir
- Sebutkan bahwa stok otomatis terupdate setelah transaksi
- Struk dicetak setelah transaksi selesai

### Untuk Alur Bisnis Pemesanan Daring:
- Fokus pada proses pemesanan online oleh customer
- Jelaskan validasi stok sebelum menambah ke keranjang
- Sebutkan dua metode pengiriman (Antar dan Ambil di Tempat)
- Order disimpan dengan status "Pending" menunggu konfirmasi admin
- Integrasi dengan WhatsApp untuk notifikasi admin
- **Proses Admin Lengkap**: 
  - Admin menerima notifikasi → Lihat pesanan → Konfirmasi/Batalkan
  - Jika dikonfirmasi → Cek pembayaran → Update stok → Buat transaksi → Selesai
  - Status pesanan: Pending → Confirmed → Paid → Selesai

---

## Tips Menggunakan Flowchart

1. **Untuk Presentasi**: Export flowchart sebagai gambar (PNG/JPG) dengan resolusi tinggi
2. **Untuk Dokumen**: Export sebagai PDF atau SVG untuk kualitas terbaik
3. **Edit Flowchart**: Buka di Draw.io untuk menyesuaikan warna, font, atau layout
4. **Tambahkan Detail**: Bisa menambahkan catatan atau deskripsi pada setiap proses

---

## Format Export yang Disarankan

- **PNG**: Untuk dokumen Word/PowerPoint (resolusi tinggi)
- **PDF**: Untuk dokumen final (kualitas vektor)
- **SVG**: Untuk web atau dokumen yang memerlukan scaling
- **JPG**: Alternatif PNG dengan ukuran lebih kecil

---

**File Flowchart**: `flowchart_kasir_dan_pemesanan.drawio`  
**Format**: Draw.io XML  
**Kompatibilitas**: Draw.io / diagrams.net
