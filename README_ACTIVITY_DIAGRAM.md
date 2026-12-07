# Diagram Aktivitas (Activity Diagram) Alur Bisnis Warung

Dokumen ini berisi daftar dan rancangan **Activity Diagram (Diagram Aktivitas)** untuk menggambarkan alur proses bisnis pada sistem Warung. Sesuai dengan spesifikasi sistem, seluruh alur yang dirancang berfokus pada **proses bisnis inti (Core Business Logic)** dan **tidak menyertakan modul WAF (Web Application Firewall)**.

Setiap diagram aktivitas di bawah ini dimodelkan menggunakan standar UML dengan swimlane (partisi aktor) dan ditulis menggunakan sintaks **Mermaid.js** agar dapat dirender secara visual langsung di dalam file Markdown.

---

## Cara Melihat / Render Diagram

Diagram di bawah ini ditulis menggunakan format **Mermaid**. Anda dapat melihat diagram secara visual dengan cara:
1. **GitHub/GitLab**: File `.md` ini akan otomatis merender diagram jika diunggah ke repositori GitHub atau GitLab.
2. **VS Code**: Install ekstensi **Markdown Preview Mermaid Support** atau **Mermaid Preview**, lalu buka *Markdown Preview* (`Ctrl + Shift + V`).
3. **Mermaid Live Editor**: Salin kode di dalam blok ` ```mermaid ` dan tempelkan ke situs online [Mermaid Live Editor](https://mermaid.live).

---

## Daftar Activity Diagram yang Dibuat

1. [Activity Diagram 1: Registrasi Customer (Pendaftaran Akun Baru)](#1-registrasi-customer-pendaftaran-akun-baru)
2. [Activity Diagram 2: Pemesanan Online (Belanja Produk oleh Customer)](#2-pemesanan-online-belanja-produk-oleh-customer)
3. [Activity Diagram 3: Manajemen & Konfirmasi Pesanan (Oleh Admin)](#3-manajemen--konfirmasi-pesanan-oleh-admin)
4. [Activity Diagram 4: Point of Sale / POS (Kasir Langsung di Toko oleh Admin)](#4-point-of-sale--pos-kasir-langsung-di-toko-oleh-admin)
5. [Activity Diagram 5: Manajemen Data Produk (Oleh Admin)](#5-manajemen-data-produk-oleh-admin)
6. [Activity Diagram 6: Manajemen Data Customer (Oleh Admin)](#6-manajemen-data-customer-oleh-admin)
7. [Activity Diagram 7: Laporan Penjualan (Oleh Admin)](#7-laporan-penjualan-oleh-admin)

---

## 1. Registrasi Customer (Pendaftaran Akun Baru)

### Deskripsi Proses:
Menggambarkan proses pendaftaran akun customer baru. Akun yang baru dibuat tidak langsung aktif, melainkan masuk ke status *Pending* terlebih dahulu untuk ditinjau dan disetujui (di-approve) oleh Admin sebelum dapat digunakan untuk login.

### Representasi Visual (Mermaid):
```mermaid
flowchart TD
    %% Subgraphs untuk Swimlanes
    subgraph Customer [Customer]
        Start([Mulai]) --> AksesDaftar[Akses Halaman Sign Up]
        AksesDaftar --> IsiForm[Isi Form Registrasi]
        IsiForm --> KlikDaftar[Klik Tombol Sign Up]
        Login[Login ke Sistem] --> Selesai([Selesai])
    end

    subgraph Sistem [Sistem]
        KlikDaftar --> Validasi{Validasi Input?}
        Validasi -- Tidak --> TampilkanError[Tampilkan Pesan Error]
        TampilkanError --> IsiForm
        
        Validasi -- Ya --> SimpanPending[Simpan Akun Baru dengan Status 'Pending']
        SimpanPending --> NotifAdmin[Kirim Request Approval ke Admin]
        
        UbahAktif[Ubah Status Akun Jadi 'Aktif'] --> KirimNotifSukses[Kirim Notifikasi Sukses]
        KirimNotifSukses --> Login
        
        UbahTolak[Hapus / Tolak Registrasi] --> KirimNotifTolak[Kirim Notifikasi Penolakan]
        KirimNotifTolak --> SelesaiTolak([Registrasi Ditolak])
    end

    subgraph Admin [Admin]
        NotifAdmin --> ReviewRegistrasi[Review Data Pendaftaran Customer]
        ReviewRegistrasi --> Keputusan{Keputusan Admin?}
        Keputusan -- Setujui --> UbahAktif
        Keputusan -- Tolak --> UbahTolak
    end

    %% Styling Diagram agar Premium
    classDef startEnd fill:#2ecc71,stroke:#27ae60,stroke-width:2px,color:#fff;
    classDef process fill:#f1c40f,stroke:#f39c12,stroke-width:2px,color:#333;
    classDef decision fill:#3498db,stroke:#2980b9,stroke-width:2px,color:#fff;
    classDef reject fill:#e74c3c,stroke:#c0392b,stroke-width:2px,color:#fff;

    class Start,Selesai startEnd;
    class AksesDaftar,IsiForm,KlikDaftar,SimpanPending,NotifAdmin,ReviewRegistrasi,UbahAktif,UbahTolak,KirimNotifSukses,KirimNotifTolak,Login process;
    class Validasi,Keputusan decision;
    class SelesaiTolak reject;
```

### Langkah-langkah Alur:
1. **Customer** mengakses halaman Sign Up dan mengisi formulir (nama, username, password, nomor HP, alamat).
2. **Sistem** melakukan validasi format input. Jika tidak valid, menampilkan pesan error.
3. Jika valid, **Sistem** menyimpan data ke database dengan status akun `Pending` dan memunculkan notifikasi/request approval bagi Admin.
4. **Admin** meninjau data pendaftaran tersebut melalui menu kelola customer.
5. **Admin** menentukan keputusan:
   - **Tolak**: Akun dibatalkan/dihapus, sistem mengirimkan notifikasi penolakan.
   - **Setujui**: Status akun diubah menjadi `Aktif`, customer mendapatkan notifikasi sukses dan bisa melakukan **Login**.

---

## 2. Pemesanan Online (Belanja Produk oleh Customer)

### Deskripsi Proses:
Menggambarkan alur aktivitas customer yang terdaftar saat melakukan belanja produk secara online mulai dari membuka katalog, memasukkan ke keranjang dengan pengecekan stok, melakukan checkout, hingga mengirimkan rincian pesanan ke WhatsApp Admin.

### Representasi Visual (Mermaid):
```mermaid
flowchart TD
    subgraph Customer [Customer]
        Start([Mulai]) --> Login[Login Akun]
        Login --> LihatKatalog[Lihat Katalog Produk]
        LihatKatalog --> PilihProduk[Pilih Produk]
        
        TanyaTambah{Tambah Produk Lain?}
        TanyaTambah -- Ya --> LihatKatalog
        TanyaTambah -- Tidak --> BukaKeranjang[Buka Keranjang Belanja]
        
        BukaKeranjang --> Checkout[Klik Checkout]
        Checkout --> PilihPengiriman{Metode Pengiriman?}
        
        PilihPengiriman -- Antar --> IsiAlamat[Isi Alamat Pengiriman]
        PilihPengiriman -- Ambil Di Tempat --> KonfirmasiOrder[Konfirmasi & Buat Order]
        
        IsiAlamat --> KonfirmasiOrder
        
        KirimWA[Kirim Rincian Order via WhatsApp ke Admin] --> Selesai([Selesai - Menunggu Konfirmasi])
    end

    subgraph Sistem [Sistem]
        PilihProduk --> CekStok{Cek Stok Produk?}
        CekStok -- Tidak Cukup --> NotifStok[Tampilkan 'Stok Tidak Cukup']
        NotifStok --> LihatKatalog
        
        CekStok -- Cukup --> TambahKeranjang[Tambahkan ke Session Keranjang]
        TambahKeranjang --> TanyaTambah
        
        KonfirmasiOrder --> SimpanOrder[Simpan Order ke DB dengan Status 'Pending']
        SimpanOrder --> PotongStokSementara[Reservasi / Kunci Stok Sementara]
        PotongStokSementara --> KosongkanKeranjang[Kosongkan Session Keranjang]
        KosongkanKeranjang --> KirimWA
    end

    classDef startEnd fill:#2ecc71,stroke:#27ae60,stroke-width:2px,color:#fff;
    classDef process fill:#f1c40f,stroke:#f39c12,stroke-width:2px,color:#333;
    classDef decision fill:#3498db,stroke:#2980b9,stroke-width:2px,color:#fff;

    class Start,Selesai startEnd;
    class Login,LihatKatalog,PilihProduk,BukaKeranjang,Checkout,IsiAlamat,KonfirmasiOrder,KirimWA,TambahKeranjang,NotifStok,SimpanOrder,PotongStokSementara,KosongkanKeranjang process;
    class TanyaTambah,PilihPengiriman,CekStok decision;
```

### Langkah-langkah Alur:
1. **Customer** melakukan login dan masuk ke halaman katalog produk.
2. **Customer** memilih produk dan kuantitasnya.
3. **Sistem** memeriksa sisa stok di database:
   - Jika stok tidak mencukupi, sistem menampilkan notifikasi error.
   - Jika stok mencukupi, produk disimpan ke session keranjang belanja.
4. **Customer** dapat memilih untuk terus berbelanja atau membuka keranjang.
5. Pada halaman keranjang, **Customer** klik checkout dan menentukan metode pengiriman:
   - **Antar**: Customer mengisi formulir alamat pengiriman.
   - **Ambil di Tempat**: Customer dapat langsung memproses order.
6. Setelah konfirmasi, **Sistem** menyimpan pesanan ke database (status `Pending`), memotong stok sementara agar tidak dibeli oleh orang lain, mengosongkan keranjang belanja, dan mengarahkan customer untuk mengirim rincian order ke nomor WhatsApp **Admin**.

---

## 3. Manajemen & Konfirmasi Pesanan (Oleh Admin)

### Deskripsi Proses:
Menggambarkan proses penanganan pesanan online yang masuk oleh Admin. Meliputi verifikasi ketersediaan pesanan, validasi pembayaran transfer atau COD, hingga penyelesaian transaksi secara resmi di dalam sistem.

### Representasi Visual (Mermaid):
```mermaid
flowchart TD
    subgraph Admin [Admin]
        Start([Mulai]) --> TerimaNotif[Terima Notifikasi WA / Cek Daftar Pesanan]
        TerimaNotif --> BukaDetail[Buka Halaman Detail Pesanan]
        BukaDetail --> Konfirmasi{Konfirmasi Pesanan?}
        
        Konfirmasi -- Tidak/Batalkan --> KlikBatal[Klik Batalkan Pesanan]
        Konfirmasi -- Ya/Setujui --> KlikKonfirmasi[Klik Konfirmasi Pesanan]
        
        KlikKonfirmasi --> CekBayar{Pembayaran Diterima?}
        CekBayar -- Belum --> TungguBayar[Menunggu Pembayaran / Follow-up Customer]
        TungguBayar --> CekBayar
        CekBayar -- Ya --> TandaiLunas[Klik Tandai Sudah Dibayar]
    end

    subgraph Sistem [Sistem]
        KlikBatal --> UpdateBatal[Ubah Status Order Jadi 'Cancelled']
        UpdateBatal --> KembalikanStok[Kembalikan Kunci Stok ke Produk]
        KembalikanStok --> SelesaiBatal([Pesanan Dibatalkan])
        
        KlikKonfirmasi --> UpdateConfirmed[Ubah Status Order Jadi 'Confirmed']
        
        TandaiLunas --> UpdatePaid[Ubah Status Order Jadi 'Paid']
        UpdatePaid --> PotongStokReal[Kurangi Stok Produk Secara Permanen]
        PotongStokReal --> CatatTransaksi[Buat Rekaman Transaksi di Tabel Transaksi]
        CatatTransaksi --> SelesaiSukses([Pesanan Selesai])
    end

    classDef startEnd fill:#2ecc71,stroke:#27ae60,stroke-width:2px,color:#fff;
    classDef process fill:#f1c40f,stroke:#f39c12,stroke-width:2px,color:#333;
    classDef decision fill:#3498db,stroke:#2980b9,stroke-width:2px,color:#fff;
    classDef reject fill:#e74c3c,stroke:#c0392b,stroke-width:2px,color:#fff;

    class Start,SelesaiSukses startEnd;
    class TerimaNotif,BukaDetail,KlikBatal,KlikKonfirmasi,TungguBayar,TandaiLunas,UpdateBatal,KembalikanStok,UpdateConfirmed,UpdatePaid,PotongStokReal,CatatTransaksi process;
    class Konfirmasi,CekBayar decision;
    class SelesaiBatal reject;
```

### Langkah-langkah Alur:
1. **Admin** menerima pesan rincian pesanan dari customer via WhatsApp atau memantau daftar pesanan di dashboard admin.
2. **Admin** membuka detail pesanan di panel admin.
3. **Admin** memutuskan untuk menyetujui atau menolak pesanan:
   - **Batal/Tolak**: Sistem mengubah status menjadi `Cancelled` dan mengembalikan stok produk yang sempat dikunci.
   - **Konfirmasi**: Status pesanan berubah menjadi `Confirmed`.
4. Jika status dikonfirmasi, **Admin** memverifikasi bukti pembayaran transfer (atau pembayaran langsung jika COD/di tempat).
5. Setelah pembayaran valid, **Admin** menekan tombol "Tandai Sudah Dibayar".
6. **Sistem** mengubah status pesanan menjadi `Paid`, mengurangi stok produk secara permanen, dan memindahkan rekaman penjualan ke tabel transaksi untuk pelaporan.

---

## 4. Point of Sale / POS (Kasir Langsung di Toko oleh Admin)

### Deskripsi Proses:
Menggambarkan alur kasir (POS) di toko fisik ketika Admin melayani transaksi pembelian offline. Admin dapat menginput barang belanjaan, memilih skema harga (eceran/grosir), memproses pembayaran tunai, memperbarui stok secara instan, serta mencetak struk belanja fisik.

### Representasi Visual (Mermaid):
```mermaid
flowchart TD
    subgraph Admin [Admin / Kasir]
        Start([Mulai]) --> BukaKasir[Buka Halaman Kasir POS]
        BukaKasir --> PilihProduk[Pilih Produk Dari Daftar]
        PilihProduk --> PilihHarga{Pilih Tipe Harga}
        
        PilihHarga -- Eceran --> MasukEceran[Gunakan Harga Eceran]
        PilihHarga -- Grosir --> MasukGrosir[Gunakan Harga Grosir]
        
        MasukEceran --> InputQty[Masukkan Jumlah Pembelian]
        MasukGrosir --> InputQty
        
        InputQty --> TambahKeranjang[Klik Tambah Ke Keranjang]
        
        TanyaTambah{Tambah Produk Lain?}
        TanyaTambah -- Ya --> PilihProduk
        TanyaTambah -- Tidak --> KlikProses[Klik Proses Transaksi]
        
        KlikProses --> InputBayar[Input Jumlah Uang Dibayar]
        InputBayar --> KonfirmasiBayar[Konfirmasi Pembayaran]
        
        CetakStruk[Cetak Struk Transaksi] --> Selesai([Selesai])
    end

    subgraph Sistem [Sistem POS]
        TambahKeranjang --> HitungSubtotal[Hitung Subtotal Item & Tampilkan di Keranjang]
        HitungSubtotal --> TanyaTambah
        
        KonfirmasiBayar --> HitungKembalian[Hitung Uang Kembalian]
        HitungKembalian --> SimpanDB[Simpan Transaksi ke DB]
        SimpanDB --> PotongStok[Kurangi Stok Produk]
        PotongStok --> GenerateReceipt[Buat Tampilan Struk Belanja]
        GenerateReceipt --> CetakStruk
    end

    classDef startEnd fill:#2ecc71,stroke:#27ae60,stroke-width:2px,color:#fff;
    classDef process fill:#f1c40f,stroke:#f39c12,stroke-width:2px,color:#333;
    classDef decision fill:#3498db,stroke:#2980b9,stroke-width:2px,color:#fff;

    class Start,Selesai startEnd;
    class BukaKasir,PilihProduk,MasukEceran,MasukGrosir,InputQty,TambahKeranjang,HitungSubtotal,KlikProses,InputBayar,KonfirmasiBayar,HitungKembalian,SimpanDB,PotongStok,GenerateReceipt,CetakStruk process;
    class PilihHarga,TanyaTambah decision;
```

### Langkah-langkah Alur:
1. **Admin** membuka halaman kasir utama.
2. **Admin** memilih produk yang dibeli customer dari katalog list produk kasir.
3. **Admin** memilih tipe harga yang berlaku untuk produk tersebut:
   - **Eceran**: Produk dihargai dengan tarif satuan normal.
   - **Grosir**: Produk dihargai dengan tarif partai besar.
4. **Admin** memasukkan kuantitas pembelian lalu menambahkannya ke keranjang belanja kasir.
5. **Sistem** menghitung subtotal dan menampilkan daftar keranjang.
6. Jika tidak ada produk tambahan, **Admin** memproses transaksi dengan memasukkan nominal uang tunai yang diberikan oleh customer.
7. **Sistem** memproses pembayaran, mengkalkulasi uang kembalian, memperbarui stok barang secara langsung di database, merekam histori transaksi, dan mencetak struk belanja melalui printer kasir.

---

## 5. Manajemen Data Produk (Oleh Admin)

### Deskripsi Proses:
Menggambarkan aktivitas Admin dalam melakukan pemeliharaan produk dagangan di toko, yang mencakup operasi Tambah Produk, Edit Produk, dan Hapus Produk.

### Representasi Visual (Mermaid):
```mermaid
flowchart TD
    subgraph Admin [Admin]
        Start([Mulai]) --> MasukProduk[Buka Menu Manajemen Produk]
        MasukProduk --> PilihAksi{Pilih Aksi}
        
        %% Jalur Tambah
        PilihAksi -- Tambah Produk --> FormTambah[Isi Form Produk Baru]
        FormTambah --> SimpanTambah[Klik Simpan Produk]
        
        %% Jalur Edit
        PilihAksi -- Edit Produk --> PilihEdit[Pilih Produk & Klik Edit]
        PilihEdit --> FormEdit[Ubah Data Produk]
        FormEdit --> SimpanEdit[Klik Simpan Perubahan]
        
        %% Jalur Hapus
        PilihAksi -- Hapus Produk --> PilihHapus[Pilih Produk & Klik Hapus]
        PilihHapus --> KonfirmasiHapus{Konfirmasi Hapus?}
        KonfirmasiHapus -- Ya --> KirimHapus[Kirim Request Hapus]
        KonfirmasiHapus -- Tidak --> MasukProduk
    end

    subgraph Sistem [Sistem]
        SimpanTambah --> ValidasiTambah{Validasi Data?}
        ValidasiTambah -- Valid --> SimpanDB[Simpan Produk Baru ke DB]
        ValidasiTambah -- Tidak Valid --> TampilErrorTambah[Tampilkan Pesan Error]
        TampilErrorTambah --> FormTambah
        
        SimpanEdit --> ValidasiEdit{Validasi Data?}
        ValidasiEdit -- Valid --> UpdateDB[Update Data Produk ke DB]
        ValidasiEdit -- Tidak Valid --> TampilErrorEdit[Tampilkan Pesan Error]
        TampilErrorEdit --> FormEdit
        
        KirimHapus --> HapusDB[Hapus Produk dari DB]
        
        SimpanDB --> SelesaiAksi[Tampilkan Pesan Sukses & Refresh List]
        UpdateDB --> SelesaiAksi
        HapusDB --> SelesaiAksi
        SelesaiAksi --> Selesai([Selesai])
    end

    classDef startEnd fill:#2ecc71,stroke:#27ae60,stroke-width:2px,color:#fff;
    classDef process fill:#f1c40f,stroke:#f39c12,stroke-width:2px,color:#333;
    classDef decision fill:#3498db,stroke:#2980b9,stroke-width:2px,color:#fff;

    class Start,Selesai startEnd;
    class MasukProduk,FormTambah,SimpanTambah,PilihEdit,FormEdit,SimpanEdit,PilihHapus,KirimHapus,SimpanDB,TampilErrorTambah,UpdateDB,TampilErrorEdit,HapusDB,SelesaiAksi process;
    class PilihAksi,KonfirmasiHapus,ValidasiTambah,ValidasiEdit decision;
```

### Langkah-langkah Alur:
1. **Admin** mengakses menu manajemen produk di dashboard admin.
2. **Admin** menentukan aksi yang ingin diambil:
   - **Tambah**: Admin mengisi form produk baru (nama, harga eceran, harga grosir, stok, deskripsi, foto).
   - **Edit**: Admin memilih salah satu produk, membuka form edit, dan mengubah detail data produk.
   - **Hapus**: Admin memilih produk yang akan dibuang dan mengonfirmasi penghapusan.
3. **Sistem** memproses masukan admin:
   - Melakukan validasi kesesuaian data input (untuk Tambah & Edit). Jika tidak valid, mengembalikan pesan error.
   - Melakukan eksekusi database (Insert / Update / Delete) sesuai aksi terpilih.
4. **Sistem** menampilkan pesan konfirmasi sukses dan memperbarui tabel data produk.

---

## 6. Manajemen Data Customer (Oleh Admin)

### Deskripsi Proses:
Menggambarkan proses Admin dalam mengelola akun customer yang terdaftar secara manual, termasuk menambah customer langsung, mengedit data customer, atau menghapus customer yang melanggar aturan.

### Representasi Visual (Mermaid):
```mermaid
flowchart TD
    subgraph Admin [Admin]
        Start([Mulai]) --> MasukCustomer[Buka Menu Manajemen Customer]
        MasukCustomer --> PilihAksi{Pilih Aksi}
        
        PilihAksi -- Tambah Customer --> FormTambah[Isi Form Customer Baru]
        FormTambah --> SimpanTambah[Klik Simpan Customer]
        
        PilihAksi -- Edit Customer --> PilihEdit[Pilih Customer & Klik Edit]
        PilihEdit --> FormEdit[Ubah Data Customer]
        FormEdit --> SimpanEdit[Klik Simpan Perubahan]
        
        PilihAksi -- Hapus Customer --> PilihHapus[Pilih Customer & Klik Hapus]
        PilihHapus --> KonfirmasiHapus{Konfirmasi Hapus?}
        KonfirmasiHapus -- Ya --> KirimHapus[Kirim Request Hapus]
        KonfirmasiHapus -- Tidak --> MasukCustomer
    end

    subgraph Sistem [Sistem]
        SimpanTambah --> ValidasiTambah{Validasi Data?}
        ValidasiTambah -- Valid --> SimpanDB[Simpan Customer ke DB]
        ValidasiTambah -- Tidak Valid --> TampilErrorTambah[Tampilkan Pesan Error]
        TampilErrorTambah --> FormTambah
        
        SimpanEdit --> ValidasiEdit{Validasi Data?}
        ValidasiEdit -- Valid --> UpdateDB[Update Data Customer ke DB]
        ValidasiEdit -- Tidak Valid --> TampilErrorEdit[Tampilkan Pesan Error]
        TampilErrorEdit --> FormEdit
        
        KirimHapus --> HapusDB[Hapus Customer dari DB]
        
        SimpanDB --> SelesaiAksi[Tampilkan Pesan Sukses & Refresh List]
        UpdateDB --> SelesaiAksi
        HapusDB --> SelesaiAksi
        SelesaiAksi --> Selesai([Selesai])
    end

    classDef startEnd fill:#2ecc71,stroke:#27ae60,stroke-width:2px,color:#fff;
    classDef process fill:#f1c40f,stroke:#f39c12,stroke-width:2px,color:#333;
    classDef decision fill:#3498db,stroke:#2980b9,stroke-width:2px,color:#fff;

    class Start,Selesai startEnd;
    class MasukCustomer,FormTambah,SimpanTambah,PilihEdit,FormEdit,SimpanEdit,PilihHapus,KirimHapus,SimpanDB,TampilErrorTambah,UpdateDB,TampilErrorEdit,HapusDB,SelesaiAksi process;
    class PilihAksi,KonfirmasiHapus,ValidasiTambah,ValidasiEdit decision;
```

### Langkah-langkah Alur:
1. **Admin** masuk ke menu manajemen customer.
2. **Admin** memilih untuk melakukan penambahan customer baru secara manual, mengubah profil customer terdaftar, atau menghapus akun customer.
3. **Sistem** memproses data input, melakukan validasi, memperbarui record customer di database, serta menyajikan status/notifikasi terbaru kepada Admin.

---

## 7. Laporan Penjualan (Oleh Admin)

### Deskripsi Proses:
Menggambarkan alur penarikan data laporan penjualan oleh Admin guna melihat rekapitulasi performa bisnis toko. Admin dapat memfilter rentang tanggal laporan, menganalisis grafik ringkasan keuangan, serta mencetak laporan ke bentuk fisik atau PDF.

### Representasi Visual (Mermaid):
```mermaid
flowchart TD
    subgraph Admin [Admin]
        Start([Mulai]) --> MasukLaporan[Buka Menu Laporan Penjualan]
        MasukLaporan --> InputFilter[Filter Rentang Tanggal]
        InputFilter --> KlikCari[Klik Tampilkan / Filter]
        
        TampilData[Lihat Data & Grafik Laporan] --> CetakPDF{Cetak Laporan?}
        CetakPDF -- Ya --> KlikCetak[Klik Cetak / Export PDF]
        CetakPDF -- Tidak --> Selesai([Selesai])
        
        KlikCetak --> UnduhPDF[Unduh / Cetak Dokumen Laporan]
        UnduhPDF --> Selesai
    end

    subgraph Sistem [Sistem]
        KlikCari --> QueryTransaksi[Ambil Data Transaksi Sesuai Tanggal dari DB]
        QueryTransaksi --> HitungTotal[Hitung Total Penjualan & Keuntungan]
        HitungTotal --> RekapData[Tampilkan Data, Tabel, dan Grafik]
        RekapData --> TampilData
        
        KlikCetak --> GeneratePDF[Generate Dokumen PDF Laporan]
        GeneratePDF --> UnduhPDF
    end

    classDef startEnd fill:#2ecc71,stroke:#27ae60,stroke-width:2px,color:#fff;
    classDef process fill:#f1c40f,stroke:#f39c12,stroke-width:2px,color:#333;
    classDef decision fill:#3498db,stroke:#2980b9,stroke-width:2px,color:#fff;

    class Start,Selesai startEnd;
    class MasukLaporan,InputFilter,KlikCari,TampilData,KlikCetak,UnduhPDF,QueryTransaksi,HitungTotal,RekapData,GeneratePDF process;
    class CetakPDF decision;
```

### Langkah-langkah Alur:
1. **Admin** membuka menu Laporan Penjualan di panel admin.
2. **Admin** memasukkan rentang tanggal awal dan tanggal akhir pencarian.
3. **Sistem** melakukan query ke database untuk merangkum seluruh data transaksi penjualan dalam rentang waktu tersebut, mengkalkulasi akumulasi omzet penjualan dan laba kotor/bersih, lalu menampilkannya secara ringkas dan rapi dalam tabel serta diagram grafik visual.
4. **Admin** dapat meninjau data tersebut di layar, atau memutuskan untuk menekan tombol "Cetak" guna mengekspor laporan penjualan ke berkas PDF atau dicetak langsung.
