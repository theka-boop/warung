# Diagram BPMN Alur Bisnis Warung

File ini berisi diagram BPMN (Business Process Model and Notation) yang menggambarkan alur proses bisnis sistem warung.

## Cara Membuka Diagram

1. Buka browser dan kunjungi [https://app.diagrams.net/](https://app.diagrams.net/) (Draw.io)
2. Klik **File** → **Open from** → **Device**
3. Pilih file `alur_bisnis_warung.drawio`
4. Diagram akan terbuka dan siap untuk diedit atau dilihat

## Alur Proses yang Digambarkan

### 1. Proses Registrasi Customer
- **Start**: Customer mulai registrasi
- **Task**: Daftar Akun (Sign Up)
- **Gateway**: Menunggu Konfirmasi Admin
- **Message Flow**: Request Approval ke Admin
- **Admin Task**: Review Registrasi Customer
- **Gateway**: Admin memutuskan (Konfirmasi/Tolak)
- **Task**: Konfirmasi Customer atau Tolak Customer
- **Gateway**: Customer Dikonfirmasi?
- **Task**: Login (jika dikonfirmasi)
- **End**: Registrasi Ditolak (jika ditolak)

### 2. Proses Pemesanan Online (Customer)
- **Start**: Customer melihat katalog
- **Task**: Lihat Katalog Produk
- **Gateway**: Tambah ke Keranjang?
- **Task**: Tambah ke Keranjang
- **Task**: Lihat Keranjang
- **Task**: Checkout
- **Task**: Kirim Pesan WhatsApp
- **Message Flow**: Order Created (Status: Pending) ke Admin

### 3. Proses Manajemen Pesanan (Admin)
- **Task**: Lihat Daftar Pesanan
- **Gateway**: Konfirmasi Pesanan?
- **Task**: Konfirmasi Pesanan atau Batalkan Pesanan
- **Message Flow**: Order Confirmed
- **Gateway**: Pembayaran Diterima?
- **Task**: Tandai Sudah Dibayar
- **Task**: Update Stok Produk
- **Task**: Buat Transaksi
- **End**: Pesanan Selesai

### 4. Proses Point of Sale (POS) - Admin
- **Start**: Mulai POS
- **Task**: Pilih Produk (Kasir)
- **Gateway**: Tipe Harga? (Eceran/Grosir)
- **Task**: Proses Transaksi (POS)
- **Task**: Cetak Struk
- **Flow**: Update Stok Produk

### 5. Proses Manajemen Produk (Admin)
- **Start**: Kelola Produk
- **Gateway**: Aksi? (Tambah/Edit/Hapus)
- **Task**: Tambah Produk, Edit Produk, atau Hapus Produk
- **End**: Product Management Complete

## Legenda BPMN

- **Start Event** (Lingkaran hijau): Titik awal proses
- **End Event** (Lingkaran merah/hijau): Titik akhir proses
- **Task** (Kotak bulat kuning): Aktivitas/tugas yang dilakukan
- **Gateway** (Diamond biru): Keputusan atau percabangan
- **Sequence Flow** (Panah hitam): Alur normal dalam satu pool
- **Message Flow** (Panah putus-putus): Komunikasi antar pool (Customer ↔ Admin)
- **Pool** (Kotak besar):
  - **Customer** (Biru): Semua aktivitas customer
  - **Admin** (Hijau): Semua aktivitas admin

## Catatan Penting

1. **Message Flow** menunjukkan komunikasi antara Customer dan Admin
2. Semua proses admin berada di pool hijau (Admin)
3. Semua proses customer berada di pool biru (Customer)
4. Gateway menunjukkan titik keputusan dalam proses
5. End Event menunjukkan akhir dari suatu proses

## Edit Diagram

Anda dapat mengedit diagram di Draw.io dengan:
- Menambahkan elemen baru
- Mengubah label
- Menyesuaikan posisi
- Menambahkan warna atau styling
- Menambahkan proses baru

Setelah selesai, simpan file dengan format `.drawio` atau export sebagai gambar (PNG, JPG, SVG, PDF).
