<?php
session_start();
require 'config.php';
require_once __DIR__ . '/includes/region_lock.php';
require_once __DIR__ . '/includes/whatsapp.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $alamat = trim($_POST['alamat']);
    $no_hp = $_POST['no_hp'] ?? '';

    $locationCheck = region_lock_validate_signup_location(
        $_POST['signup_lat'] ?? null,
        $_POST['signup_lng'] ?? null,
        $_POST['signup_accuracy'] ?? null
    );

    $phoneCheck = validate_signup_phone($no_hp);

    if (!$locationCheck['ok']) {
        $error = $locationCheck['message'];
    } elseif (!$phoneCheck['ok']) {
        $error = $phoneCheck['message'];
    } elseif (empty($alamat)) {
        $error = 'Alamat tidak boleh kosong!';
    } else {
        $no_hp = $phoneCheck['normalized'];
        // Otomatis tambahkan "Cicalengka, Kabupaten Bandung" di belakang alamat
        // Hapus dulu jika sudah ada (untuk menghindari duplikasi)
        $alamat_lower = strtolower($alamat);
        if (strpos($alamat_lower, 'cicalengka') !== false || strpos($alamat_lower, 'bandung') !== false) {
            // Jika sudah ada, gunakan alamat yang sudah ada
            $alamat_final = $alamat;
        } else {
            // Tambahkan otomatis
            $alamat_final = $alamat . ', Cicalengka, Kabupaten Bandung';
        }
        try {
            // Cek apakah username sudah ada
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            
            if ($stmt->fetch()) {
                $error = "Username sudah digunakan!";
            } else {
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user dengan status pending (kita akan gunakan field tambahan)
                // Karena tabel users tidak punya field status, kita buat tabel baru untuk registrasi
                $pdo->beginTransaction();
                
                // Insert ke users
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'customer')");
                $stmt->execute([$username, $hashedPassword]);
                $user_id = $pdo->lastInsertId();
                
                // Insert ke customer_registrations
                $stmt = $pdo->prepare("INSERT INTO customer_registrations (user_id, alamat, no_hp, status, created_at) VALUES (?, ?, ?, 'pending', NOW())");
                $stmt->execute([$user_id, $alamat_final, $no_hp]);
                
                $pdo->commit();
                $success = "Pendaftaran berhasil! Silakan tunggu konfirmasi dari admin untuk bisa login.";
                $return_url = $_GET['return'] ?? 'customer/katalog.php';
            }
        } catch(PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Error: " . $e->getMessage();
        }
    }
}

$return_url = $_GET['return'] ?? '';
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Customer</title>
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="alternate icon" href="assets/favicon.ico">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .signup-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }

        .signup-box {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 450px;
        }

        .signup-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .signup-header h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .signup-header p {
            color: #666;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }

        .form-control:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        textarea.form-control {
            min-height: 80px;
            resize: vertical;
        }

        .form-help {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
        }

        .btn-signup {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.3s;
        }

        .btn-signup:hover {
            background: #5a6fd1;
        }

        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: white;
        }

        .alert-danger {
            background-color: #ff4e4e;
        }

        .alert-success {
            background-color: #4caf50;
        }

        .back-to-login {
            text-align: center;
            margin-top: 20px;
        }

        .back-to-login a {
            color: #667eea;
            text-decoration: none;
        }

        .back-to-login a:hover {
            text-decoration: underline;
        }

        .warning-box {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .location-status {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.4;
        }

        .location-status i {
            margin-top: 2px;
        }

        .location-pending {
            background: #eff6ff;
            border: 1px solid #93c5fd;
            color: #1e40af;
        }

        .location-ok {
            background: #ecfdf5;
            border: 1px solid #6ee7b7;
            color: #065f46;
        }

        .location-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .btn-signup:disabled {
            background: #94a3b8;
            cursor: not-allowed;
        }

        @media (max-width: 768px) {
            .signup-container {
                padding: 10px;
            }

            .signup-box {
                padding: 30px 20px;
            }

            .signup-header h1 {
                font-size: 24px;
            }

            .signup-header p {
                font-size: 13px;
            }

            .form-control {
                padding: 10px 12px;
                font-size: 14px;
            }

            textarea.form-control {
                min-height: 70px;
            }

            .btn-signup {
                padding: 10px;
                font-size: 15px;
            }

            .warning-box {
                font-size: 12px;
                padding: 10px;
            }

            .form-help {
                font-size: 11px;
            }
        }
    </style>
</head>
<body>
    <div class="signup-container">
        <div class="signup-box">
            <div class="signup-header">
                <h1>Daftar Customer</h1>
                <p>Khusus untuk warga Cicalengka, Kabupaten Bandung</p>
            </div>

            <div class="warning-box">
                <strong>⚠️ Perhatian:</strong> Pendaftaran hanya untuk warga <strong>Cicalengka, Kabupaten Bandung</strong>. Lokasi GPS Anda akan diverifikasi (radius ~<?= (int) CICALENGKA_RADIUS_KM ?> km dari pusat Cicalengka). Akun aktif setelah dikonfirmasi admin.
            </div>

            <div id="locationStatus" class="location-status location-pending">
                <i class="fas fa-location-crosshairs"></i>
                <span id="locationStatusText">Memverifikasi lokasi Anda...</span>
            </div>

            <?php if (!isset($success)): ?>
                <form method="POST" action="" id="signupForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="signup_lat" id="signup_lat" value="">
                    <input type="hidden" name="signup_lng" id="signup_lng" value="">
                    <input type="hidden" name="signup_accuracy" id="signup_accuracy" value="">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" 
                               name="username" 
                               id="username" 
                               class="form-control" 
                               required 
                               autofocus>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" 
                               name="password" 
                               id="password" 
                               class="form-control" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="alamat">Nama Jalan</label>
                        <textarea name="alamat" 
                                  id="alamat" 
                                  class="form-control" 
                                  placeholder="Contoh: Jl. Raya Cicalengka No. 123"
                                  required
                                  rows="3"></textarea>
                        <div class="form-help">* Tulis nama jalan Anda saja. "Cicalengka, Kabupaten Bandung" akan ditambahkan otomatis. Bisa menggunakan "Jl" atau "Jalan".</div>
                    </div>

                    <div class="form-group">
                        <label for="no_hp">No. WhatsApp <span style="color:#ef4444;">*</span></label>
                        <input type="tel" 
                               name="no_hp" 
                               id="no_hp" 
                               class="form-control" 
                               placeholder="081234567890"
                               required
                               inputmode="numeric"
                               autocomplete="tel">
                        <div class="form-help">Wajib diisi. Admin akan menghubungi via WhatsApp untuk konfirmasi pendaftaran & pesanan.</div>
                    </div>

                    <button type="submit" class="btn-signup" id="btnSignup" disabled>Daftar</button>
                    <p class="form-help" style="text-align:center;margin-top:10px;">
                        Tombol aktif setelah lokasi terkonfirmasi di area Cicalengka.
                    </p>
                </form>

                <div class="back-to-login">
                    <a href="login.php<?= !empty($return_url) ? '?return=' . urlencode($return_url) : '' ?>">Sudah punya akun? Login di sini</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
        (function() {
            const CICALENGKA = {
                lat: <?= CICALENGKA_CENTER_LAT ?>,
                lng: <?= CICALENGKA_CENTER_LNG ?>,
                radiusKm: <?= CICALENGKA_RADIUS_KM ?>
            };

            const statusEl = document.getElementById('locationStatus');
            const statusText = document.getElementById('locationStatusText');
            const btnSignup = document.getElementById('btnSignup');
            const latInput = document.getElementById('signup_lat');
            const lngInput = document.getElementById('signup_lng');
            const accInput = document.getElementById('signup_accuracy');
            const form = document.getElementById('signupForm');

            if (!statusEl || !form) return;

            function setStatus(type, message) {
                statusEl.className = 'location-status location-' + type;
                statusText.textContent = message;
            }

            function haversineKm(lat1, lng1, lat2, lng2) {
                const R = 6371;
                const dLat = (lat2 - lat1) * Math.PI / 180;
                const dLng = (lng2 - lng1) * Math.PI / 180;
                const a = Math.sin(dLat / 2) ** 2
                    + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180)
                    * Math.sin(dLng / 2) ** 2;
                return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            }

            function applyLocation(lat, lng, accuracy) {
                latInput.value = lat;
                lngInput.value = lng;
                accInput.value = accuracy != null ? accuracy : '';

                const km = haversineKm(lat, lng, CICALENGKA.lat, CICALENGKA.lng);

                if (accuracy > 5000) {
                    setStatus('error', 'Akurasi GPS terlalu rendah. Coba di luar ruangan.');
                    btnSignup.disabled = true;
                    return;
                }

                if (km <= CICALENGKA.radiusKm) {
                    setStatus('ok', 'Lokasi terverifikasi: Anda berada di area Cicalengka (~' + km.toFixed(1) + ' km dari pusat).');
                    btnSignup.disabled = false;
                } else {
                    setStatus('error', 'Anda di luar area Cicalengka (~' + km.toFixed(1) + ' km). Pendaftaran tidak tersedia.');
                    btnSignup.disabled = true;
                }
            }

            function requestLocation() {
                if (!navigator.geolocation) {
                    setStatus('error', 'Browser tidak mendukung GPS. Gunakan perangkat lain.');
                    return;
                }

                setStatus('pending', 'Meminta izin lokasi... Izinkan akses GPS untuk melanjutkan.');

                navigator.geolocation.getCurrentPosition(
                    function(pos) {
                        applyLocation(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy);
                    },
                    function(err) {
                        let msg = 'Gagal mendapatkan lokasi.';
                        if (err.code === 1) msg = 'Akses lokasi ditolak. Izinkan lokasi di browser untuk daftar.';
                        else if (err.code === 2) msg = 'Lokasi tidak tersedia. Aktifkan GPS perangkat.';
                        else if (err.code === 3) msg = 'Waktu habis. Klik Daftar untuk coba lagi setelah lokasi siap.';
                        setStatus('error', msg);
                        btnSignup.disabled = true;
                    },
                    { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
                );
            }

            requestLocation();

            form.addEventListener('submit', function(e) {
                if (!latInput.value || !lngInput.value) {
                    e.preventDefault();
                    setStatus('error', 'Lokasi belum terverifikasi.');
                    requestLocation();
                    return;
                }
                const km = haversineKm(
                    parseFloat(latInput.value),
                    parseFloat(lngInput.value),
                    CICALENGKA.lat,
                    CICALENGKA.lng
                );
                if (km > CICALENGKA.radiusKm) {
                    e.preventDefault();
                    setStatus('error', 'Lokasi di luar area Cicalengka.');
                }
            });
        })();
    </script>
    <script>
        <?php if (isset($error)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: '<?= htmlspecialchars($error, ENT_QUOTES) ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php endif; ?>

        <?php if (isset($success)): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '<?= htmlspecialchars($success, ENT_QUOTES) ?>',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                window.location.href = '<?= htmlspecialchars($return_url ?: 'customer/katalog.php', ENT_QUOTES) ?>';
            });
        <?php endif; ?>
    </script>
</body>
</html>

