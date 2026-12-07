# Dokumentasi Arsitektur Sistem WAF (Berdasarkan Buku Ajar UML)

Dokumen ini menjelaskan rancangan arsitektur **Web Application Firewall (WAF)** pada aplikasi **Warung** menggunakan pemodelan UML yang mengacu pada standar metrik, simbol, dan bab-bab yang terdapat dalam *"Buku Ajar Pemodelan Sistem Berbasis Objek"* oleh Rahayu Swastika, M.Kom (Universitas Bina Sarana Informatika).

---

## 1. Use Case Diagram (Bab 2)
Use Case menggambarkan interaksi aktor luar dengan sistem WAF. Berdasarkan definisi halaman 10, aktor (aktor utama/pendukung) digambarkan dengan *stick figure*, batas sistem menggunakan *System Boundary*, serta hubungan relasi (*Association*, *Include*, dan *Extend*).

```mermaid
---
title: WAF Use Case Diagram (Sistem WAF Cerdas & Dashboard)
---
flowchart TB
    %% Actors
    Pengguna((Pengguna Aplikasi))
    Admin((Administrator))
    MLService((ML Inference Service))

    subgraph Boundary [Batas Sistem: WAF Cerdas & Dashboard]
        direction TB
        UC1([Menerima Permintaan HTTP])
        UC2([Memvalidasi Token CSRF])
        UC3([Membatasi Percobaan Login <br> Rate Limiting])
        UC4([Mengklasifikasikan Payload])
        UC5([Memutuskan Blokir/Izinkan <br> Confidence Score])
        UC6([Mencatat Log ke Basis Data <br> Block / Log Only])
        UC7([Memantau Dashboard <br> Riwayat Blokir & Warning])
    end

    %% Relationships
    Pengguna --- UC1
    Admin --- UC7
    UC4 --- MLService

    %% Includes
    UC1 -.->|&lt;&lt;include&gt;&gt;| UC2
    UC2 -.->|&lt;&lt;include&gt;&gt;| UC3
    UC3 -.->|&lt;&lt;include&gt;&gt;| UC4
    UC4 -.->|&lt;&lt;include&gt;&gt;| UC5
    UC5 -.->|&lt;&lt;include&gt;&gt;| UC6
```

### 1.1 Identifikasi Aktor (Bab 2)
Berikut adalah daftar aktor yang berinteraksi dengan sistem WAF beserta perannya:

#### Tabel 3. 6 Identifikasi Aktor
| No | Nama Aktor | Jenis Aktor | Deskripsi Peran / Interaksi terhadap Sistem |
| :--- | :--- | :--- | :--- |
| 1. | **Pengguna Aplikasi** | Utama (Human) | Pengguna yang mengirimkan permintaan HTTP (HTTP Request) ke aplikasi web PHP native. Trafik yang dikirimkan oleh aktor ini dapat berupa trafik normal, payload serangan siber, ataupun percobaan brute force login. Aktor ini berinteraksi langsung dengan komponen penyaringan (inline middleware) WAF. |
| 2. | **Administrator** | Utama (Human) | Pengguna dengan hak akses khusus yang bertanggung jawab memantau kondisi keamanan aplikasi. Interaksinya terhadap sistem adalah melakukan autentikasi ke dashboard dan memantau riwayat aktivitas keamanan (melihat data serangan yang berhasil diblokir atau log warning). |
| 3. | **ML Inference Service** | Sekunder (External System) | Layanan API berbasis machine learning (menggunakan model evaluasi TF-IDF+Random Forest atau Doc2Vec+SVM) yang di-deploy secara terpisah di platform cloud (Railway). Aktor sistem ini menerima payload HTTP dari WAF, melakukan klasifikasi, lalu mengembalikan nilai prediksi (confidence score) secara real-time. |

---

### 1.2 Identifikasi Use Case (Bab 2)
Berikut adalah daftar use case yang didefinisikan pada sistem WAF Cerdas & Dashboard:

#### Tabel 3. 7 Identifikasi Usecase
| No | Nama Use Case | Deskripsi |
| :--- | :--- | :--- |
| 1 | Menerima permintaan HTTP | Mencegat dan mengekstrak parameter permintaan HTTP sebelum diproses aplikasi |
| 2 | Memvalidasi token CSRF | Memeriksa keberadaan dan keabsahan token CSRF pada permintaan bermetode POST |
| 3 | Membatasi percobaan login | Memeriksa frekuensi percobaan autentikasi per alamat IP untuk mencegah Brute Force Login |
| 4 | Mengekstraksi fitur payload | Mengubah payload menjadi representasi vektor numerik menggunakan TF-IDF atau Doc2Vec |
| 5 | Mengklasifikasikan payload | Mengklasifikasikan vektor fitur ke dalam kategori normal, SQL Injection, XSS, atau Directory Traversal menggunakan Random Forest atau SVM |
| 6 | Memutuskan blokir/izinkan | Menentukan aksi akhir (allow/block/log only) berdasarkan label dan confidence score |
| 7 | Mencatat log ke basis data | Menyimpan entri log untuk setiap keputusan block dan log only secara real-time |
| 8 | Memantau dashboard | Menampilkan riwayat serangan berstatus block/warning kepada Administrator |

---

### 1.3 Deskripsi Use Case (Bab 2)
Berikut adalah tabel deskripsi detail dari masing-masing use case yang disesuaikan dengan alur dan kondisi aktual Web Application Firewall (WAF) pada sistem ini:

#### Tabel 3. 8 Use Case Deskripsi Menerima Permintaan HTTP
| Elemen | Deskripsi |
| :--- | :--- |
| **Nama** | Menerima Permintaan HTTP |
| **Deskripsi** | Mencegat (intercept) dan mengekstrak parameter HTTP Request (GET/POST/COOKIE) yang masuk ke aplikasi sebelum diproses oleh logika bisnis utama. |
| **Prakondisi** | Pengguna mengirimkan permintaan HTTP ke salah satu halaman aplikasi Warung. |
| **Pascakondisi** | Request berhasil didefinisikan, parameter payload diambil, dan request diteruskan ke use case pemeriksaan berikutnya (CSRF). |
| **Kondisi Error** | Permintaan HTTP memiliki format yang salah, protokol rusak, atau parameter kosong. |
| **Status Sistem Ketika Terjadi Error** | Request langsung diteruskan tanpa melalui WAF (untuk parameter kosong) atau server mengembalikan respon HTTP 400 Bad Request. |
| **Aktor** | Pengguna Aplikasi |
| **Pemicu** | Pengguna mengakses alamat URL aplikasi atau mengirimkan data formulir. |
| **Proses Standar** | 1. Pengguna mengirimkan HTTP Request.<br>2. Sistem (`waf.php`) mencegat request di baris awal eksekusi script.<br>3. Sistem membaca data dari variabel superglobal PHP (`$_REQUEST`, `$_SERVER`).<br>4. Sistem meneruskan data payload ke proses validasi CSRF. |
| **Proses Alternatif** | 3'> Jika parameter request kosong (tidak ada input GET/POST/Cookie) atau halaman dikecualikan (readonly API / safe POST endpoint).<br>4'> WAF meloloskan request langsung ke aplikasi tanpa pemindaian ML lanjutan. |

#### Tabel 3. 9 Use Case Deskripsi Memvalidasi Token CSRF
| Elemen | Deskripsi |
| :--- | :--- |
| **Nama** | Memvalidasi Token CSRF |
| **Deskripsi** | Memeriksa keberadaan dan keabsahan token CSRF pada setiap permintaan bermetode POST (atau header AJAX) untuk mencegah serangan Cross-Site Request Forgery. |
| **Prakondisi** | Request yang diterima bermetode POST dan WAF dalam keadaan aktif. |
| **Pascakondisi** | Token CSRF dinyatakan valid (cocok dengan token session) dan request diteruskan ke pemeriksaan login rate limit. |
| **Kondisi Error** | Token CSRF kosong, tidak disertakan, atau tidak cocok dengan token session. |
| **Status Sistem Ketika Terjadi Error** | Sistem memblokir request, mencatat log `BLOCK-CSRF`, mengembalikan status HTTP 403 Forbidden, dan menghentikan eksekusi script. |
| **Aktor** | Pengguna Aplikasi |
| **Pemicu** | Pengguna melakukan pengiriman data form (POST) atau AJAX request. |
| **Proses Standar** | 1. Sistem menerima request POST.<br>2. Sistem (`csrf.php`) mengambil token dari data POST atau header HTTP `X-CSRF-TOKEN`.<br>3. Sistem membandingkan token tersebut dengan token session (`$_SESSION['csrf_token']`) menggunakan fungsi aman `hash_equals`.<br>4. Token dinyatakan cocok (valid) dan request diteruskan ke pengecekan brute force. |
| **Proses Alternatif** | 3'> Token CSRF tidak ditemukan atau tidak cocok.<br>4'> WAF membatalkan request, mencatat insiden keamanan via `write_log()`, mengembalikan HTTP 403, dan menghentikan eksekusi (`die()`). |

#### Tabel 3. 10 Use Case Deskripsi Membatasi Percobaan Login
| Elemen | Deskripsi |
| :--- | :--- |
| **Nama** | Membatasi Percobaan Login (Rate Limiting) |
| **Deskripsi** | Membatasi jumlah percobaan autentikasi yang gagal per alamat IP untuk mencegah serangan Brute Force Login. |
| **Prakondisi** | Pengguna melakukan request ke halaman login (`login.php`). |
| **Pascakondisi** | Frekuensi login di bawah batas (limit) aman dan pengguna diizinkan melanjutkan proses autentikasi. |
| **Kondisi Error** | Jumlah percobaan login dari alamat IP yang sama melebihi 5 kali dalam waktu 60 detik. |
| **Status Sistem Ketika Terjadi Error** | Alamat IP pengguna diblokir selama 5 menit (300 detik) di database, log `BLOCK-BRUTEFORCE` dicatat, dan akses ke login langsung ditolak. |
| **Aktor** | Pengguna Aplikasi |
| **Pemicu** | Pengguna menekan tombol submit pada form login. |
| **Proses Standar** | 1. Pengguna mengirimkan form login.<br>2. Sistem (`brute_force.php`) memeriksa apakah IP pengguna sudah terdaftar di tabel `waf_blocked_ips`. <br>3. Jika tidak terblokir, sistem mencatat waktu request ke file `blocked_ips.json` dan menghitung jumlah request dalam 60 detik terakhir.<br>4. Karena jumlah request $\le$ 5, sistem mengizinkan proses login berlanjut. |
| **Proses Alternatif** | 2'> IP pengguna terdeteksi masuk dalam status blokir aktif di database (`check_ip_block_status`).<br>3'> Sistem langsung memotong request, mengembalikan HTTP 403, dan menampilkan pesan blokir IP.<br><br>4'> Jumlah request dalam 60 detik > 5.<br>5'> Sistem memanggil `block_ip()` untuk menyimpan IP ke tabel `waf_blocked_ips` selama 300 detik, mencatat log `BLOCK-BRUTEFORCE`, dan menolak request. |

#### Tabel 3. 11 Use Case Deskripsi Mengekstraksi Fitur Payload
| Elemen | Deskripsi |
| :--- | :--- |
| **Nama** | Mengekstraksi Fitur Payload |
| **Deskripsi** | Mengubah payload request mentah (JSON) menjadi representasi vektor numerik menggunakan metode ekstraksi fitur (TF-IDF atau Doc2Vec) agar dapat dipahami oleh model Machine Learning. |
| **Prakondisi** | Payload HTTP lolos dari filter lokal dan dikirimkan oleh WAF ke ML Inference Service. |
| **Pascakondisi** | Vektor fitur numerik berhasil dihasilkan dan siap diprediksi oleh model. |
| **Kondisi Error** | Format payload JSON rusak, kosong, atau gagal didekode oleh ML Inference Service. |
| **Status Sistem Ketika Terjadi Error** | ML Inference Service mengembalikan status error, dan proses ekstraksi dihentikan. |
| **Aktor** | ML Inference Service (Sekunder) |
| **Pemicu** | Penerimaan HTTP POST request oleh ML Inference Service pada endpoint `/predict`. |
| **Proses Standar** | 1. Server ML menerima data payload JSON dari WAF.<br>2. Library pemrosesan pada server ML melakukan decoding terhadap data payload.<br>3. Algoritma (TF-IDF Vectorizer / Doc2Vec) memetakan token string payload menjadi array vektor numerik berdasarkan bobot fiturnya.<br>4. Vektor fitur diteruskan ke modul classifier. |
| **Proses Alternatif** | 2'> Payload JSON gagal didekode.<br>3'> Server ML mengembalikan respon JSON berisi status error dan menghentikan proses prediksi. |

#### Tabel 3. 12 Use Case Deskripsi Mengklasifikasikan Payload
| Elemen | Deskripsi |
| :--- | :--- |
| **Nama** | Mengklasifikasikan Payload |
| **Deskripsi** | Menganalisis vektor fitur payload menggunakan model klasifikasi (SVM atau Random Forest) untuk menentukan kategori request (Normal, SQLi, XSS, atau Directory Traversal). |
| **Prakondisi** | Vektor fitur numerik dari payload telah siap diproses. |
| **Pascakondisi** | Kelas prediksi dan confidence score berhasil dihitung dan dikirim kembali ke WAF. |
| **Kondisi Error** | File model klasifikasi (.pkl) tidak dapat dimuat atau terjadi kegagalan runtime (misal: timeout) pada ML Server. |
| **Status Sistem Ketika Terjadi Error** | Koneksi WAF ke server ML terputus (cURL failed/timeout), WAF mencatat log `ERROR-ML:Curl failed`, dan request diloloskan (fail-open) demi kelancaran bisnis. |
| **Aktor** | ML Inference Service (Sekunder) |
| **Pemicu** | Vektor fitur selesai diekstraksi dan model siap melakukan prediksi. |
| **Proses Standar** | 1. Algoritma model klasifikasi (Random Forest atau SVM) memproses vektor fitur input.<br>2. Model menghitung persentase probabilitas (confidence score) dari masing-masing kelas serangan/normal.<br>3. Server ML menghasilkan label prediksi (Normal atau Attack) dan mengirimkannya kembali ke WAF dalam bentuk JSON Response. |
| **Proses Alternatif** | 1'> Server ML mati atau cURL dari WAF mengalami timeout.<br>2'> WAF menangkap error cURL (`curl_exec` bernilai false).<br>3'> WAF memanggil `write_log()` dengan label `ERROR-ML:Curl failed` dan meloloskan request ke aplikasi utama. |

#### Tabel 3. 13 Use Case Deskripsi Memutuskan Blokir/Izinkan
| Elemen | Deskripsi |
| :--- | :--- |
| **Nama** | Memutuskan Blokir/Izinkan (Confidence Score) |
| **Deskripsi** | WAF mengambil keputusan akhir (meloloskan atau memblokir request) berdasarkan label prediksi dan tingkat kepercayaan (confidence score) yang diberikan oleh ML Inference Service. |
| **Prakondisi** | Respons prediksi berbentuk JSON diterima dari ML Inference Service. |
| **Pascakondisi** | Request diloloskan ke aplikasi (jika Normal) atau diblokir secara instan dan IP penyerang dibekukan (jika Attack). |
| **Kondisi Error** | Respons prediksi mengindikasikan serangan dengan status `BLOCK`. |
| **Status Sistem Ketika Terjadi Error** | Request dihentikan, IP penyerang diblokir di database selama 20 detik, log `BLOCK-ML` ditulis, dan dikembalikan status HTTP 403 Forbidden. |
| **Aktor** | Pengguna Aplikasi, ML Inference Service (Sekunder) |
| **Pemicu** | Respons JSON dari server ML diterima dan didekode oleh `waf.php`. |
| **Proses Standar** | 1. WAF menerima data prediksi dari ML Server.<br>2. WAF memeriksa field `status` dalam JSON. Karena bernilai `ALLOW` (Normal), WAF meloloskan request.<br>3. Request diteruskan ke modul logika PHP aplikasi utama. |
| **Proses Alternatif** | 2'> Respons status bernilai `BLOCK` (serangan terdeteksi).<br>3'> WAF memanggil `block_ip()` untuk membekukan IP penyerang selama 20 detik.<br>4'> WAF mencatat log `BLOCK-ML` beserta confidence score dan latensi pemrosesan.<br>5'> WAF mengirimkan kode respon HTTP 403 dan menghentikan eksekusi script. |

#### Tabel 3. 14 Use Case Deskripsi Mencatat Log ke Basis Data
| Elemen | Deskripsi |
| :--- | :--- |
| **Nama** | Mencatat Log ke Basis Data (Block / Log Only) |
| **Deskripsi** | Mencatat data detail dari insiden keamanan (seperti IP address, request method, request URI, isi payload, klasifikasi, tipe serangan, score, latensi) ke database MySQL. |
| **Prakondisi** | Terjadi aktivitas pemblokiran atau peringatan keamanan oleh WAF. |
| **Pascakondisi** | Data log keamanan berhasil disimpan di tabel database `waf_logs`. |
| **Kondisi Error** | Koneksi database MySQL terputus atau query INSERT gagal dijalankan. |
| **Status Sistem Ketika Terjadi Error** | Sistem mencatat log keamanan tersebut ke berkas teks lokal (`waf/logs/waf.log`) agar log tidak hilang. |
| **Aktor** | Pengguna Aplikasi (Pemicu tidak langsung) |
| **Pemicu** | Pemanggilan fungsi `write_log()` di berkas `logger.php` saat terdeteksi pelanggaran keamanan. |
| **Proses Standar** | 1. Fungsi `write_log()` diaktifkan.<br>2. Sistem menyiapkan parameter query INSERT ke tabel `waf_logs`.<br>3. PDO mengeksekusi query dan data tersimpan di MySQL database. |
| **Proses Alternatif** | 3'> Koneksi database PDO tidak aktif/gagal.<br>4'> Sistem menulis log secara lokal ke berkas `waf/logs/waf.log` menggunakan format teks manual. |

#### Tabel 3. 15 Use Case Deskripsi Memantau Dashboard
| Elemen | Deskripsi |
| :--- | :--- |
| **Nama** | Memantau Dashboard (Riwayat Blokir & Warning) |
| **Deskripsi** | Menampilkan statistik keamanan dan detail log serangan (block/warning) kepada Administrator melalui antarmuka web. |
| **Prakondisi** | Administrator telah login ke panel admin aplikasi Warung. |
| **Pascakondisi** | Statistik visual keamanan, daftar IP terblokir, dan log riwayat serangan berhasil ditampilkan di layar. |
| **Kondisi Error** | Gagal mengambil data log dari database karena kendala koneksi MySQL. |
| **Status Sistem Ketika Terjadi Error** | Layar memunculkan alert kegagalan memuat data, dan tabel log kosong. |
| **Aktor** | Administrator |
| **Pemicu** | Administrator mengklik menu Dashboard WAF / Keamanan. |
| **Proses Standar** | 1. Administrator mengakses menu statistik keamanan.<br>2. Sistem memicu query SELECT untuk mengambil data dari tabel `waf_logs` dan `waf_blocked_ips`.<br>3. Dashboard memproses data dan merender grafik statistik serta tabel daftar log secara real-time ke halaman admin. |
| **Proses Alternatif** | 2'> Database MySQL mengalami gangguan.<br>3'> Sistem menampilkan pesan kesalahan koneksi dan dashboard memuat antarmuka kosong dengan pesan peringatan. |

---

## 2. Activity Diagram (Bab 3)
Menggambarkan alur aktivitas pemrosesan request dari client oleh WAF dan ML Server. Menggunakan notasi halaman 32: *Initial Node*, *Activity/Action*, *Decision Node*, *Merge Node*, *Fork*, *Join*, dan pembagian tanggung jawab menggunakan *Swimlane*.

```mermaid
---
title: WAF Activity Diagram (Request Lifecycle)
---
bgcolor: transparent
stateDiagram-v2
    state "Browser (Client)" as Client
    state "Global WAF" as WAF
    state "ML Inference Server" as ML
    state "Log & Database" as LogDB

    [*] --> WAF : Request HTTP (POST/GET)
    
    state WAF {
        state "Cek CSRF Token" as CSRF
        state "Cek Limit Brute Force" as Brute
        state "Kirim Payload POST ke ML" as SendML
        
        CSRF --> Brute : Valid
        Brute --> SendML : Di bawah Limit
    }

    SendML --> ML : API Request (JSON)

    state ML {
        state "Analisis Prediksi ML (SQLi/XSS)" as MLPredict
        state "Apakah Serangan?" as MLCheck <<choice>>
        
        MLPredict --> MLCheck
    }

    MLCheck --> WAF : [No] Lolos (Normal)
    MLCheck --> WAF : [Yes] Blokir

    state WAF {
        state "Apakah Diblokir?" as WAFCheck <<choice>>
        state "Teruskan ke Aplikasi" as PassApp
        state "Tampilkan Halaman Blokir" as BlockPage
        
        WAFCheck --> PassApp : Lolos
        WAFCheck --> BlockPage : Blokir
    }

    BlockPage --> LogDB : Tulis Log Keamanan
    PassApp --> [*]
    LogDB --> [*]
```

---

## 3. Class Diagram (Bab 4)
Class diagram menunjukkan struktur statis komponen WAF, atribut, dan operasinya (halaman 44). Relasi digambarkan menggunakan *Association*, *Composition*, dan *Aggregation*.

```mermaid
classDiagram
    class WAF["1. WAF"] {
        +USE_ML_WAF : boolean
        -ip_address : string
        -payload : string
        -request_method : string
        +waf_script_name() string
        +waf_is_readonly_api() bool
        +waf_is_safe_post_endpoint() bool
        +waf_should_run_ml() bool
        +block_request(reason: string) void
    }

    class Config["2. Config"] {
        +db_host : string
        +db_name : string
        +db_user : string
        +db_pass : string
        +secure_mode : boolean
        +use_ml_waf : boolean
    }

    class CSRF["3. CSRF"] {
        -token_session : string
        +generate_csrf_token() string
        +validate_csrf_token() bool
        +csrf_field() string
    }

    class BruteForce["4. BruteForce"] {
        -request_limit : int
        -time_frame : int
        -json_file_path : string
        +check_ip_block_status(ip: string) bool
        +block_ip(ip: string, reason: string, duration_seconds: int) bool
        +is_bruteforce(ip: string) bool
    }

    class MLDetector["5. MLDetector"] {
        -api_url : string
        -connect_timeout : int
        -timeout : int
        +predict_payload(payload: string) array
    }

    class SecurityLogger["6. SecurityLogger"] {
        -log_file_path : string
        +write_log(payload: string, result: string, latency_ms: float) void
    }

    class WafLog["7. WafLog"] {
        -id : bigint [PK]
        -user_id : int [FK] [nullable]
        -ip_address : string
        -request_method : string
        -request_uri : string
        -payload : string [nullable]
        -classification : Classification
        -attack_type : string
        -confidence_score : float [nullable]
        -action_taken : ActionTaken
        -user_agent : string [nullable]
        -latency_ms : float [nullable]
        -created_at : datetime
        +save() bool
        +find(id: bigint) WafLog
        +getAll() array
    }

    class BlockedIP["8. BlockedIP"] {
        -id : int [PK]
        -ip_address : string [unique]
        -reason : string [nullable]
        -blocked_at : datetime
        -expires_at : datetime [nullable]
        +save() bool
        +delete() bool
        +checkStatus(ip: string) bool
    }

    class Classification["9. Classification"] {
        <<enumeration>>
        ATTACK
        SUSPICIOUS
    }

    class ActionTaken["10. ActionTaken"] {
        <<enumeration>>
        BLOCKED
        ALLOWED
        FLAGGED
    }

    WAF "1" *-- "1" CSRF : Composition
    WAF "1" *-- "1" BruteForce : Composition
    WAF "1" o-- "1" MLDetector : Aggregation
    WAF "1" --> "1" SecurityLogger : Dependency
    WAF ..> Config : Uses
    SecurityLogger "1" --> "*" WafLog : Writes Log Records
    BruteForce "1" --> "*" BlockedIP : Manages Blocked IPs
    Classification ..> WafLog : Type
    ActionTaken ..> WafLog : Action
```

*   **Composition (`*--`)**: WAF secara internal memiliki `CSRF` dan `BruteForce` sebagai modul keamanan inti lokal yang dipanggil setiap request.
*   **Aggregation (`o--`)**: WAF beragregasi dengan `MLDetector` (ML API di service eksternal).
*   **Dependency / Association (`-->` / `..>`)**:
    *   WAF menggunakan `SecurityLogger` untuk menangani logging.
    *   `SecurityLogger` merekam data ke entity `WafLog` (database).
    *   `BruteForce` menyimpan dan memperbarui data block IP di entity `BlockedIP` (database).
    *   `WAF` bergantung pada `Config` untuk mode keamanan (`SECURE_MODE`).
    *   `WafLog` bergantung pada enumeration `Classification` dan `ActionTaken` untuk nilai kolom.

---

### 3.1 Deskripsi Kelas (Bab 4)

Berikut adalah deskripsi fungsional dan struktural dari masing-masing kelas yang digambarkan dalam Class Diagram:

#### 1. WAF
Class WAF dirancang sebagai komponen pengendali utama (middleware) yang bertugas menyaring seluruh permintaan HTTP masuk ke sistem. Secara struktural, class ini memiliki beberapa atribut penunjang seperti `USE_ML_WAF` untuk menandai penggunaan model ML, serta atribut `ip_address`, `payload`, dan `request_method` untuk menyimpan data request. Class ini memiliki dependensi komposisi ke kelas CSRF dan BruteForce, serta dependensi asosiasi ke MLDetector dan SecurityLogger. Di dalam class ini terdapat metode penyeleksi seperti `waf_is_readonly_api()` dan `waf_is_safe_post_endpoint()` untuk menentukan pengecualian pemindaian, `waf_should_run_ml()` untuk menentukan apakah modul ML perlu dipanggil, serta `block_request()` untuk memutus request jika terdeteksi ancaman.

#### 2. Config
Class Config dirancang sebagai wadah penyimpanan konfigurasi global untuk seluruh parameter WAF dan koneksi basis data. Secara struktural, class ini memiliki beberapa atribut publik seperti kredensial database (`db_host`, `db_name`, `db_user`, `db_pass`) serta flag mode pengamanan (`secure_mode` dan `use_ml_waf`). Class ini tidak memiliki metode perilaku dan hanya digunakan sebagai penyuplai parameter konfigurasi bagi kelas WAF saat inisialisasi.

#### 3. CSRF
Class CSRF dirancang khusus untuk menangani keamanan token sesi guna memitigasi risiko serangan Cross-Site Request Forgery. Secara struktural, class ini memiliki satu atribut private `token_session` yang digunakan untuk menampung token keamanan dalam sesi pengguna saat ini. Komponen ini memiliki tiga metode utama, yaitu `generate_csrf_token()` untuk membuat token acak baru, `validate_csrf_token()` untuk memvalidasi kecocokan token masukan dengan sesi, dan `csrf_field()` untuk merender elemen input tersembunyi ke dalam form HTML.

#### 4. BruteForce
Class BruteForce bertugas mengontrol laju percobaan autentikasi pengguna untuk mencegah serangan penebakan kata sandi (Brute Force Login). Secara struktural, class ini memiliki tiga atribut private yaitu `request_limit` untuk batas toleransi percobaan, `time_frame` sebagai batas interval waktu pemantauan, dan `json_file_path` sebagai jalur file penyimpanan sementara berbasis JSON. Class ini memiliki relasi untuk mengelola entitas BlockedIP, serta didukung oleh metode `is_bruteforce()` untuk menghitung percobaan gagal, `block_ip()` untuk mencatat pemblokiran baru, dan `check_ip_block_status()` untuk memeriksa status pemblokiran IP.

#### 5. MLDetector
Class MLDetector dirancang sebagai modul penghubung (client API) yang bertugas mengirimkan payload siber ke layanan Machine Learning eksternal untuk diklasifikasikan. Secara struktural, class ini memiliki tiga atribut private yaitu `api_url` sebagai alamat endpoint API ML, serta `connect_timeout` dan `timeout` untuk membatasi durasi tunggu cURL. Class ini memiliki metode utama `predict_payload()` yang berfungsi mengirimkan request POST cURL berisi payload siber dan menerima hasil klasifikasi (confidence score) dari server ML.

#### 6. SecurityLogger
Class SecurityLogger dirancang sebagai modul pencatat aktivitas keamanan sistem yang mendokumentasikan setiap indikasi ancaman siber. Secara struktural, class ini memiliki satu atribut private `log_file_path` yang menampung jalur penyimpanan file log teks lokal sebagai cadangan jika database MySQL terputus. Class ini memiliki hubungan asosiasi ke entitas WafLog untuk menulis data ke database, yang dieksekusi melalui metode `write_log()` dengan menerima data payload, hasil klasifikasi, serta durasi latensi analisis.

#### 7. WafLog
Class WafLog bertindak sebagai representasi objek entitas (Entity Class) yang memetakan baris rekaman riwayat log serangan keamanan ke dalam tabel basis data `waf_logs`. Secara struktural, class ini memiliki struktur atribut yang sangat mendalam seperti data pengenal (`id`, `user_id`), data request (`ip_address`, `request_method`, `request_uri`, `payload`, `user_agent`), metrik analisis (`classification`, `attack_type`, `confidence_score`, `latency_ms`), dan stempel waktu (`created_at`). Class ini memiliki metode manipulasi data seperti `save()` untuk menyimpan data log baru, `find()` untuk memuat log spesifik berdasarkan ID, dan `getAll()` untuk menarik seluruh daftar log guna ditampilkan ke dashboard admin.

#### 8. BlockedIP
Class BlockedIP bertindak sebagai representasi objek entitas (Entity Class) yang memetakan baris data alamat IP yang sedang diblokir sementara waktu ke tabel basis data `waf_blocked_ips`. Secara struktural, class ini memiliki beberapa atribut yaitu `id` sebagai primary key, `ip_address` unik, alasan pemblokiran (`reason`), waktu mulai diblokir (`blocked_at`), dan waktu batas blokir berakhir (`expires_at`). Class ini menyediakan metode pengolah data meliputi `save()` untuk menyimpan data blokir baru, `delete()` untuk menghapus/melepas status blokir IP, dan `checkStatus()` untuk memverifikasi keaktifan masa cek blokir IP.

#### 9. Classification (Enumeration)
Enumeration Classification merupakan tipe data enumerasi khusus yang mendefinisikan batas nilai label klasifikasi ancaman siber oleh WAF. Enumerasi ini memiliki dua nilai konstanta, yaitu `ATTACK` (untuk request yang diklasifikasikan sebagai payload serangan siber aktif) dan `SUSPICIOUS` (untuk request dengan parameter yang mencurigakan).

#### 10. ActionTaken (Enumeration)
Enumeration ActionTaken merupakan tipe data enumerasi khusus yang menetapkan pilihan keputusan atau tindakan akhir dari filter keamanan WAF. Enumerasi ini menyediakan tiga nilai konstanta keputusan, yaitu `BLOCKED` (akses ditolak 403), `ALLOWED` (akses diloloskan ke sistem utama), dan `FLAGGED` (akses diloloskan namun ditandai sebagai anomali).

---

### 4. Sequence Diagram (Bab 5)

Bagian ini menyajikan 8 Sequence Diagram yang menggambarkan alur interaksi pesan antar objek berdasarkan waktu untuk masing-masing Use Case, serta diselaraskan dengan kelas-kelas pada Class Diagram.

### 4.1 Sequence Diagram: Menerima Permintaan HTTP (Use Case 1)
```mermaid
%%{init: { "sequence": { "mirrorActors": false } } }%%
sequenceDiagram
    autonumber
    actor User as <<actor>><br/>Pengguna
    participant WAF as :WAF
    participant Config as :Config

    User->>WAF: sendRequest()
    WAF->>WAF: validateRequest()
    alt [request format invalid]
        WAF-->>User: 400 Bad Request
    else [request format valid]
        WAF->>Config: getSecureMode()
        Config-->>WAF: secureMode
        alt [secureMode = true]
            WAF->>WAF: extractPayload()
        else [secureMode = false]
            Note over WAF: Bypass filter WAF
        end
    end
```

### 4.2 Sequence Diagram: Memvalidasi Token CSRF (Use Case 2)
```mermaid
%%{init: { "sequence": { "mirrorActors": false } } }%%
sequenceDiagram
    autonumber
    actor User as <<actor>><br/>Pengguna
    participant WAF as :WAF
    participant CSRF as :CSRF
    participant Logger as :SecurityLogger

    WAF->>CSRF: validate_csrf_token()
    CSRF-->>WAF: isValid

    alt [isValid = false]
        WAF->>Logger: write_log(payload, "BLOCK-CSRF")
        Logger-->>WAF: success
        WAF-->>User: showForbiddenPage()
    else [isValid = true]
        Note over WAF: Lolos ke pemeriksaan berikutnya
    end
```

### 4.3 Sequence Diagram: Membatasi Percobaan Login (Use Case 3)
```mermaid
%%{init: { "sequence": { "mirrorActors": false } } }%%
sequenceDiagram
    autonumber
    actor User as <<actor>><br/>Pengguna
    participant WAF as :WAF
    participant Brute as :BruteForce
    participant BlockedIP as :BlockedIP
    participant Logger as :SecurityLogger

    User->>WAF: submitLogin()
    WAF->>Brute: is_bruteforce(ip)
    Brute->>BlockedIP: checkStatus(ip)
    BlockedIP-->>Brute: isBlocked

    alt [isBlocked = true]
        Brute-->>WAF: true
        WAF-->>User: showForbiddenPage()
    else [isBlocked = false]
        Brute->>Brute: recordAttempt()
        alt [attempts > 5]
            Brute->>BlockedIP: save()
            BlockedIP-->>Brute: success
            Brute->>Logger: write_log(payload, "BLOCK-BRUTEFORCE")
            Logger-->>Brute: success
            Brute-->>WAF: true
            WAF-->>User: showForbiddenPage()
        else [attempts <= 5]
            Brute-->>WAF: false
            WAF-->>User: proceedToAuthenticate()
        end
    end
```

### 4.4 Sequence Diagram: Mengekstraksi Fitur Payload (Use Case 4)
```mermaid
%%{init: { "sequence": { "mirrorActors": false } } }%%
sequenceDiagram
    autonumber
    participant WAF as :WAF
    participant MLClient as :MLDetector
    participant MLService as :MLService

    WAF->>MLClient: predict_payload(payload)
    MLClient->>MLService: predict(payload)
    MLService->>MLService: decodeJSON()
    alt [decodeSuccess = false]
        MLService-->>MLClient: returnError()
    else [decodeSuccess = true]
        MLService->>MLService: extractFeatures()
        MLService-->>MLClient: featuresVector
    end
```

### 4.5 Sequence Diagram: Mengklasifikasikan Payload (Use Case 5)
```mermaid
%%{init: { "sequence": { "mirrorActors": false } } }%%
sequenceDiagram
    autonumber
    participant WAF as :WAF
    participant MLClient as :MLDetector
    participant MLService as :MLService
    participant Logger as :SecurityLogger

    WAF->>MLClient: predict_payload(payload)
    MLClient->>MLService: classify(featuresVector)
    MLService-->>MLClient: predictionResult

    alt [connectionSuccess = false]
        MLClient->>MLClient: handleCurlError()
        MLClient->>Logger: write_log(payload, "ERROR-ML: Curl failed")
        Logger-->>MLClient: success
        MLClient-->>WAF: failOpenResult
    else [connectionSuccess = true]
        MLClient-->>WAF: predictionResult
    end
```

### 4.6 Sequence Diagram: Memutuskan Blokir atau Izinkan (Use Case 6)
```mermaid
%%{init: { "sequence": { "mirrorActors": false } } }%%
sequenceDiagram
    autonumber
    actor User as <<actor>><br/>Pengguna
    participant WAF as :WAF
    participant MLClient as :MLDetector
    participant Brute as :BruteForce
    participant BlockedIP as :BlockedIP
    participant Logger as :SecurityLogger

    User->>WAF: sendRequest()
    WAF->>MLClient: predict_payload(payload)
    MLClient-->>WAF: predictionResult

    alt [status = ALLOW]
        WAF-->>User: proceedToApplication()
    else [status = BLOCK]
        WAF->>Brute: block_ip(ip, "ML Blocked", 20)
        Brute->>BlockedIP: save()
        BlockedIP-->>Brute: success
        Brute-->>WAF: success
        WAF->>Logger: write_log(payload, "BLOCK-ML")
        Logger-->>WAF: success
        WAF-->>User: showForbiddenPage()
    end
```

### 4.7 Sequence Diagram: Mencatat Log ke Basis Data (Use Case 7)
```mermaid
%%{init: { "sequence": { "mirrorActors": false } } }%%
sequenceDiagram
    autonumber
    participant Logger as :SecurityLogger
    participant WafLog as :WafLog
    participant DB as :Database

    Logger->>WafLog: createInstance()
    WafLog-->>Logger: wafLogInstance

    Logger->>DB: executeInsert(wafLogInstance)
    DB-->>Logger: dbSuccess

    alt [dbSuccess = false]
        Logger->>Logger: writeToLocalFile()
    else [dbSuccess = true]
        Note over Logger: Log berhasil disimpan di MySQL
    end
```

### 4.8 Sequence Diagram: Memantau Dashboard (Use Case 8)
```mermaid
%%{init: { "sequence": { "mirrorActors": false } } }%%
sequenceDiagram
    autonumber
    actor Admin as <<actor>><br/>Administrator
    participant View as :DashboardUI
    participant WafLog as :WafLog
    participant BlockedIP as :BlockedIP
    participant DB as :Database

    Admin->>View: openDashboard()
    View->>DB: fetchLogsAndBlockedIPs()
    DB->>WafLog: getAll()
    WafLog-->>DB: dataLogs
    DB->>BlockedIP: getAll()
    BlockedIP-->>DB: dataBlockedIPs
    DB-->>View: dataRows

    alt [connectionSuccess = true]
        View->>View: renderChartsAndTable()
        View-->>Admin: showDashboard()
    else [connectionSuccess = false]
        View-->>Admin: showConnectionError()
    end
    end
```

*   **Boundary Class**: `Form Login/Signup` (`login.php`), `DashboardUI`.
*   **Control Class**: `WAF` (:WAF), `Config` (:Config), `CSRF` (:CSRF), `Brute` (:BruteForce), `MLClient` (:MLDetector), `Logger` (:SecurityLogger).
*   **Entity Class**: `WafLog` (:WafLog), `BlockedIP` (:BlockedIP).

---

## 5. Package Diagram (Bab 6)
Package diagram menggambarkan pembagian modul atau folder dan ketergantungan (*Dependency*) antar folder di aplikasi (halaman 67).

```mermaid
---
title: Package Diagram WAF Security System
---
stateDiagram-v2
    state "WAF Security System" as WAFPack {
        state "waf.php" as wf
        state "csrf.php" as cs
        state "brute_force.php" as bf
        state "logs/" as logs
    }
```

---

## 6. Deployment Diagram (Bab 8)
Sesuai Bab 8 Halaman 84, deployment diagram menunjukkan konfigurasi fisik dari infrastruktur *hardware* (Node) dan komponen *software* (Artifact) yang berjalan di dalamnya.

```mermaid
---
title: Deployment Diagram WAF
---
flowchart TB
    subgraph WebServer [Node: Apache Web Server]
        subgraph PHPEngine [Execution Environment: PHP Runtime]
            artifact3["<<artifact>> \n waf.php"]
            artifact4["<<artifact>> \n waf.log"]
            artifact10["<<artifact>> \n csrf.php"]
            artifact11["<<artifact>> \n brute_force.php"]
        end
    end

    subgraph MLServerNode [Node: Python Engine Server]
        artifact6["<<artifact>> \n app.py (Flask API)"]
        artifact7["<<artifact>> \n tfidf_vectorizer.pkl"]
        artifact8["<<artifact>> \n svm_model.pkl"]
    end

    subgraph PGNode [Node: External Pakasir Server]
        artifact9["<<artifact>> \n API Gateway & Transaction Service"]
    end

    %% Communications
    ClientNode ===|"<<protocol: HTTP/HTTPS>>"| WebServer
    WebServer ===|"<<protocol: HTTP/TCP/IP>>"| MLServerNode
    WebServer ===|"<<protocol: HTTPS/REST API>>"| PGNode
```

### Keterangan Node & Protokol:
1.  **Client Workstation PC**: Berinteraksi dengan Web Server via protokol `HTTP/HTTPS`. Menampung artifak peramban (*web browser*).
2.  **Apache Web Server**: Menjalankan *PHP Runtime* yang menampung file core aplikasi, konfigurasi (`config.php`), serta filter WAF (`waf/waf.php`).
3.  **Python Engine Server**: Server tempat model pembelajaran mesin (ML) dimuat (`svm_model.pkl`, `tfidf_vectorizer.pkl`) dan melayani request klasifikasi dari WAF.
4.  **External Pakasir Server**: Gerbang eksternal untuk pemrosesan pembayaran dan integrasi webhook (`HTTPS/REST API`).

---

## 7. Skema Relasi Basis Data (Bab 7)
Sesuai dengan pemodelan basis data relasional (Bab 7 Halaman 75), berikut adalah skema relasi antar tabel (Entity Relationship Diagram) yang memetakan tabel keamanan WAF (`waf_logs` dan `waf_blocked_ips`) dengan tabel utama sistem (`users`).

```mermaid
erDiagram
    users {
        int id PK
        string username
        string password
        string role
    }
    waf_logs {
        bigint id PK
        int user_id FK
        string ip_address
        string request_method
        string request_uri
        string payload
        string classification
        string attack_type
        decimal confidence_score
        string action_taken
        string user_agent
        decimal latency_ms
        timestamp created_at
    }
    waf_blocked_ips {
        int id PK
        string ip_address UK
        string reason
        timestamp blocked_at
        timestamp expires_at
    }

    users ||--o{ waf_logs : "mencatat log"
    waf_blocked_ips ||..o{ waf_logs : "relasi logis (ip_address)"
```

### Keterangan Relasi:
1.  **Tabel `users` ke `waf_logs` (One-to-Many / 1:N)**:
    - Kolom `user_id` di tabel `waf_logs` bertindak sebagai *Foreign Key* (FK) yang merujuk ke kolom `id` (*Primary Key*) di tabel `users`.
    - Satu pengguna (`users`) dapat memiliki nol, satu, atau banyak catatan log serangan (`waf_logs`) yang terkait dengan akun mereka (bersifat nullable jika penyerang adalah tamu/guest yang belum login).
2.  **Tabel `waf_blocked_ips` ke `waf_logs` (One-to-Many / 1:N secara Logis)**:
    - Kedua tabel terhubung secara logis berbasis kolom **`ip_address`** (tidak menggunakan Foreign Key fisik formal untuk efisiensi performa middleware dan mencegah data loss saat data blokir temporal kedaluwarsa).
    - Satu alamat IP terblokir di `waf_blocked_ips` dapat memiliki korelasi dengan banyak riwayat serangan yang tercatat di `waf_logs` dari IP yang sama (digambarkan dengan garis putus-putus/logical relation).

---

### 7.1 Spesifikasi Tabel (Kamus Data Basis Data)

Berikut adalah detail spesifikasi struktur tabel basis data yang digunakan oleh modul WAF dan keamanan sistem:

#### Tabel 3. 25 Tabel users
| Nama Field | Tipe Data | Ukuran | Keterangan | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| **id** | Int | 11 | *Primary Key, auto_increment* | ID unik bertipe integer sebagai pengenal utama setiap akun pengguna. |
| **username** | Varchar | 50 | *Unique Key* | Nama pengguna unik yang digunakan untuk keperluan autentikasi login. |
| **password** | Varchar | 255 | - | Kata sandi akun pengguna yang disimpan dalam bentuk hash (default `PASSWORD_DEFAULT`). |
| **role** | Varchar | 20 | *default : 'customer'* | Peran tingkat akses pengguna di sistem (misalnya `'admin'` atau `'customer'`). |

<br/>

#### Tabel 3. 26 Tabel waf_logs
| Nama Field | Tipe Data | Ukuran | Keterangan | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| **id** | Bigint | 20 | *Primary Key, auto_increment* | ID unik berkapasitas besar sebagai pengenal baris log serangan. |
| **user_id** | Int | 10 | *Foreign Key dari tabel users (id), Nullable* | Menyimpan ID pengguna jika request siber dikirim oleh pengguna yang telah login. |
| **ip_address** | Varchar | 45 | - | Alamat IP pengirim request (mendukung format IPv4 maupun IPv6). |
| **request_method** | Varchar | 10 | - | Metode request HTTP yang digunakan (`GET`, `POST`, `COOKIE`). |
| **request_uri** | Text | - | - | Alamat URI/URL lengkap dari halaman yang sedang diakses saat diserang. |
| **payload** | Longtext | - | *Nullable* | Isi data/input mentah yang dikirim oleh client untuk dianalisis oleh WAF. |
| **classification** | Enum | `'attack', 'suspicious'` | - | Label hasil prediksi model WAF (apakah berupa `'attack'` atau `'suspicious'`). |
| **attack_type** | Varchar | 50 | - | Jenis ancaman siber yang terdeteksi (`SQLi`, `XSS`, `Brute Force`, `CSRF`, dll.). |
| **confidence_score** | Decimal | 5,2 | *Nullable* | Nilai persentase keyakinan (akurasi) model ML dalam mengklasifikasikan payload. |
| **action_taken** | Enum | `'blocked', 'allowed', 'flagged'` | - | Keputusan filter WAF terhadap request (`blocked`, `allowed`, atau `flagged`). |
| **user_agent** | Varchar | 512 | *Nullable* | Identitas browser dan sistem operasi (User Agent) dari client. |
| **latency_ms** | Decimal | 10,2 | *Nullable* | Waktu pemrosesan analisis WAF dalam milidetik (latency). |
| **created_at** | Timestamp | - | *default : CURRENT_TIMESTAMP* | Stempel waktu (timestamp) kapan log serangan dicatat di basis data. |

<br/>

#### Tabel 3. 27 Tabel waf_blocked_ips
| Nama Field | Tipe Data | Ukuran | Keterangan | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| **id** | Int | 10 | *Primary Key, auto_increment* | ID unik bertipe integer sebagai pengenal utama baris IP terblokir. |
| **ip_address** | Varchar | 45 | *Unique Key* | Alamat IP client yang diblokir aksesnya dari aplikasi Warung. |
| **reason** | Varchar | 255 | *Nullable* | Alasan dilakukannya pemblokiran IP (seperti `'Brute Force Login'`). |
| **blocked_at** | Timestamp | - | *default : CURRENT_TIMESTAMP* | Waktu dimulainya pemblokiran alamat IP. |
| **expires_at** | Timestamp | - | *Nullable* | Waktu kedaluwarsa blokir (WAF melepas IP ini setelah waktu terlewati). |

---

## 8. Perancangan Antarmuka Dashboard WAF (T003)

Berikut adalah rancangan antarmuka Halaman Dashboard Monitoring WAF (**T003**) bagi Administrator yang memvisualisasikan ringkasan parameter keamanan sistem:

```text
+-----------------------------------------------------------------------------------+
| T003                                                                              |
+-----------------------------------------------------------------------------------+
| [ WAF Admin ]     | Keamanan Web Application Firewall (WAF) - Monitoring          |
|                   |                                                               |
|  [X] Dashboard    | +-------------------+ +-------------------+ +---------------+ |
|  [ ] Log WAF      | |   Total Serangan  | |    IP Diblokir    | |   Akurasi ML  | |
|  [ ] IP Terblokir | |       1,245       | |      8 Aktif      | |     99.4%     | |
|  [ ] Pengaturan   | +-------------------+ +-------------------+ +---------------+ |
|                   |                                                               |
|                   | +-----------------------------------------------------------+ |
|                   | | Grafik Tren Serangan 7 Hari Terakhir (T008)               | |
|                   | |        /\    /\                                           | |
|                   | |       /  \  /  \__                                        | |
|                   | |      /    \/      \                                       | |
|                   | +-----------------------------------------------------------+ |
|                   |                                                               |
|                   | +-----------------------------------------------------------+ |
|                   | | IP Address      Tipe Serangan       Aksi         Waktu    | |
|                   | | 192.168.1.1     SQL Injection       BLOCKED      10:45    | |
|                   | | 10.0.0.45       Cross-Site Script   BLOCKED      10:42    | |
|                   | +-----------------------------------------------------------+ |
+-----------------------------------------------------------------------------------+
| Keterangan:                                                                       |
| Ukuran: 1920 x 1080 | Font: Arial | Skema Warna: Grayscale                        |
| Deskripsi: Halaman beranda pemantauan utama bagi Administrator setelah berhasil   |
| melakukan autentikasi login (T001). Menampilkan KPI, grafik analitik, dan log.    |
+-----------------------------------------------------------------------------------+
```

---

## 9. Perancangan Pesan (P001 - P006)

Perancangan pesan merupakan rancangan tanggapan dialog/notifikasi dari sistem kepada pengguna untuk memberikan konfirmasi keberhasilan maupun detail error keamanan yang terjadi.

*   **P001 (Konfirmasi Logout)**: Dialog konfirmasi saat Administrator berniat keluar sistem.
    *   *Teks*: "Anda yakin ingin logout ?"
    *   *Pilihan*: Tombol `Tidak` dan `Ya`.
*   **P002 (Error CSRF)**: Notifikasi penolakan akses akibat token CSRF tidak valid.
    *   *Teks*: "Akses Ditolak! Token CSRF Tidak Valid"
*   **P003 (Error Login)**: Notifikasi kegagalan autentikasi di halaman login.
    *   *Teks*: "Login Gagal! Username / Password Salah"
*   **P004 (Error Brute Force)**: Notifikasi pemblokiran IP akibat melebihi limit percobaan login.
    *   *Teks*: "IP Terblokir! Terdeteksi Brute Force Login"
*   **P005 (Error ML Block)**: Notifikasi pemblokiran request akibat payload dideteksi sebagai serangan siber oleh ML.
    *   *Teks*: "Permintaan Ditolak! Terdeteksi Payload Serangan"
*   **P006 (Warning ML Timeout)**: Peringatan cURL timeout saat menghubungi ML server, mengaktifkan bypass fail-open.
    *   *Teks*: "Koneksi ML Server Gagal! Mode Bypass Fail-Open Aktif"

---

## 10. Perancangan Jaringan Semantik

Perancangan jaringan semantik memetakan alur transisi dan navigasi halaman yang menghubungkan antar-halaman antarmuka (T001 s.d. T008) yang digunakan di dalam sistem.

```mermaid
flowchart TD
    T001((T001: Login)) <--> T002((T002: Register))
    T001 <--> T003((T003: Dashboard WAF))
    T003 <--> T007_top((T007: Detail Log))
    T003 <--> T005((T005: IP Terblokir))
    T003 <--> T004((T004: Log WAF))
    T003 <--> T008((T008: Grafik Statistik))
    T003 <--> T006((T006: Pengaturan))
    T003 <--> T007_bot((T007: Detail Log))
    
    T007_top <--> T005
    T007_bot <--> T006
    T008 <--> T004
    T008 <--> T006
```
