import xml.etree.ElementTree as ET
import xml.dom.minidom as minidom

def create_drawio_xml():
    # Styles definition
    styles = {
        'start': 'ellipse;whiteSpace=wrap;html=1;fillColor=#d5e8d4;strokeColor=#82b366;strokeWidth=2;fontSize=12;fontStyle=1;',
        'reject': 'ellipse;whiteSpace=wrap;html=1;fillColor=#f8cecc;strokeColor=#b85450;strokeWidth=2;fontSize=12;fontStyle=1;',
        'process': 'rounded=1;whiteSpace=wrap;html=1;fillColor=#fff2cc;strokeColor=#d6b656;strokeWidth=2;fontSize=12;',
        'decision': 'rhombus;whiteSpace=wrap;html=1;fillColor=#dae8fc;strokeColor=#6c8ebf;strokeWidth=2;fontSize=12;fontStyle=1;',
        'swimlane': 'swimlane;html=1;startSize=40;horizontal=1;container=1;collapsible=0;fillColor=#f5f5f5;strokeColor=#cccccc;strokeWidth=1.5;fontSize=14;fontStyle=1;align=center;',
        'edge': 'edgeStyle=orthogonalEdgeStyle;rounded=0;orthogonalLoop=1;jettySize=auto;html=1;strokeWidth=2;strokeColor=#4c6ef5;fontSize=11;',
        'title': 'text;html=1;strokeColor=none;fillColor=none;align=center;verticalAlign=middle;whiteSpace=wrap;rounded=0;fontSize=18;fontStyle=1;fontColor=#333333;'
    }

    # Data structure for all diagrams
    diagram_groups = [
        # DIAGRAM 1
        {
            'name': '1. Registrasi Customer (Pendaftaran Akun Baru)',
            'swimlanes': [
                {'id': 'lane-customer', 'name': 'Customer', 'x': 50, 'width': 350, 'height': 1300},
                {'id': 'lane-sistem', 'name': 'Sistem', 'x': 400, 'width': 350, 'height': 1300},
                {'id': 'lane-admin', 'name': 'Admin', 'x': 750, 'width': 350, 'height': 1300}
            ],
            'nodes': [
                {'id': 'c-start', 'val': 'Mulai', 'type': 'start', 'lane': 'lane-customer', 'y': 80},
                {'id': 'c-akses', 'val': 'Akses Halaman<br/>Sign Up', 'type': 'process', 'lane': 'lane-customer', 'y': 180},
                {'id': 'c-form', 'val': 'Isi Form Registrasi', 'type': 'process', 'lane': 'lane-customer', 'y': 280},
                {'id': 'c-daftar', 'val': 'Klik Tombol<br/>Sign Up', 'type': 'process', 'lane': 'lane-customer', 'y': 380},
                {'id': 's-validasi', 'val': 'Validasi Input?', 'type': 'decision', 'lane': 'lane-sistem', 'y': 380},
                {'id': 's-error', 'val': 'Tampilkan Pesan Error', 'type': 'process', 'lane': 'lane-sistem', 'y': 280},
                {'id': 's-pending', 'val': 'Simpan Data Status<br/>\'Pending\'', 'type': 'process', 'lane': 'lane-sistem', 'y': 500},
                {'id': 's-notif', 'val': 'Kirim Notifikasi<br/>Request ke Admin', 'type': 'process', 'lane': 'lane-sistem', 'y': 610},
                {'id': 'a-review', 'val': 'Review Data Registrasi<br/>Customer', 'type': 'process', 'lane': 'lane-admin', 'y': 610},
                {'id': 'a-keputusan', 'val': 'Keputusan Admin?', 'type': 'decision', 'lane': 'lane-admin', 'y': 730},
                {'id': 's-ubahaktif', 'val': 'Ubah Status Akun<br/>Jadi \'Aktif\'', 'type': 'process', 'lane': 'lane-sistem', 'y': 850, 'rx': 20},
                {'id': 's-ubahtolak', 'val': 'Hapus / Tolak<br/>Registrasi', 'type': 'process', 'lane': 'lane-sistem', 'y': 850, 'rx': 180},
                {'id': 's-notifsukses', 'val': 'Kirim Notifikasi<br/>Sukses', 'type': 'process', 'lane': 'lane-sistem', 'y': 970, 'rx': 20},
                {'id': 's-notiftolak', 'val': 'Kirim Notifikasi<br/>Penolakan', 'type': 'process', 'lane': 'lane-sistem', 'y': 970, 'rx': 180},
                {'id': 'c-login', 'val': 'Login ke Sistem', 'type': 'process', 'lane': 'lane-customer', 'y': 1090},
                {'id': 'c-selesai', 'val': 'Selesai', 'type': 'start', 'lane': 'lane-customer', 'y': 1200},
                {'id': 's-selesaitolak', 'val': 'Registrasi Ditolak', 'type': 'reject', 'lane': 'lane-sistem', 'y': 1090, 'rx': 180}
            ],
            'edges': [
                {'src': 'c-start', 'tgt': 'c-akses'},
                {'src': 'c-akses', 'tgt': 'c-form'},
                {'src': 'c-form', 'tgt': 'c-daftar'},
                {'src': 'c-daftar', 'tgt': 's-validasi'},
                {'src': 's-validasi', 'tgt': 's-error', 'lbl': 'Tidak', 'style': 'exitX=0.5;exitY=0;entryX=0.5;entryY=1;'},
                {'src': 's-error', 'tgt': 'c-form', 'style': 'exitX=0;exitY=0.5;entryX=1;entryY=0.5;'},
                {'src': 's-validasi', 'tgt': 's-pending', 'lbl': 'Ya', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 's-pending', 'tgt': 's-notif'},
                {'src': 's-notif', 'tgt': 'a-review'},
                {'src': 'a-review', 'tgt': 'a-keputusan'},
                {'src': 'a-keputusan', 'tgt': 's-ubahaktif', 'lbl': 'Setujui', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 'a-keputusan', 'tgt': 's-ubahtolak', 'lbl': 'Tolak', 'style': 'exitX=0;exitY=0.5;entryX=1;entryY=0.5;'},
                {'src': 's-ubahaktif', 'tgt': 's-notifsukses'},
                {'src': 's-ubahtolak', 'tgt': 's-notiftolak'},
                {'src': 's-notifsukses', 'tgt': 'c-login'},
                {'src': 'c-login', 'tgt': 'c-selesai'},
                {'src': 's-notiftolak', 'tgt': 's-selesaitolak'}
            ]
        },
        # DIAGRAM 2
        {
            'name': '2. Pemesanan Online (Belanja Produk oleh Customer)',
            'swimlanes': [
                {'id': 'lane-customer', 'name': 'Customer', 'x': 50, 'width': 350, 'height': 1550},
                {'id': 'lane-sistem', 'name': 'Sistem', 'x': 400, 'width': 350, 'height': 1550}
            ],
            'nodes': [
                {'id': 'c-start', 'val': 'Mulai', 'type': 'start', 'lane': 'lane-customer', 'y': 80},
                {'id': 'c-login', 'val': 'Login Akun', 'type': 'process', 'lane': 'lane-customer', 'y': 180},
                {'id': 'c-katalog', 'val': 'Lihat Katalog Produk', 'type': 'process', 'lane': 'lane-customer', 'y': 280},
                {'id': 'c-pilih', 'val': 'Pilih Produk', 'type': 'process', 'lane': 'lane-customer', 'y': 380},
                {'id': 's-stok', 'val': 'Cek Stok Produk?', 'type': 'decision', 'lane': 'lane-sistem', 'y': 380},
                {'id': 's-error', 'val': 'Tampilkan<br/>\'Stok Tidak Cukup\'', 'type': 'process', 'lane': 'lane-sistem', 'y': 280},
                {'id': 's-cart', 'val': 'Tambahkan ke<br/>Session Keranjang', 'type': 'process', 'lane': 'lane-sistem', 'y': 500},
                {'id': 'c-tambah', 'val': 'Tambah Produk<br/>Lain?', 'type': 'decision', 'lane': 'lane-customer', 'y': 500},
                {'id': 'c-keranjang', 'val': 'Buka Keranjang Belanja', 'type': 'process', 'lane': 'lane-customer', 'y': 630},
                {'id': 'c-checkout', 'val': 'Klik Checkout', 'type': 'process', 'lane': 'lane-customer', 'y': 730},
                {'id': 'c-ship', 'val': 'Metode Pengiriman?', 'type': 'decision', 'lane': 'lane-customer', 'y': 830},
                {'id': 'c-alamat', 'val': 'Isi Alamat Pengiriman', 'type': 'process', 'lane': 'lane-customer', 'y': 960},
                {'id': 'c-order', 'val': 'Konfirmasi &amp;<br/>Buat Order', 'type': 'process', 'lane': 'lane-customer', 'y': 1070},
                {'id': 's-simpan', 'val': 'Simpan Order ke DB<br/>status \'Pending\'', 'type': 'process', 'lane': 'lane-sistem', 'y': 1070},
                {'id': 's-potong', 'val': 'Reservasi Stok Sementara', 'type': 'process', 'lane': 'lane-sistem', 'y': 1180},
                {'id': 's-clear', 'val': 'Kosongkan<br/>Session Keranjang', 'type': 'process', 'lane': 'lane-sistem', 'y': 1290},
                {'id': 'c-wa', 'val': 'Kirim Rincian Order<br/>via WA ke Admin', 'type': 'process', 'lane': 'lane-customer', 'y': 1290},
                {'id': 'c-selesai', 'val': 'Selesai - Menunggu<br/>Konfirmasi', 'type': 'start', 'lane': 'lane-customer', 'y': 1410}
            ],
            'edges': [
                {'src': 'c-start', 'tgt': 'c-login'},
                {'src': 'c-login', 'tgt': 'c-katalog'},
                {'src': 'c-katalog', 'tgt': 'c-pilih'},
                {'src': 'c-pilih', 'tgt': 's-stok'},
                {'src': 's-stok', 'tgt': 's-error', 'lbl': 'Tidak Cukup', 'style': 'exitX=0.5;exitY=0;entryX=0.5;entryY=1;'},
                {'src': 's-error', 'tgt': 'c-katalog', 'style': 'exitX=0;exitY=0.5;entryX=1;entryY=0.5;'},
                {'src': 's-stok', 'tgt': 's-cart', 'lbl': 'Cukup', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 's-cart', 'tgt': 'c-tambah'},
                {'src': 'c-tambah', 'tgt': 'c-katalog', 'lbl': 'Ya', 'style': 'exitX=0;exitY=0.5;entryX=0.5;entryY=1;'},
                {'src': 'c-tambah', 'tgt': 'c-keranjang', 'lbl': 'Tidak', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 'c-keranjang', 'tgt': 'c-checkout'},
                {'src': 'c-checkout', 'tgt': 'c-ship'},
                {'src': 'c-ship', 'tgt': 'c-alamat', 'lbl': 'Antar', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 'c-ship', 'tgt': 'c-order', 'lbl': 'Ambil', 'style': 'exitX=1;exitY=0.5;entryX=1;entryY=0.5;'},
                {'src': 'c-alamat', 'tgt': 'c-order'},
                {'src': 'c-order', 'tgt': 's-simpan'},
                {'src': 's-simpan', 'tgt': 's-potong'},
                {'src': 's-potong', 'tgt': 's-clear'},
                {'src': 's-clear', 'tgt': 'c-wa'},
                {'src': 'c-wa', 'tgt': 'c-selesai'}
            ]
        },
        # DIAGRAM 3
        {
            'name': '3. Manajemen & Konfirmasi Pesanan (Oleh Admin)',
            'swimlanes': [
                {'id': 'lane-admin', 'name': 'Admin', 'x': 50, 'width': 400, 'height': 1300},
                {'id': 'lane-sistem', 'name': 'Sistem', 'x': 450, 'width': 400, 'height': 1300}
            ],
            'nodes': [
                {'id': 'a-start', 'val': 'Mulai', 'type': 'start', 'lane': 'lane-admin', 'y': 80},
                {'id': 'a-notif', 'val': 'Terima Notifikasi WA /<br/>Cek Daftar Pesanan', 'type': 'process', 'lane': 'lane-admin', 'y': 180},
                {'id': 'a-detail', 'val': 'Buka Halaman Detail Pesanan', 'type': 'process', 'lane': 'lane-admin', 'y': 280},
                {'id': 'a-konfirm', 'val': 'Konfirmasi Pesanan?', 'type': 'decision', 'lane': 'lane-admin', 'y': 380},
                
                {'id': 'a-batal', 'val': 'Klik Batalkan Pesanan', 'type': 'process', 'lane': 'lane-admin', 'y': 500, 'rx': 20},
                {'id': 's-batal', 'val': 'Ubah Status Order<br/>Jadi \'Cancelled\'', 'type': 'process', 'lane': 'lane-sistem', 'y': 500, 'rx': 20},
                {'id': 's-kembali', 'val': 'Kembalikan Reservasi Stok', 'type': 'process', 'lane': 'lane-sistem', 'y': 610, 'rx': 20},
                {'id': 's-selesaibatal', 'val': 'Pesanan Dibatalkan', 'type': 'reject', 'lane': 'lane-sistem', 'y': 720, 'rx': 20},
                
                {'id': 'a-setuju', 'val': 'Klik Konfirmasi Pesanan', 'type': 'process', 'lane': 'lane-admin', 'y': 500, 'rx': 220},
                {'id': 's-setuju', 'val': 'Ubah Status Order<br/>Jadi \'Confirmed\'', 'type': 'process', 'lane': 'lane-sistem', 'y': 500, 'rx': 220},
                
                {'id': 'a-bayar', 'val': 'Pembayaran Diterima?', 'type': 'decision', 'lane': 'lane-admin', 'y': 620, 'rx': 200},
                {'id': 'a-tunggu', 'val': 'Menunggu Pembayaran /<br/>Follow-up Customer', 'type': 'process', 'lane': 'lane-admin', 'y': 740, 'rx': 200},
                {'id': 'a-lunas', 'val': 'Klik Tandai Sudah Dibayar', 'type': 'process', 'lane': 'lane-admin', 'y': 860, 'rx': 200},
                
                {'id': 's-lunas', 'val': 'Ubah Status Order<br/>Jadi \'Paid\'', 'type': 'process', 'lane': 'lane-sistem', 'y': 860, 'rx': 200},
                {'id': 's-potong', 'val': 'Kurangi Stok Produk Riil', 'type': 'process', 'lane': 'lane-sistem', 'y': 970, 'rx': 200},
                {'id': 's-catat', 'val': 'Buat Rekaman Transaksi<br/>Penjualan', 'type': 'process', 'lane': 'lane-sistem', 'y': 1080, 'rx': 200},
                {'id': 's-selesai', 'val': 'Pesanan Selesai', 'type': 'start', 'lane': 'lane-sistem', 'y': 1190, 'rx': 200}
            ],
            'edges': [
                {'src': 'a-start', 'tgt': 'a-notif'},
                {'src': 'a-notif', 'tgt': 'a-detail'},
                {'src': 'a-detail', 'tgt': 'a-konfirm'},
                {'src': 'a-konfirm', 'tgt': 'a-batal', 'lbl': 'Tidak', 'style': 'exitX=0;exitY=0.5;entryX=0.5;entryY=0;'},
                {'src': 'a-konfirm', 'tgt': 'a-setuju', 'lbl': 'Ya', 'style': 'exitX=1;exitY=0.5;entryX=0.5;entryY=0;'},
                {'src': 'a-batal', 'tgt': 's-batal'},
                {'src': 's-batal', 'tgt': 's-kembali'},
                {'src': 's-kembali', 'tgt': 's-selesaibatal'},
                {'src': 'a-setuju', 'tgt': 's-setuju'},
                {'src': 's-setuju', 'tgt': 'a-bayar'},
                {'src': 'a-bayar', 'tgt': 'a-tunggu', 'lbl': 'Belum', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 'a-tunggu', 'tgt': 'a-bayar', 'style': 'exitX=0;exitY=0.5;entryX=0;entryY=0.5;'},
                {'src': 'a-bayar', 'tgt': 'a-lunas', 'lbl': 'Ya', 'style': 'exitX=1;exitY=0.5;entryX=0.5;entryY=0;'},
                {'src': 'a-lunas', 'tgt': 's-lunas'},
                {'src': 's-lunas', 'tgt': 's-potong'},
                {'src': 's-potong', 'tgt': 's-catat'},
                {'src': 's-catat', 'tgt': 's-selesai'}
            ]
        },
        # DIAGRAM 4
        {
            'name': '4. Point of Sale / POS (Kasir Langsung di Toko oleh Admin)',
            'swimlanes': [
                {'id': 'lane-admin', 'name': 'Admin / Kasir', 'x': 50, 'width': 400, 'height': 1670},
                {'id': 'lane-sistem', 'name': 'Sistem POS', 'x': 450, 'width': 400, 'height': 1670}
            ],
            'nodes': [
                {'id': 'a-start', 'val': 'Mulai', 'type': 'start', 'lane': 'lane-admin', 'y': 80},
                {'id': 'a-buka', 'val': 'Buka Halaman Kasir POS', 'type': 'process', 'lane': 'lane-admin', 'y': 180},
                {'id': 'a-pilih', 'val': 'Pilih Produk Dari Daftar', 'type': 'process', 'lane': 'lane-admin', 'y': 280},
                {'id': 'a-harga', 'val': 'Pilih Tipe Harga', 'type': 'decision', 'lane': 'lane-admin', 'y': 380},
                {'id': 'a-ecer', 'val': 'Gunakan Harga Eceran', 'type': 'process', 'lane': 'lane-admin', 'y': 500, 'rx': 20},
                {'id': 'a-gros', 'val': 'Gunakan Harga Grosir', 'type': 'process', 'lane': 'lane-admin', 'y': 500, 'rx': 220},
                {'id': 'a-qty', 'val': 'Masukkan Jumlah Pembelian', 'type': 'process', 'lane': 'lane-admin', 'y': 620},
                {'id': 'a-add', 'val': 'Klik Tambah Ke Keranjang', 'type': 'process', 'lane': 'lane-admin', 'y': 720},
                {'id': 's-sub', 'val': 'Hitung Subtotal Item &amp;<br/>Tampilkan di Keranjang', 'type': 'process', 'lane': 'lane-sistem', 'y': 720},
                {'id': 'a-lagi', 'val': 'Tambah Produk Lain?', 'type': 'decision', 'lane': 'lane-admin', 'y': 830},
                {'id': 'a-proses', 'val': 'Klik Proses Transaksi', 'type': 'process', 'lane': 'lane-admin', 'y': 950},
                {'id': 'a-bayar', 'val': 'Input Jumlah Uang Dibayar', 'type': 'process', 'lane': 'lane-admin', 'y': 1050},
                {'id': 'a-konf', 'val': 'Konfirmasi Pembayaran', 'type': 'process', 'lane': 'lane-admin', 'y': 1150},
                {'id': 's-kembali', 'val': 'Hitung Uang Kembalian', 'type': 'process', 'lane': 'lane-sistem', 'y': 1150},
                {'id': 's-db', 'val': 'Simpan Transaksi ke DB', 'type': 'process', 'lane': 'lane-sistem', 'y': 1260},
                {'id': 's-stok', 'val': 'Kurangi Stok Produk', 'type': 'process', 'lane': 'lane-sistem', 'y': 1370},
                {'id': 's-struk', 'val': 'Generate Struk Belanja', 'type': 'process', 'lane': 'lane-sistem', 'y': 1480},
                {'id': 'a-print', 'val': 'Cetak Struk Transaksi', 'type': 'process', 'lane': 'lane-admin', 'y': 1480},
                {'id': 'a-selesai', 'val': 'Selesai', 'type': 'start', 'lane': 'lane-admin', 'y': 1590}
            ],
            'edges': [
                {'src': 'a-start', 'tgt': 'a-buka'},
                {'src': 'a-buka', 'tgt': 'a-pilih'},
                {'src': 'a-pilih', 'tgt': 'a-harga'},
                {'src': 'a-harga', 'tgt': 'a-ecer', 'lbl': 'Eceran', 'style': 'exitX=0;exitY=0.5;entryX=0.5;entryY=0;'},
                {'src': 'a-harga', 'tgt': 'a-gros', 'lbl': 'Grosir', 'style': 'exitX=1;exitY=0.5;entryX=0.5;entryY=0;'},
                {'src': 'a-ecer', 'tgt': 'a-qty'},
                {'src': 'a-gros', 'tgt': 'a-qty'},
                {'src': 'a-qty', 'tgt': 'a-add'},
                {'src': 'a-add', 'tgt': 's-sub'},
                {'src': 's-sub', 'tgt': 'a-lagi'},
                {'src': 'a-lagi', 'tgt': 'a-pilih', 'lbl': 'Ya', 'style': 'exitX=0;exitY=0.5;entryX=0;entryY=0.5;'},
                {'src': 'a-lagi', 'tgt': 'a-proses', 'lbl': 'Tidak', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 'a-proses', 'tgt': 'a-bayar'},
                {'src': 'a-bayar', 'tgt': 'a-konf'},
                {'src': 'a-konf', 'tgt': 's-kembali'},
                {'src': 's-kembali', 'tgt': 's-db'},
                {'src': 's-db', 'tgt': 's-stok'},
                {'src': 's-stok', 'tgt': 's-struk'},
                {'src': 's-struk', 'tgt': 'a-print'},
                {'src': 'a-print', 'tgt': 'a-selesai'}
            ]
        },
        # DIAGRAM 5
        {
            'name': '5. Manajemen Data Produk (Oleh Admin)',
            'swimlanes': [
                {'id': 'lane-admin', 'name': 'Admin', 'x': 50, 'width': 600, 'height': 1050},
                {'id': 'lane-sistem', 'name': 'Sistem', 'x': 650, 'width': 600, 'height': 1050}
            ],
            'nodes': [
                {'id': 'a-start', 'val': 'Mulai', 'type': 'start', 'lane': 'lane-admin', 'y': 80},
                {'id': 'a-menu', 'val': 'Buka Menu Manajemen Produk', 'type': 'process', 'lane': 'lane-admin', 'y': 180},
                {'id': 'a-aksi', 'val': 'Pilih Aksi', 'type': 'decision', 'lane': 'lane-admin', 'y': 280},
                
                # TAMBAH
                {'id': 'a-formt', 'val': 'Isi Form Produk Baru', 'type': 'process', 'lane': 'lane-admin', 'y': 400, 'rx': 20},
                {'id': 'a-simpant', 'val': 'Klik Simpan Produk', 'type': 'process', 'lane': 'lane-admin', 'y': 510, 'rx': 20},
                {'id': 's-validt', 'val': 'Validasi Data?', 'type': 'decision', 'lane': 'lane-sistem', 'y': 510, 'rx': 20},
                {'id': 's-errt', 'val': 'Tampilkan Pesan Error', 'type': 'process', 'lane': 'lane-sistem', 'y': 400, 'rx': 20},
                {'id': 's-dbt', 'val': 'Simpan Produk Baru ke DB', 'type': 'process', 'lane': 'lane-sistem', 'y': 630, 'rx': 20},
                
                # EDIT
                {'id': 'a-pilihe', 'val': 'Pilih Produk &amp; Klik Edit', 'type': 'process', 'lane': 'lane-admin', 'y': 400, 'rx': 220},
                {'id': 'a-forme', 'val': 'Ubah Data Produk', 'type': 'process', 'lane': 'lane-admin', 'y': 510, 'rx': 220},
                {'id': 'a-simpane', 'val': 'Klik Simpan Perubahan', 'type': 'process', 'lane': 'lane-admin', 'y': 620, 'rx': 220},
                {'id': 's-valide', 'val': 'Validasi Data?', 'type': 'decision', 'lane': 'lane-sistem', 'y': 620, 'rx': 220},
                {'id': 's-erre', 'val': 'Tampilkan Pesan Error', 'type': 'process', 'lane': 'lane-sistem', 'y': 510, 'rx': 220},
                {'id': 's-dbe', 'val': 'Update Data Produk ke DB', 'type': 'process', 'lane': 'lane-sistem', 'y': 740, 'rx': 220},
                
                # HAPUS
                {'id': 'a-pilihh', 'val': 'Pilih Produk &amp; Klik Hapus', 'type': 'process', 'lane': 'lane-admin', 'y': 400, 'rx': 420},
                {'id': 'a-konfh', 'val': 'Konfirmasi Hapus?', 'type': 'decision', 'lane': 'lane-admin', 'y': 510, 'rx': 420},
                {'id': 'a-kirimh', 'val': 'Kirim Request Hapus', 'type': 'process', 'lane': 'lane-admin', 'y': 630, 'rx': 420},
                {'id': 's-dbh', 'val': 'Hapus Produk dari DB', 'type': 'process', 'lane': 'lane-sistem', 'y': 630, 'rx': 420},
                
                # COMMON
                {'id': 's-sukses', 'val': 'Tampilkan Pesan Sukses<br/>&amp; Refresh List', 'type': 'process', 'lane': 'lane-sistem', 'y': 860, 'rx': 220},
                {'id': 's-selesai', 'val': 'Selesai', 'type': 'start', 'lane': 'lane-sistem', 'y': 960, 'rx': 220}
            ],
            'edges': [
                {'src': 'a-start', 'tgt': 'a-menu'},
                {'src': 'a-menu', 'tgt': 'a-aksi'},
                {'src': 'a-aksi', 'tgt': 'a-formt', 'lbl': 'Tambah', 'style': 'exitX=0;exitY=0.5;entryX=0.5;entryY=0;'},
                {'src': 'a-formt', 'tgt': 'a-simpant'},
                {'src': 'a-simpant', 'tgt': 's-validt'},
                {'src': 's-validt', 'tgt': 's-errt', 'lbl': 'Tidak Valid', 'style': 'exitX=0.5;exitY=0;entryX=0.5;entryY=1;'},
                {'src': 's-errt', 'tgt': 'a-formt', 'style': 'exitX=0;exitY=0.5;entryX=1;entryY=0.5;'},
                {'src': 's-validt', 'tgt': 's-dbt', 'lbl': 'Valid', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 's-dbt', 'tgt': 's-sukses'},
                
                {'src': 'a-aksi', 'tgt': 'a-pilihe', 'lbl': 'Edit', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 'a-pilihe', 'tgt': 'a-forme'},
                {'src': 'a-forme', 'tgt': 'a-simpane'},
                {'src': 'a-simpane', 'tgt': 's-valide'},
                {'src': 's-valide', 'tgt': 's-erre', 'lbl': 'Tidak Valid', 'style': 'exitX=0.5;exitY=0;entryX=0.5;entryY=1;'},
                {'src': 's-erre', 'tgt': 'a-forme', 'style': 'exitX=0;exitY=0.5;entryX=1;entryY=0.5;'},
                {'src': 's-valide', 'tgt': 's-dbe', 'lbl': 'Valid', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 's-dbe', 'tgt': 's-sukses'},
                
                {'src': 'a-aksi', 'tgt': 'a-pilihh', 'lbl': 'Hapus', 'style': 'exitX=1;exitY=0.5;entryX=0.5;entryY=0;'},
                {'src': 'a-pilihh', 'tgt': 'a-konfh'},
                {'src': 'a-konfh', 'tgt': 'a-kirimh', 'lbl': 'Ya', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 'a-konfh', 'tgt': 'a-menu', 'lbl': 'Tidak', 'style': 'exitX=0;exitY=0.5;entryX=1;entryY=0.5;'},
                {'src': 'a-kirimh', 'tgt': 's-dbh'},
                {'src': 's-dbh', 'tgt': 's-sukses'},
                
                {'src': 's-sukses', 'tgt': 's-selesai'}
            ]
        },
        # DIAGRAM 6
        {
            'name': '6. Kelola Customer (Oleh Admin)',
            'swimlanes': [
                {'id': 'lane-admin', 'name': 'Admin', 'x': 50, 'width': 600, 'height': 1050},
                {'id': 'lane-sistem', 'name': 'Sistem', 'x': 650, 'width': 600, 'height': 1050}
            ],
            'nodes': [
                {'id': 'a-start', 'val': 'Mulai', 'type': 'start', 'lane': 'lane-admin', 'y': 80},
                {'id': 'a-menu', 'val': 'Buka Menu Manajemen Customer', 'type': 'process', 'lane': 'lane-admin', 'y': 180},
                {'id': 'a-aksi', 'val': 'Pilih Aksi', 'type': 'decision', 'lane': 'lane-admin', 'y': 280},
                
                # TAMBAH
                {'id': 'a-formt', 'val': 'Isi Form Customer Baru', 'type': 'process', 'lane': 'lane-admin', 'y': 400, 'rx': 20},
                {'id': 'a-simpant', 'val': 'Klik Simpan Customer', 'type': 'process', 'lane': 'lane-admin', 'y': 510, 'rx': 20},
                {'id': 's-validt', 'val': 'Validasi Data?', 'type': 'decision', 'lane': 'lane-sistem', 'y': 510, 'rx': 20},
                {'id': 's-errt', 'val': 'Tampilkan Pesan Error', 'type': 'process', 'lane': 'lane-sistem', 'y': 400, 'rx': 20},
                {'id': 's-dbt', 'val': 'Simpan Customer ke DB', 'type': 'process', 'lane': 'lane-sistem', 'y': 630, 'rx': 20},
                
                # EDIT
                {'id': 'a-pilihe', 'val': 'Pilih Customer &amp; Klik Edit', 'type': 'process', 'lane': 'lane-admin', 'y': 400, 'rx': 220},
                {'id': 'a-forme', 'val': 'Ubah Data Customer', 'type': 'process', 'lane': 'lane-admin', 'y': 510, 'rx': 220},
                {'id': 'a-simpane', 'val': 'Klik Simpan Perubahan', 'type': 'process', 'lane': 'lane-admin', 'y': 620, 'rx': 220},
                {'id': 's-valide', 'val': 'Validasi Data?', 'type': 'decision', 'lane': 'lane-sistem', 'y': 620, 'rx': 220},
                {'id': 's-erre', 'val': 'Tampilkan Pesan Error', 'type': 'process', 'lane': 'lane-sistem', 'y': 510, 'rx': 220},
                {'id': 's-dbe', 'val': 'Update Data Customer ke DB', 'type': 'process', 'lane': 'lane-sistem', 'y': 740, 'rx': 220},
                
                # HAPUS
                {'id': 'a-pilihh', 'val': 'Pilih Customer &amp; Klik Hapus', 'type': 'process', 'lane': 'lane-admin', 'y': 400, 'rx': 420},
                {'id': 'a-konfh', 'val': 'Konfirmasi Hapus?', 'type': 'decision', 'lane': 'lane-admin', 'y': 510, 'rx': 420},
                {'id': 'a-kirimh', 'val': 'Kirim Request Hapus', 'type': 'process', 'lane': 'lane-admin', 'y': 630, 'rx': 420},
                {'id': 's-dbh', 'val': 'Hapus Customer dari DB', 'type': 'process', 'lane': 'lane-sistem', 'y': 630, 'rx': 420},
                
                # COMMON
                {'id': 's-sukses', 'val': 'Tampilkan Pesan Sukses<br/>&amp; Refresh List', 'type': 'process', 'lane': 'lane-sistem', 'y': 860, 'rx': 220},
                {'id': 's-selesai', 'val': 'Selesai', 'type': 'start', 'lane': 'lane-sistem', 'y': 960, 'rx': 220}
            ],
            'edges': [
                {'src': 'a-start', 'tgt': 'a-menu'},
                {'src': 'a-menu', 'tgt': 'a-aksi'},
                {'src': 'a-aksi', 'tgt': 'a-formt', 'lbl': 'Tambah', 'style': 'exitX=0;exitY=0.5;entryX=0.5;entryY=0;'},
                {'src': 'a-formt', 'tgt': 'a-simpant'},
                {'src': 'a-simpant', 'tgt': 's-validt'},
                {'src': 's-validt', 'tgt': 's-errt', 'lbl': 'Tidak Valid', 'style': 'exitX=0.5;exitY=0;entryX=0.5;entryY=1;'},
                {'src': 's-errt', 'tgt': 'a-formt', 'style': 'exitX=0;exitY=0.5;entryX=1;entryY=0.5;'},
                {'src': 's-validt', 'tgt': 's-dbt', 'lbl': 'Valid', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 's-dbt', 'tgt': 's-sukses'},
                
                {'src': 'a-aksi', 'tgt': 'a-pilihe', 'lbl': 'Edit', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 'a-pilihe', 'tgt': 'a-forme'},
                {'src': 'a-forme', 'tgt': 'a-simpane'},
                {'src': 'a-simpane', 'tgt': 's-valide'},
                {'src': 's-valide', 'tgt': 's-erre', 'lbl': 'Tidak Valid', 'style': 'exitX=0.5;exitY=0;entryX=0.5;entryY=1;'},
                {'src': 's-erre', 'tgt': 'a-forme', 'style': 'exitX=0;exitY=0.5;entryX=1;entryY=0.5;'},
                {'src': 's-valide', 'tgt': 's-dbe', 'lbl': 'Valid', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 's-dbe', 'tgt': 's-sukses'},
                
                {'src': 'a-aksi', 'tgt': 'a-pilihh', 'lbl': 'Hapus', 'style': 'exitX=1;exitY=0.5;entryX=0.5;entryY=0;'},
                {'src': 'a-pilihh', 'tgt': 'a-konfh'},
                {'src': 'a-konfh', 'tgt': 'a-kirimh', 'lbl': 'Ya', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 'a-konfh', 'tgt': 'a-menu', 'lbl': 'Tidak', 'style': 'exitX=0;exitY=0.5;entryX=1;entryY=0.5;'},
                {'src': 'a-kirimh', 'tgt': 's-dbh'},
                {'src': 's-dbh', 'tgt': 's-sukses'},
                
                {'src': 's-sukses', 'tgt': 's-selesai'}
            ]
        },
        # DIAGRAM 7
        {
            'name': '7. Laporan Penjualan (Oleh Admin)',
            'swimlanes': [
                {'id': 'lane-admin', 'name': 'Admin', 'x': 50, 'width': 350, 'height': 1200},
                {'id': 'lane-sistem', 'name': 'Sistem', 'x': 400, 'width': 350, 'height': 1200}
            ],
            'nodes': [
                {'id': 'a-start', 'val': 'Mulai', 'type': 'start', 'lane': 'lane-admin', 'y': 80},
                {'id': 'a-menu', 'val': 'Buka Menu Laporan Penjualan', 'type': 'process', 'lane': 'lane-admin', 'y': 180},
                {'id': 'a-filter', 'val': 'Filter Rentang Tanggal', 'type': 'process', 'lane': 'lane-admin', 'y': 280},
                {'id': 'a-klik', 'val': 'Klik Tampilkan / Filter', 'type': 'process', 'lane': 'lane-admin', 'y': 380},
                {'id': 's-query', 'val': 'Query Transaksi dari DB<br/>Sesuai Rentang Tanggal', 'type': 'process', 'lane': 'lane-sistem', 'y': 380},
                {'id': 's-hitung', 'val': 'Hitung Total Penjualan<br/>&amp; Total Keuntungan', 'type': 'process', 'lane': 'lane-sistem', 'y': 490},
                {'id': 's-rekap', 'val': 'Tampilkan Tabel &amp;<br/>Grafik Laporan di Layar', 'type': 'process', 'lane': 'lane-sistem', 'y': 600},
                {'id': 'a-tampil', 'val': 'Tinjau Laporan Penjualan', 'type': 'process', 'lane': 'lane-admin', 'y': 600},
                {'id': 'a-cetak', 'val': 'Cetak Laporan?', 'type': 'decision', 'lane': 'lane-admin', 'y': 710},
                {'id': 'a-klikcetak', 'val': 'Klik Cetak / Export PDF', 'type': 'process', 'lane': 'lane-admin', 'y': 830},
                {'id': 's-pdf', 'val': 'Generate Dokumen PDF<br/>Laporan Penjualan', 'type': 'process', 'lane': 'lane-sistem', 'y': 830},
                {'id': 'a-unduh', 'val': 'Unduh / Cetak Dokumen', 'type': 'process', 'lane': 'lane-admin', 'y': 940},
                {'id': 'a-selesai', 'val': 'Selesai', 'type': 'start', 'lane': 'lane-admin', 'y': 1050}
            ],
            'edges': [
                {'src': 'a-start', 'tgt': 'a-menu'},
                {'src': 'a-menu', 'tgt': 'a-filter'},
                {'src': 'a-filter', 'tgt': 'a-klik'},
                {'src': 'a-klik', 'tgt': 's-query'},
                {'src': 's-query', 'tgt': 's-hitung'},
                {'src': 's-hitung', 'tgt': 's-rekap'},
                {'src': 's-rekap', 'tgt': 'a-tampil'},
                {'src': 'a-tampil', 'tgt': 'a-cetak'},
                {'src': 'a-cetak', 'tgt': 'a-klikcetak', 'lbl': 'Ya', 'style': 'exitX=0.5;exitY=1;entryX=0.5;entryY=0;'},
                {'src': 'a-cetak', 'tgt': 'a-selesai', 'lbl': 'Tidak', 'style': 'exitX=0;exitY=0.5;entryX=0.5;entryY=0;'},
                {'src': 'a-klikcetak', 'tgt': 's-pdf'},
                {'src': 's-pdf', 'tgt': 'a-unduh'},
                {'src': 'a-unduh', 'tgt': 'a-selesai'}
            ]
        }
    ]

    # Create root mxfile with a single page/diagram
    mxfile = ET.Element('mxfile', {
        'host': 'app.diagrams.net',
        'modified': '2026-05-20T00:00:00.000Z',
        'agent': '5.0',
        'version': '21.0.0',
        'etag': 'drawio-activity-diagrams-single-page',
        'type': 'device'
    })

    diagram = ET.SubElement(mxfile, 'diagram', {
        'name': 'Activity Diagrams Alur Bisnis',
        'id': 'main-page'
    })
    
    # pageHeight set to 11000 to hold all diagrams vertically
    mxGraphModel = ET.SubElement(diagram, 'mxGraphModel', {
        'dx': '1422',
        'dy': '794',
        'grid': '1',
        'gridSize': '10',
        'guides': '1',
        'tooltips': '1',
        'connect': '1',
        'arrows': '1',
        'fold': '1',
        'page': '1',
        'pageScale': '1',
        'pageWidth': '1800',
        'pageHeight': '11000',
        'math': '0',
        'shadow': '0'
    })
    
    root = ET.SubElement(mxGraphModel, 'root')
    
    # Default cells
    ET.SubElement(root, 'mxCell', {'id': '0'})
    ET.SubElement(root, 'mxCell', {'id': '1', 'parent': '0'})
    
    # We will accumulate swimlanes, nodes, and edges vertically using an offset_y
    offset_y = 100
    
    for p_idx, page in enumerate(diagram_groups):
        # 1. Add Diagram Title at offset_y - 60
        title_id = f"title-diag-{p_idx}"
        title_cell = ET.SubElement(root, 'mxCell', {
            'id': title_id,
            'value': page['name'].upper(),
            'style': styles['title'],
            'vertex': '1',
            'parent': '1'
        })
        ET.SubElement(title_cell, 'mxGeometry', {
            'x': '50',
            'y': str(offset_y - 60),
            'width': '1000',
            'height': '40',
            'as': 'geometry'
        })
        
        # We need to find the max height of swimlanes in this group to calculate next offset_y
        max_height = max(lane['height'] for lane in page['swimlanes'])
        
        # 2. Add Swimlanes for this page (with unique IDs, e.g., p1-lane-customer)
        for lane in page['swimlanes']:
            unique_lane_id = f"p{p_idx}-{lane['id']}"
            cell = ET.SubElement(root, 'mxCell', {
                'id': unique_lane_id,
                'value': lane['name'],
                'style': styles['swimlane'],
                'vertex': '1',
                'parent': '1'
            })
            ET.SubElement(cell, 'mxGeometry', {
                'x': str(lane['x']),
                'y': str(offset_y),
                'width': str(lane['width']),
                'height': str(lane['height']),
                'as': 'geometry'
            })
            
        # 3. Add Nodes (with unique IDs, e.g., p1-c-start)
        for node in page['nodes']:
            unique_node_id = f"p{p_idx}-{node['id']}"
            unique_parent_id = f"p{p_idx}-{node['lane']}"
            n_type = node['type']
            style = styles.get(n_type, styles['process'])
            
            # Determine dimensions based on type
            width, height = 200, 60
            if n_type in ['start', 'reject']:
                width, height = 160, 60
            elif n_type == 'decision':
                width, height = 180, 80
                
            # Centering inside swimlane
            lane_info = next(l for l in page['swimlanes'] if l['id'] == node['lane'])
            default_rx = (lane_info['width'] - width) // 2
            rx = node.get('rx', default_rx)
            
            cell = ET.SubElement(root, 'mxCell', {
                'id': unique_node_id,
                'value': node['val'],
                'style': style,
                'vertex': '1',
                'parent': unique_parent_id # Child of the prefixed swimlane ID
            })
            
            ET.SubElement(cell, 'mxGeometry', {
                'x': str(rx),
                'y': str(node['y']),
                'width': str(width),
                'height': str(height),
                'as': 'geometry'
            })
            
        # 4. Add Edges
        edge_counter = 0
        for edge in page['edges']:
            edge_id = f"flow-{p_idx}-{edge_counter}"
            edge_counter += 1
            
            # Prefix the source and target IDs
            unique_src = f"p{p_idx}-{edge['src']}"
            unique_tgt = f"p{p_idx}-{edge['tgt']}"
            
            style_str = styles['edge']
            if 'style' in edge:
                style_str += edge['style']
                
            cell = ET.SubElement(root, 'mxCell', {
                'id': edge_id,
                'value': edge.get('lbl', ''),
                'style': style_str,
                'edge': '1',
                'parent': '1', # Parent of edges must be main layout
                'source': unique_src,
                'target': unique_tgt
            })
            
            ET.SubElement(cell, 'mxGeometry', {
                'relative': '1',
                'as': 'geometry'
            })
            
        # Update offset_y for the next diagram (swimlane height + 150px margin)
        offset_y += max_height + 150

    # Serialize to pretty XML
    xml_str = ET.tostring(mxfile, encoding='utf-8')
    parsed_xml = minidom.parseString(xml_str)
    pretty_xml = parsed_xml.toprettyxml(indent="  ", encoding="UTF-8").decode("utf-8")
    
    # Save file
    output_path = r"c:\laragon\www\warung\activity_diagrams.drawio"
    with open(output_path, "w", encoding="utf-8") as f:
        f.write(pretty_xml)
    print(f"Success! Created {output_path}")

if __name__ == '__main__':
    create_drawio_xml()
