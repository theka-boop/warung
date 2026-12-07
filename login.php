<?php
session_start();
require 'config.php';

// Ambil return URL jika ada
$return_url = $_GET['return'] ?? '';
$message = $_GET['message'] ?? '';

// Cek jika ada parameter GET untuk mengubah mode simulasi agar mudah diubah dari UI
if (isset($_GET['toggle_waf_sim'])) {
    $_SESSION['waf_simulate_vulnerability'] = $_GET['toggle_waf_sim'] === 'rentan';
    // Redirect untuk membersihkan query parameter GET agar URL rapi
    $redirect = strtok($_SERVER["REQUEST_URI"], '?');
    $params = [];
    if (!empty($return_url)) {
        $params['return'] = $return_url;
    }
    if (!empty($message)) {
        $params['message'] = $message;
    }
    if (!empty($params)) {
        $redirect .= '?' . http_build_query($params);
    }
    header('Location: ' . $redirect);
    exit;
}

// Sinkronisasi dengan SECURE_MODE global jika didefinisikan
if (defined('SECURE_MODE')) {
    $_SESSION['waf_simulate_vulnerability'] = !SECURE_MODE;
}

// Default: Rentan jika belum diset di session
if (!isset($_SESSION['waf_simulate_vulnerability'])) {
    $_SESSION['waf_simulate_vulnerability'] = true;
}

// Inisialisasi variabel debug untuk visualisasi pengujian WAF
$debug_query_results = null;
$debug_query_string = '';
$debug_db_error = null;
$simulate_vulnerability = $_SESSION['waf_simulate_vulnerability'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $return_url = $_POST['return_url'] ?? '';

    // Cek proteksi brute force di tingkat aplikasi (Hanya aktif jika SECURE_MODE = true dan USE_BRUTEFORCE_WAF = true)
    if (defined('SECURE_MODE') && SECURE_MODE && defined('USE_BRUTEFORCE_WAF') && USE_BRUTEFORCE_WAF) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (check_ip_block_status($ip)) {
            http_response_code(429);
            die("Access Denied: Too many login attempts. Your IP has been temporarily blocked.");
        }
    }

    try {
        if ($simulate_vulnerability) {
            // Menggunakan query langsung tanpa prepared statement untuk pengujian WAF
            $query = "SELECT * FROM users WHERE username = '$username'";
            $debug_query_string = $query;
            $stmt = $pdo->query($query);
        } else {
            // Menggunakan prepared statement (aman)
            $query = "SELECT * FROM users WHERE username = ?";
            $debug_query_string = "SELECT * FROM users WHERE username = '" . $username . "' (Parameterized)";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$username]);
        }

        // Ambil semua hasil query untuk ditampilkan di halaman debug
        $debug_query_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Ambil baris pertama untuk mencocokkan password
        $user = !empty($debug_query_results) ? $debug_query_results[0] : null;

    } catch (PDOException $e) {
        $debug_db_error = $e->getMessage();
        $user = null;
    }

    if ($user && password_verify($password, $user['password'])) {
        // Cek status konfirmasi untuk customer
        if ($user['role'] === 'customer') {
            try {
                $stmt = $pdo->prepare("SELECT status FROM customer_registrations WHERE user_id = ?");
                $stmt->execute([$user['id']]);
                $registration = $stmt->fetch();
                
                if ($registration && $registration['status'] === 'pending') {
                    $error = "Akun Anda masih menunggu konfirmasi dari admin!";
                } elseif ($registration && $registration['status'] === 'rejected') {
                    $error = "Akun Anda ditolak. Silakan hubungi admin untuk informasi lebih lanjut.";
                } elseif (!$registration || $registration['status'] === 'confirmed') {
                    // Customer yang sudah dikonfirmasi atau customer lama (tanpa registrasi)
                    $_SESSION['user'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['user_id'] = $user['id'];
                    
                    // Redirect ke return URL jika ada, atau ke katalog
                    if (!empty($return_url)) {
                        $decoded_url = urldecode($return_url);
                        if (preg_match('/^(https?:)?\/\//i', $decoded_url)) {
                            header('Location: customer/katalog.php');
                        } else {
                            header('Location: ' . $decoded_url);
                        }
                    } else {
                        header('Location: customer/katalog.php');
                    }
                    exit;
                }
            } catch(PDOException $e) {
                // Jika tabel belum ada, izinkan login (untuk customer lama)
                $_SESSION['user'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_id'] = $user['id'];
                
                if (!empty($return_url)) {
                    $decoded_url = urldecode($return_url);
                    if (preg_match('/^(https?:)?\/\//i', $decoded_url)) {
                        header('Location: customer/katalog.php');
                    } else {
                        header('Location: ' . $decoded_url);
                    }
                } else {
                    header('Location: customer/katalog.php');
                }
                exit;
            }
        } else {
            // Admin langsung bisa login
            $_SESSION['user'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['user_id'] = $user['id'];
            header('Location: admin/dashboard.php');
            exit;
        }
    } else {
        $error = "Username atau password salah!";
        if (defined('SECURE_MODE') && SECURE_MODE && defined('USE_BRUTEFORCE_WAF') && USE_BRUTEFORCE_WAF) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            // Catat percobaan gagal brute force
            is_bruteforce($ip);
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="alternate icon" href="assets/favicon.ico">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }

        .login-box {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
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
        }

        .form-control:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        .btn-login {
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

        .btn-login:hover {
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

        .back-to-home {
            text-align: center;
            margin-top: 20px;
        }

        .back-to-home a {
            color: #667eea;
            text-decoration: none;
        }

        .back-to-home a:hover {
            text-decoration: underline;
        }

        .btn-back {
            width: 100%;
            padding: 12px;
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 10px;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .btn-back:hover {
            background: #5a6268;
        }

        /* WAF Debug Visualization Styles */
        .waf-debug-panel {
            margin-top: 30px;
            background: #1e1e24;
            border-radius: 12px;
            padding: 20px;
            color: #e2e8f0;
            font-family: 'Courier New', Courier, monospace;
            box-shadow: 0 4px 15px rgba(0,0,0,0.25);
            max-width: 800px;
            width: 100%;
        }

        .waf-debug-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #2d3748;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .waf-debug-title {
            font-size: 16px;
            color: #f6ad55;
            margin: 0;
            font-weight: bold;
        }

        .waf-status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .waf-status-rentan {
            background-color: #e53e3e;
            color: white;
        }

        .waf-status-aman {
            background-color: #38a169;
            color: white;
        }

        .waf-toggle-btn {
            background: #4a5568;
            color: #fff;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            font-family: sans-serif;
            transition: background 0.2s;
        }

        .waf-toggle-btn:hover {
            background: #718096;
        }

        .waf-query-box {
            background: #2d3748;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            word-break: break-all;
            border-left: 4px solid #3182ce;
        }

        .waf-table-wrapper {
            overflow-x: auto;
        }

        .waf-results-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            text-align: left;
        }

        .waf-results-table th, .waf-results-table td {
            padding: 8px 12px;
            border: 1px solid #4a5568;
        }

        .waf-results-table th {
            background-color: #2d3748;
            color: #cbd5e0;
        }

        .waf-results-table tr:nth-child(even) {
            background-color: #252529;
        }

        .waf-error-box {
            background-color: rgba(229, 62, 62, 0.2);
            border: 1px solid #e53e3e;
            color: #feb2b2;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .waf-info-text {
            color: #a0aec0;
            font-size: 12px;
            margin-bottom: 5px;
        }

        @media (max-width: 768px) {
            .login-container {
                padding: 10px;
                flex-direction: column;
                align-items: center;
                min-height: auto;
            }

            .login-box {
                padding: 30px 20px;
            }

            .login-header h1 {
                font-size: 24px;
            }

            .form-control {
                padding: 10px 12px;
                font-size: 14px;
            }

            .btn-login {
                padding: 10px;
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>Silahkan Login</h1>
            </div>


            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="return_url" value="<?= htmlspecialchars($return_url) ?>">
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

                <button type="submit" class="btn-login">Login</button>
            </form>

            <a href="customer/katalog.php" class="btn-back">Kembali ke Halaman Awal</a>

            <div class="back-to-home">
                <a href="signup.php">Belum punya akun? Daftar di sini</a>
            </div>
        </div>

        <!-- Panel Visualisasi Debugging WAF & SQL Injection -->
        <div class="waf-debug-panel">
            <div class="waf-debug-header">
                <h2 class="waf-debug-title">🛡️ WAF & Query Debugger</h2>
                <div>
                    <?php if ($simulate_vulnerability): ?>
                        <span class="waf-status-badge waf-status-rentan">Status: Rentan (SQLi Active)</span>
                        <a href="?toggle_waf_sim=aman" class="waf-toggle-btn">Aktifkan Proteksi</a>
                    <?php else: ?>
                        <span class="waf-status-badge waf-status-aman">Status: Aman (Prepared Statement)</span>
                        <a href="?toggle_waf_sim=rentan" class="waf-toggle-btn">Simulasi Kerentanan</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                <div class="waf-info-text"><strong>Input Form POST:</strong></div>
                <div class="waf-query-box" style="border-left: 4px solid #a0aec0;">
                    <strong>Username:</strong> <span style="color: #f6ad55;"><?= htmlspecialchars($username) ?></span><br>
                    <strong>Password:</strong> <span style="color: #f6ad55;"><?= htmlspecialchars($password) ?></span>
                </div>

                <div class="waf-info-text"><strong>SQL Query yang dijalankan:</strong></div>
                <div class="waf-query-box">
                    <code><?= htmlspecialchars($debug_query_string) ?></code>
                </div>

                <?php if ($debug_db_error): ?>
                    <div class="waf-info-text"><strong>Database Error:</strong></div>
                    <div class="waf-error-box">
                        <?= htmlspecialchars($debug_db_error) ?>
                    </div>
                <?php else: ?>
                    <div class="waf-info-text"><strong>Hasil Query (Data Reflection):</strong></div>
                    <div class="waf-table-wrapper">
                        <?php if (!empty($debug_query_results)): ?>
                            <table class="waf-results-table">
                                <thead>
                                    <tr>
                                        <?php foreach (array_keys($debug_query_results[0]) as $column): ?>
                                            <th><?= htmlspecialchars($column) ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($debug_query_results as $row): ?>
                                        <tr>
                                            <?php foreach ($row as $val): ?>
                                                <td>
                                                    <?php 
                                                        if (is_null($val)) {
                                                            echo '<em>NULL</em>';
                                                        } elseif (strlen($val) > 50) {
                                                            echo htmlspecialchars(substr($val, 0, 50)) . '...';
                                                        } else {
                                                            echo htmlspecialchars($val);
                                                        }
                                                    ?>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div style="color: #a0aec0; padding: 10px; text-align: center; background: #2d3748; border-radius: 6px;">
                                Tidak ada data yang ditemukan (0 rows).
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div style="color: #a0aec0; text-align: center; padding: 20px 0;">
                    Kirim form login untuk melihat data reflection hasil query SQL di sini.
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
        <?php if (!empty($message)): ?>
            Swal.fire({
                icon: 'info',
                title: 'Info',
                text: '<?= htmlspecialchars($message, ENT_QUOTES) ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php endif; ?>

        <?php if (isset($error)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Login Gagal',
                text: '<?= htmlspecialchars($error, ENT_QUOTES) ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php endif; ?>
    </script>
</body>
</html>
