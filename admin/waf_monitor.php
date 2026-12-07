<?php
session_start();
require '../config.php';

// Verifikasi auth admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$log_files = [
    'WAF' => __DIR__ . '/../waf/logs/waf.log',
    'Payment' => __DIR__ . '/../waf/logs/payment_security.log'
];
$waf_config_file = __DIR__ . '/../waf/waf.php';

// Ajax handler untuk toggle modul WAF
if (isset($_POST['action']) && $_POST['action'] === 'toggle_waf') {
    // Validasi CSRF di tingkat aplikasi
    if (defined('SECURE_MODE') && SECURE_MODE) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'CSRF Token Invalid (Application Level)']);
            exit;
        }
    }
    $module = $_POST['module'] ?? '';
    $status = ($_POST['status'] === 'true') ? 'true' : 'false';
    
    if (in_array($module, ['USE_ML_WAF', 'USE_CSRF_WAF', 'USE_BRUTEFORCE_WAF'], true)) {
        if (file_exists($waf_config_file)) {
            $waf_code = file_get_contents($waf_config_file);
            $new_code = preg_replace(
                "/define\('{$module}',\s*(true|false)\);/",
                "define('{$module}', {$status});",
                $waf_code
            );
            
            if ($new_code !== null) {
                file_put_contents($waf_config_file, $new_code);
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'module' => $module, 'status' => $status === 'true']);
                exit;
            }
        }
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Gagal mengubah konfigurasi']);
    exit;
}

// Handler untuk membersihkan log
if (isset($_POST['action']) && $_POST['action'] === 'clear_logs') {
    // Validasi CSRF di tingkat aplikasi
    if (defined('SECURE_MODE') && SECURE_MODE) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            header('Location: waf_monitor.php?error=CSRF Token Invalid (Application Level)');
            exit;
        }
    }
    foreach ($log_files as $file_path) {
        if (file_exists($file_path)) {
            file_put_contents($file_path, '');
        }
    }
    if (isset($pdo)) {
        try {
            $pdo->exec("TRUNCATE TABLE `waf_logs`");
        } catch (PDOException $e) {
            // Abaikan jika tabel tidak ada
        }
    }
    header('Location: waf_monitor.php?success=Semua log berhasil dibersihkan');
    exit;
}

// 1. Baca Konfigurasi Aktif WAF
$is_ml_active = false;
$is_csrf_active = false;
$is_bf_active = false;

if (file_exists($waf_config_file)) {
    $waf_code = file_get_contents($waf_config_file);
    if (preg_match("/define\('USE_ML_WAF',\s*(true|false)\);/", $waf_code, $matches)) {
        $is_ml_active = $matches[1] === 'true';
    }
    if (preg_match("/define\('USE_CSRF_WAF',\s*(true|false)\);/", $waf_code, $matches)) {
        $is_csrf_active = $matches[1] === 'true';
    }
    if (preg_match("/define\('USE_BRUTEFORCE_WAF',\s*(true|false)\);/", $waf_code, $matches)) {
        $is_bf_active = $matches[1] === 'true';
    }
}

// 2. Baca & Parse Log WAF + Payment Security
$logs = [];
$stats = [
    'total' => 0,
    'ml' => 0,
    'ml_sqli' => 0,
    'ml_xss' => 0,
    'ml_traversal' => 0,
    'ml_other' => 0,
    'csrf' => 0,
    'bruteforce' => 0,
    'payment' => 0
];
$top_ips = [];
$trend_data = [];

$loaded_from_db = false;

if (isset($pdo)) {
    try {
        $stmt_count = $pdo->query("SELECT COUNT(*) FROM `waf_logs`");
        $count = $stmt_count->fetchColumn();
        
        if ($count > 0) {
            $loaded_from_db = true;
            
            $db_logs_stmt = $pdo->query("SELECT * FROM `waf_logs` ORDER BY `created_at` DESC LIMIT 1000");
            $db_logs = $db_logs_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($db_logs as $row) {
                $stats['total']++;
                
                $ip = $row['ip_address'];
                $type = $row['attack_type'];
                $classification = $row['classification'];
                $confidence = $row['confidence_score'];
                $payload_raw = $row['payload'];
                $timestamp = $row['created_at'];
                
                $pred = '';
                $conf = '';
                $primary_type = $type;
                
                if ($type === 'CSRF') {
                    $stats['csrf']++;
                    $primary_type = 'BLOCK-CSRF';
                } elseif ($type === 'Brute Force') {
                    $stats['bruteforce']++;
                    $primary_type = 'BLOCK-BRUTEFORCE';
                } elseif ($type === 'ML Engine Error') {
                    $primary_type = 'ERROR-ML';
                } else {
                    $stats['ml']++;
                    $primary_type = 'BLOCK-ML';
                    $pred = strtolower($type);
                    $conf = $confidence !== null ? number_format($confidence, 2) : '';
                    
                    if ($pred === 'sqli') {
                        $stats['ml_sqli']++;
                    } elseif ($pred === 'xss') {
                        $stats['ml_xss']++;
                    } elseif (in_array($pred, ['directory_traversal', 'traversal'])) {
                        $stats['ml_traversal']++;
                    } else {
                        $stats['ml_other']++;
                    }
                }
                
                // IP Frequency
                if (!isset($top_ips[$ip])) {
                    $top_ips[$ip] = 0;
                }
                $top_ips[$ip]++;
                
                // Trend harian
                $date = substr($timestamp, 0, 10);
                if (!isset($trend_data[$date])) {
                    $trend_data[$date] = 0;
                }
                $trend_data[$date]++;
                
                $logs[] = [
                    'source' => 'WAF (DB)',
                    'timestamp' => $timestamp,
                    'ip' => $ip,
                    'type' => $primary_type,
                    'prediction' => $pred,
                    'confidence' => $conf,
                    'payload' => $payload_raw,
                    'latency' => (isset($row['latency_ms']) && $row['latency_ms'] !== null) ? floatval($row['latency_ms']) : null
                ];
            }
        }
    } catch (PDOException $e) {
        // Fallback jika query DB gagal
    }
}

if (!$loaded_from_db) {
    $waf_log_file = $log_files['WAF'] ?? '';
    if (file_exists($waf_log_file)) {
        $handle = fopen($waf_log_file, 'r');
        if ($handle) {
            while (($line = fgets($handle)) !== false) {
                $line = trim($line);
                if (empty($line)) continue;
                
                $parts = explode(' | ', $line);
                if (count($parts) >= 3) {
                    // Check if log contains latency: date | ip | result | latency | payload
                    if (count($parts) >= 5) {
                        $timestamp = trim($parts[0]);
                        $ip = trim($parts[1]);
                        $type = trim($parts[2]);
                        $latency_raw = trim($parts[3]);
                        $payload_raw = trim($parts[4]);
                        $latency = ($latency_raw !== 'N/A') ? floatval(str_replace('ms', '', $latency_raw)) : null;
                    } else {
                        $timestamp = trim($parts[0]);
                        $ip = trim($parts[1]);
                        $type = trim($parts[2]);
                        $payload_raw = isset($parts[3]) ? trim($parts[3]) : '';
                        $latency = null;
                    }
                    
                    $stats['total']++;
                    
                    $pred = '';
                    $conf = '';
                    $primary_type = $type;
                    
                    if (strpos($type, 'BLOCK-ML') === 0) {
                        $stats['ml']++;
                        $sub_parts = explode(':', $type);
                        $primary_type = $sub_parts[0];
                        $pred = isset($sub_parts[1]) ? trim($sub_parts[1]) : '';
                        $conf = isset($sub_parts[2]) ? trim($sub_parts[2]) : '';
                        
                        if ($pred === 'sqli') {
                            $stats['ml_sqli']++;
                        } elseif ($pred === 'xss') {
                            $stats['ml_xss']++;
                        } elseif ($pred === 'directory_traversal' || $pred === 'traversal') {
                            $stats['ml_traversal']++;
                        } else {
                            $stats['ml_other']++;
                        }
                    } elseif ($type === 'BLOCK-CSRF') {
                        $stats['csrf']++;
                    } elseif ($type === 'BLOCK-BRUTEFORCE') {
                        $stats['bruteforce']++;
                    }
                    
                    // IP Frequency
                    if (!isset($top_ips[$ip])) {
                        $top_ips[$ip] = 0;
                    }
                    $top_ips[$ip]++;
                    
                    // Trend harian
                    $date = substr($timestamp, 0, 10);
                    if (!isset($trend_data[$date])) {
                        $trend_data[$date] = 0;
                    }
                    $trend_data[$date]++;
                    
                    $logs[] = [
                        'source' => 'WAF (File)',
                        'timestamp' => $timestamp,
                        'ip' => $ip,
                        'type' => $primary_type,
                        'prediction' => $pred,
                        'confidence' => $conf,
                        'payload' => $payload_raw,
                        'latency' => $latency
                    ];
                }
            }
            fclose($handle);
        }
    }
}

// Selalu baca Payment Security dari file (karena terpisah dari WAF)
$payment_log_file = $log_files['Payment'] ?? '';
if (file_exists($payment_log_file)) {
    $handle = fopen($payment_log_file, 'r');
    if ($handle) {
        while (($line = fgets($handle)) !== false) {
            $line = trim($line);
            if (empty($line)) continue;
            
            $parts = explode(' | ', $line);
            if (count($parts) >= 3) {
                $timestamp = trim($parts[0]);
                $ip = trim($parts[1]);
                $type = trim($parts[2]);
                $payload_raw = isset($parts[3]) ? trim($parts[3]) : '';
                
                $stats['total']++;
                $stats['payment']++;
                
                // IP Frequency
                if (!isset($top_ips[$ip])) {
                    $top_ips[$ip] = 0;
                }
                $top_ips[$ip]++;
                
                // Trend harian
                $date = substr($timestamp, 0, 10);
                if (!isset($trend_data[$date])) {
                    $trend_data[$date] = 0;
                }
                $trend_data[$date]++;
                
                $logs[] = [
                    'source' => 'Payment',
                    'timestamp' => $timestamp,
                    'ip' => $ip,
                    'type' => $type,
                    'prediction' => '',
                    'confidence' => '',
                    'payload' => $payload_raw
                ];
            }
        }
        fclose($handle);
    }
}

// Urutkan logs berdasarkan timestamp desc (terbaru terlebih dahulu)
usort($logs, function($a, $b) {
    return strcmp($b['timestamp'], $a['timestamp']);
});

// Top IPs (ambil 5 teratas)
arsort($top_ips);
$top_ips_sliced = array_slice($top_ips, 0, 5, true);

// Urutkan trend data berdasarkan tanggal
ksort($trend_data);
// Batasi trend data ke 15 hari terakhir untuk grafik agar tidak terlalu padat
$trend_data_sliced = array_slice($trend_data, -15, 15, true);

// Hitung rata-rata latensi ML
$ml_latencies = [];
foreach ($logs as $log) {
    if (isset($log['latency']) && $log['latency'] !== null && $log['latency'] > 0) {
        $ml_latencies[] = $log['latency'];
    }
}
$avg_latency = count($ml_latencies) > 0 ? array_sum($ml_latencies) / count($ml_latencies) : 0;

$latency_status = 'N/A';
$latency_color = '#64748b'; // Grey
$latency_text_color = '#64748b';

if (count($ml_latencies) > 0) {
    if ($avg_latency < 200) {
        $latency_status = 'Cepat (Aman)';
        $latency_color = '#10b981'; // Green
        $latency_text_color = '#10b981';
    } elseif ($avg_latency < 500) {
        $latency_status = 'Normal';
        $latency_color = '#f59e0b'; // Orange
        $latency_text_color = '#d97706';
    } else {
        $latency_status = 'Lambat (Shared Hosting Warning)';
        $latency_color = '#ef4444'; // Red
        $latency_text_color = '#ef4444';
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Serangan WAF</title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <link rel="alternate icon" href="../assets/favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }
        
        .header {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header-title-area {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-title-area i {
            font-size: 2.5rem;
            color: #ef4444;
        }

        .header h2 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 700;
        }

        .header p {
            margin: 0.2rem 0 0 0;
            font-size: 0.9rem;
            opacity: 0.7;
        }

        .btn-back {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(-3px);
        }

        /* Config Grid & Switches */
        .config-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .config-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 0.5rem;
        }

        .config-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .config-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .config-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
        }

        .config-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .config-label {
            font-weight: 600;
            font-size: 0.95rem;
            color: #1e293b;
        }

        .config-desc {
            font-size: 0.75rem;
            color: #64748b;
        }

        /* Switch Styling */
        .switch {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 24px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #cbd5e1;
            transition: .3s;
            border-radius: 24px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: #22c55e;
        }

        input:checked + .slider:before {
            transform: translateX(24px);
        }

        /* Metrics grid */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 1.25rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 1400px) {
            .metrics-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 768px) {
            .metrics-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .metrics-grid {
                grid-template-columns: 1fr;
            }
        }

        .metric-card {
            background: white;
            border-radius: 15px;
            padding: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            border-left: 5px solid #64748b;
            transition: transform 0.2s;
        }

        .metric-card:hover {
            transform: translateY(-3px);
        }

        .metric-card.total { border-left-color: #0f172a; }
        .metric-card.ml { border-left-color: #ef4444; }
        .metric-card.csrf { border-left-color: #3b82f6; }
        .metric-card.bruteforce { border-left-color: #f59e0b; }
        .metric-card.payment { border-left-color: #8b5cf6; }
        .metric-card.latency { border-left-color: #10b981; }

        .metric-details h3 {
            margin: 0;
            font-size: 0.8rem;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .metric-details .number {
            font-size: 1.6rem;
            font-weight: 700;
            color: #1e293b;
            margin-top: 0.25rem;
        }

        .metric-icon {
            font-size: 1.8rem;
            opacity: 0.8;
        }

        .total .metric-icon { color: #0f172a; }
        .ml .metric-icon { color: #ef4444; }
        .csrf .metric-icon { color: #3b82f6; }
        .bruteforce .metric-icon { color: #f59e0b; }
        .payment .metric-icon { color: #8b5cf6; }

        /* Charts Section */
        .charts-row {
            display: grid;
            grid-template-columns: 2.2fr 1.8fr 1.5fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 1200px) {
            .charts-row {
                grid-template-columns: 1.2fr 1fr;
            }
        }

        @media (max-width: 768px) {
            .charts-row {
                grid-template-columns: 1fr;
            }
        }

        .chart-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
        }

        .chart-header {
            font-size: 1rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .chart-container {
            position: relative;
            flex-grow: 1;
            min-height: 250px;
        }

        /* Top IPs list */
        .ip-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .ip-item:last-child {
            border-bottom: none;
        }

        .ip-address {
            font-family: monospace;
            font-size: 0.95rem;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .ip-count {
            background: #f1f5f9;
            color: #475569;
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        /* Log Table Area */
        .logs-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .logs-section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 1rem;
        }

        .logs-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .logs-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        /* Filter Controls */
        .controls-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .filter-tabs {
            display: flex;
            gap: 0.25rem;
            background: #f1f5f9;
            padding: 0.25rem;
            border-radius: 8px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 0.5rem 1rem;
            border-radius: 6px;
            border: none;
            background: transparent;
            color: #64748b;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.85rem;
        }

        .filter-tab.active {
            background: white;
            color: #1e293b;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .search-container {
            position: relative;
            max-width: 350px;
            width: 100%;
        }

        .search-container i {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }

        .search-input-field {
            width: 100%;
            padding: 0.5rem 1rem 0.5rem 2.25rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.875rem;
            background-color: #f8fafc;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .search-input-field:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            background-color: white;
        }

        /* Table custom styling */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        th {
            background-color: #f8fafc;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #475569;
            border-bottom: 2px solid #e2e8f0;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-ml {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }

        .badge-sqli {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }

        .badge-xss {
            background-color: #ffedd5;
            color: #c2410c;
            border: 1px solid #fed7aa;
        }

        .badge-traversal {
            background-color: #fef9c3;
            color: #854d0e;
            border: 1px solid #fef08a;
        }

        .badge-csrf {
            background-color: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        .badge-bruteforce {
            background-color: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .badge-payment {
            background-color: #f5f3ff;
            color: #6d28d9;
            border: 1px solid #ddd6fe;
        }

        .badge-error {
            background-color: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .time-cell {
            color: #64748b;
            font-size: 0.85rem;
        }

        .ip-cell {
            font-family: monospace;
            font-weight: 500;
        }

        .btn-inspect {
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            background-color: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
            font-size: 0.8rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .btn-inspect:hover {
            background-color: #e2e8f0;
            color: #0f172a;
        }

        /* Pagination style */
        .pagination-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .pagination-info {
            font-size: 0.85rem;
            color: #64748b;
        }

        .pagination-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-page {
            padding: 0.5rem 1rem;
            border: 1px solid #cbd5e1;
            background: white;
            color: #475569;
            border-radius: 6px;
            font-size: 0.85rem;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.2s;
        }

        .btn-page:hover:not(:disabled) {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #1e293b;
        }

        .btn-page:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Modal styling */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
        }

        .modal.open {
            display: flex;
        }

        .modal-content {
            background-color: white;
            border-radius: 15px;
            width: 100%;
            max-width: 650px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            animation: modalSlideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            margin: 1.5rem;
        }

        @keyframes modalSlideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            background-color: #0f172a;
            color: white;
            padding: 1.25rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .modal-close {
            background: transparent;
            border: none;
            color: #94a3b8;
            font-size: 1.5rem;
            cursor: pointer;
            transition: color 0.2s;
        }

        .modal-close:hover {
            color: white;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
            background-color: #f8fafc;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        .meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }

        .meta-label {
            font-size: 0.75rem;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 600;
        }

        .meta-val {
            font-size: 0.9rem;
            color: #1e293b;
            font-weight: 500;
        }

        .payload-pre {
            background-color: #0f172a;
            color: #38bdf8;
            padding: 1.25rem;
            border-radius: 8px;
            font-family: 'Courier New', Courier, monospace;
            font-size: 0.85rem;
            overflow-x: auto;
            max-height: 280px;
            border: 1px solid #1e293b;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #64748b;
        }

        .empty-state i {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: #334155;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    <div class="container">
        <!-- Banner Header -->
        <div class="header">
            <div class="header-title-area">
                <i class="fas fa-shield-halved"></i>
                <div>
                    <h2>Monitoring Serangan Keamanan</h2>
                    <p>Melihat, menganalisis, dan mengontrol aktivitas filter keamanan WAF & Log Proteksi Transaksi</p>
                </div>
            </div>
            <a href="dashboard.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>

        <!-- WAF Config Panel -->
        <div class="config-section">
            <div class="config-title">
                <i class="fas fa-sliders-h"></i> Status Keaktifan Modul WAF
            </div>
            <div class="config-grid">
                <!-- ML WAF -->
                <div class="config-card">
                    <div class="config-info">
                        <span class="config-label">Machine Learning Filter</span>
                        <span class="config-desc">Menganalisis request GET/POST via model AI</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="toggle-ml" <?= $is_ml_active ? 'checked' : '' ?> onchange="toggleModule('USE_ML_WAF', this.checked)">
                        <span class="slider"></span>
                    </label>
                </div>
                <!-- CSRF WAF -->
                <div class="config-card">
                    <div class="config-info">
                        <span class="config-label">CSRF Protection</span>
                        <span class="config-desc">Validasi token unik pada form POST</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="toggle-csrf" <?= $is_csrf_active ? 'checked' : '' ?> onchange="toggleModule('USE_CSRF_WAF', this.checked)">
                        <span class="slider"></span>
                    </label>
                </div>
                <!-- Brute Force WAF -->
                <div class="config-card">
                    <div class="config-info">
                        <span class="config-label">Brute-Force Shield</span>
                        <span class="config-desc">Membatasi laju login gagal berulang kali</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="toggle-bf" <?= $is_bf_active ? 'checked' : '' ?> onchange="toggleModule('USE_BRUTEFORCE_WAF', this.checked)">
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Metrics Grid -->
        <div class="metrics-grid">
            <div class="metric-card total">
                <div class="metric-details">
                    <h3>Total Dicegah</h3>
                    <div class="number"><?= $stats['total'] ?></div>
                </div>
                <i class="fas fa-ban metric-icon"></i>
            </div>
            <div class="metric-card ml">
                <div class="metric-details">
                    <h3>Blokir ML WAF</h3>
                    <div class="number"><?= $stats['ml'] ?></div>
                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.25rem; font-weight: 500;">
                        SQLi: <strong><?= $stats['ml_sqli'] ?></strong> | 
                        XSS: <strong><?= $stats['ml_xss'] ?></strong> | 
                        Dir Traversal: <strong><?= $stats['ml_traversal'] ?></strong>
                    </div>
                </div>
                <i class="fas fa-brain metric-icon"></i>
            </div>
            <div class="metric-card csrf">
                <div class="metric-details">
                    <h3>Blokir CSRF</h3>
                    <div class="number"><?= $stats['csrf'] ?></div>
                </div>
                <i class="fas fa-key metric-icon"></i>
            </div>
            <div class="metric-card bruteforce">
                <div class="metric-details">
                    <h3>Blokir BruteForce</h3>
                    <div class="number"><?= $stats['bruteforce'] ?></div>
                </div>
                <i class="fas fa-shield-virus metric-icon"></i>
            </div>
            <div class="metric-card payment">
                <div class="metric-details">
                    <h3>Bypass Webhook</h3>
                    <div class="number"><?= $stats['payment'] ?></div>
                </div>
                <i class="fas fa-file-invoice-dollar metric-icon"></i>
            </div>
            <div class="metric-card latency" style="border-left-color: <?= $latency_color ?>;">
                <div class="metric-details">
                    <h3>Latensi ML WAF</h3>
                    <div class="number" style="color: <?= $latency_text_color ?>;"><?= count($ml_latencies) > 0 ? number_format($avg_latency, 1) . ' <span style="font-size:1rem;">ms</span>' : 'N/A' ?></div>
                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 0.25rem; font-weight: 500;">
                        Status: <strong style="color: <?= $latency_text_color ?>;"><?= $latency_status ?></strong>
                    </div>
                </div>
                <i class="fas fa-stopwatch metric-icon" style="color: <?= $latency_color ?>;"></i>
            </div>
        </div>

        <!-- Visual Analytics Grid -->
        <div class="charts-row">
            <!-- Attack Trend Line -->
            <div class="chart-card">
                <div class="chart-header">
                    <i class="fas fa-chart-area" style="color: #3b82f6;"></i> Tren Percobaan Serangan Harian (15 Hari Terakhir)
                </div>
                <div class="chart-container">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
            <!-- Classification Doughnut Chart -->
            <div class="chart-card">
                <div class="chart-header">
                    <i class="fas fa-chart-pie" style="color: #10b981;"></i> Proporsi Klasifikasi Serangan
                </div>
                <div class="chart-container" style="display:flex; justify-content:center; align-items:center;">
                    <canvas id="distributionChart"></canvas>
                </div>
            </div>
            <!-- Top IPs list -->
            <div class="chart-card">
                <div class="chart-header">
                    <i class="fas fa-skull-crossbones" style="color: #ef4444;"></i> Top IP Sumber Serangan
                </div>
                <div style="flex-grow: 1; display: flex; flex-direction: column; justify-content: center;">
                    <?php if (empty($top_ips_sliced)): ?>
                        <div style="text-align: center; color: #64748b; padding: 1rem 0;">
                            Belum ada aktivitas serangan
                        </div>
                    <?php else: ?>
                        <?php foreach ($top_ips_sliced as $ip => $count): ?>
                            <div class="ip-item">
                                <div class="ip-address">
                                    <i class="fas fa-server" style="color:#64748b; font-size:0.8rem;"></i>
                                    <span><?= htmlspecialchars($ip) ?></span>
                                </div>
                                <span class="ip-count"><?= $count ?> blokir</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Logs Section -->
        <div class="logs-section">
            <div class="logs-section-header">
                <div class="logs-title">
                    <i class="fas fa-list" style="color:#3b82f6;"></i> Log Aktivitas Serangan Terdeteksi
                </div>
                <div class="logs-actions">
                    <?php if ($stats['total'] > 0): ?>
                        <form id="clearForm" action="" method="POST" style="margin:0;">
                            <input type="hidden" name="action" value="clear_logs">
                            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                            <button type="button" class="btn btn-danger" onclick="confirmClearLogs()" style="display:inline-flex; align-items:center; gap:0.5rem;">
                                <i class="fas fa-trash-alt"></i> Hapus Semua Log
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Table Controls -->
            <div class="controls-row">
                <div class="filter-tabs">
                    <button class="filter-tab active" onclick="setFilter('ALL', this)">Semua</button>
                    <button class="filter-tab" onclick="setFilter('SQLI', this)">SQL Injection (SQLi)</button>
                    <button class="filter-tab" onclick="setFilter('XSS', this)">XSS</button>
                    <button class="filter-tab" onclick="setFilter('TRAVERSAL', this)">Directory Traversal</button>
                    <button class="filter-tab" onclick="setFilter('BLOCK-CSRF', this)">CSRF</button>
                    <button class="filter-tab" onclick="setFilter('BLOCK-BRUTEFORCE', this)">Brute Force</button>
                    <button class="filter-tab" onclick="setFilter('WEBHOOK_UNAUTHORIZED', this)">Webhook Spoof</button>
                </div>
                <div class="search-container">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" class="search-input-field" placeholder="Cari IP, waktu, tipe atau payload..." oninput="handleSearch(this.value)">
                </div>
            </div>

            <!-- Table -->
            <div class="table-responsive">
                <table id="logsTable">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th style="width: 180px;">Waktu Kejadian</th>
                            <th style="width: 140px;">IP Address</th>
                            <th style="width: 190px;">Kategori Serangan</th>
                            <th style="width: 90px; text-align: center;">Sumber</th>
                            <th>Pratinjau Request / Payload</th>
                            <th style="width: 100px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="logsTableBody">
                        <!-- Disisipkan via JS -->
                    </tbody>
                </table>
            </div>

            <!-- Pagination Row -->
            <div class="pagination-row" id="paginationRow">
                <div class="pagination-info" id="paginationInfo">
                    Menampilkan 0-0 dari 0 data
                </div>
                <div class="pagination-buttons">
                    <button class="btn-page" id="btnPrev" onclick="prevPage()"><i class="fas fa-chevron-left"></i> Sblm</button>
                    <button class="btn-page" id="btnNext" onclick="nextPage()">Lanjut <i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
        </div>
    </div>

    <!-- Payload Details Modal -->
    <div class="modal" id="detailsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-bug"></i> Detail Payload Serangan</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="modal-meta-grid">
                    <div class="meta-item">
                        <span class="meta-label">Waktu Kejadian</span>
                        <span class="meta-val" id="modalTime">-</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">IP Address</span>
                        <span class="meta-val" id="modalIp">-</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Kategori / Tipe Serangan</span>
                        <span class="meta-val" id="modalType">-</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Sumber Log</span>
                        <span class="meta-val" id="modalSource">-</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Latensi WAF</span>
                        <span class="meta-val" id="modalLatency">-</span>
                    </div>
                </div>
                <div style="margin-bottom: 0.5rem; font-weight: 600; font-size: 0.85rem; color:#475569;">RAW DATA REQUEST PAYLOAD:</div>
                <pre class="payload-pre" id="modalPayload">{}</pre>
            </div>
        </div>
    </div>

    <!-- Script Tag to Embed Data & Logic -->
    <script>
        // Data embed dari PHP
        const rawLogsData = <?= json_encode($logs) ?>;
        const csrfToken = '<?= generate_csrf_token() ?>';
        
        // State variables
        let filteredLogs = [...rawLogsData];
        let currentFilter = 'ALL';
        let searchQuery = '';
        let currentPage = 1;
        const rowsPerPage = 10;

        // Render Table & Pagination
        function renderTable() {
            const tableBody = document.getElementById('logsTableBody');
            const paginationRow = document.getElementById('paginationRow');
            
            if (filteredLogs.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <i class="fas fa-shield-virus"></i>
                                <h3>Tidak Ada Data Log</h3>
                                <p>Tidak ditemukan aktivitas serangan yang cocok dengan kriteria filter.</p>
                            </div>
                        </td>
                    </tr>
                `;
                paginationRow.style.display = 'none';
                return;
            }
            
            paginationRow.style.display = 'flex';
            
            // Urutan Penomoran
            const startIndex = (currentPage - 1) * rowsPerPage;
            const endIndex = Math.min(startIndex + rowsPerPage, filteredLogs.length);
            const pageData = filteredLogs.slice(startIndex, endIndex);
            
            let html = '';
            pageData.forEach((log, index) => {
                const globalIndex = startIndex + index + 1;
                
                // Styling Badge
                let badgeClass = 'badge-ml';
                let iconClass = 'fa-brain';
                let typeText = 'BLOCK-ML';
                
                if (log.type === 'BLOCK-ML') {
                    if (log.prediction === 'sqli') {
                        badgeClass = 'badge-sqli';
                        iconClass = 'fa-database';
                        typeText = log.confidence ? `SQLi (${log.confidence}%)` : 'SQL Injection';
                    } else if (log.prediction === 'xss') {
                        badgeClass = 'badge-xss';
                        iconClass = 'fa-code';
                        typeText = log.confidence ? `XSS (${log.confidence}%)` : 'XSS';
                    } else if (log.prediction === 'directory_traversal' || log.prediction === 'traversal') {
                        badgeClass = 'badge-traversal';
                        iconClass = 'fa-folder-open';
                        typeText = log.confidence ? `Dir Traversal (${log.confidence}%)` : 'Directory Traversal';
                    } else {
                        badgeClass = 'badge-ml';
                        iconClass = 'fa-brain';
                        typeText = log.confidence ? `ML Block (${log.confidence}%)` : 'ML Filter';
                    }
                } else if (log.type === 'BLOCK-CSRF') {
                    badgeClass = 'badge-csrf';
                    iconClass = 'fa-key';
                    typeText = 'BLOCK-CSRF';
                } else if (log.type === 'BLOCK-BRUTEFORCE') {
                    badgeClass = 'badge-bruteforce';
                    iconClass = 'fa-shield-virus';
                    typeText = 'BRUTEFORCE';
                } else if (log.type === 'WEBHOOK_UNAUTHORIZED') {
                    badgeClass = 'badge-payment';
                    iconClass = 'fa-file-invoice-dollar';
                    typeText = 'SPOOF WEBHOOK';
                } else if (log.type && log.type.startsWith('ERROR-ML')) {
                    badgeClass = 'badge-error';
                    iconClass = 'fa-triangle-exclamation';
                    typeText = 'ML ERROR';
                }
                
                // Trim payload preview
                let payloadPreview = '-';
                if (log.payload) {
                    try {
                        const parsed = JSON.parse(log.payload);
                        payloadPreview = JSON.stringify(parsed);
                        if (payloadPreview.length > 90) {
                            payloadPreview = payloadPreview.substring(0, 90) + '...';
                        }
                    } catch(e) {
                        payloadPreview = log.payload;
                        if (payloadPreview.length > 90) {
                            payloadPreview = payloadPreview.substring(0, 90) + '...';
                        }
                    }
                }
                
                let latencyHtml = '';
                if (log.latency !== null && log.latency !== undefined) {
                    let latencyColor = '#10b981'; // Green
                    if (log.latency > 500) {
                        latencyColor = '#ef4444'; // Red
                    } else if (log.latency > 200) {
                        latencyColor = '#f59e0b'; // Orange
                    }
                    latencyHtml = `<br><span style="font-size:0.7rem; color:${latencyColor}; font-weight:600; display:inline-block; margin-top:0.25rem;"><i class="fas fa-stopwatch"></i> ${log.latency} ms</span>`;
                }

                html += `
                    <tr>
                        <td>${globalIndex}</td>
                        <td class="time-cell">${escapeHtml(log.timestamp)}</td>
                        <td class="ip-cell">${escapeHtml(log.ip)}</td>
                        <td>
                            <span class="badge ${badgeClass}">
                                <i class="fas ${iconClass}"></i> ${typeText}
                            </span>
                            ${latencyHtml}
                        </td>
                        <td style="text-align: center;">
                            <span style="font-size:0.75rem; font-weight:600; padding:0.15rem 0.4rem; border-radius:4px; background:#f1f5f9; color:#475569;">
                                ${escapeHtml(log.source)}
                            </span>
                        </td>
                        <td style="font-family:monospace; font-size:0.8rem; word-break: break-all;">
                            ${escapeHtml(payloadPreview)}
                        </td>
                        <td style="text-align: center;">
                            <button class="btn-inspect" onclick="inspectLog(${startIndex + index})">
                                <i class="fas fa-search-plus"></i> Detail
                            </button>
                        </td>
                    </tr>
                `;
            });
            
            tableBody.innerHTML = html;
            
            // Update Info Pagination
            document.getElementById('paginationInfo').innerText = `Menampilkan ${startIndex + 1}-${endIndex} dari ${filteredLogs.length} data`;
            
            // Update Tombol Status
            document.getElementById('btnPrev').disabled = (currentPage === 1);
            document.getElementById('btnNext').disabled = (endIndex >= filteredLogs.length);
        }

        function escapeHtml(text) {
            if (!text) return '';
            return text
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        // Action Handlers
        function setFilter(filter, buttonElement) {
            const tabs = document.querySelectorAll('.filter-tab');
            tabs.forEach(tab => tab.classList.remove('active'));
            buttonElement.classList.add('active');

            currentFilter = filter;
            currentPage = 1;
            applyFilters();
        }

        function handleSearch(val) {
            searchQuery = val.toLowerCase().trim();
            currentPage = 1;
            applyFilters();
        }

        function applyFilters() {
            filteredLogs = rawLogsData.filter(log => {
                // Filter by Type
                let matchesType = false;
                if (currentFilter === 'ALL') {
                    matchesType = true;
                } else if (currentFilter === 'SQLI') {
                    matchesType = (log.type === 'BLOCK-ML' && log.prediction === 'sqli');
                } else if (currentFilter === 'XSS') {
                    matchesType = (log.type === 'BLOCK-ML' && log.prediction === 'xss');
                } else if (currentFilter === 'TRAVERSAL') {
                    matchesType = (log.type === 'BLOCK-ML' && (log.prediction === 'directory_traversal' || log.prediction === 'traversal'));
                } else {
                    matchesType = (log.type === currentFilter);
                }
                
                // Filter by Search
                const matchesSearch = !searchQuery || 
                    log.ip.toLowerCase().includes(searchQuery) || 
                    log.payload.toLowerCase().includes(searchQuery) ||
                    log.type.toLowerCase().includes(searchQuery) ||
                    (log.prediction && log.prediction.toLowerCase().includes(searchQuery)) ||
                    log.source.toLowerCase().includes(searchQuery) ||
                    log.timestamp.toLowerCase().includes(searchQuery);
                    
                return matchesType && matchesSearch;
            });
            
            renderTable();
        }

        // Navigation
        function prevPage() {
            if (currentPage > 1) {
                currentPage--;
                renderTable();
            }
        }

        function nextPage() {
            const maxPage = Math.ceil(filteredLogs.length / rowsPerPage);
            if (currentPage < maxPage) {
                currentPage++;
                renderTable();
            }
        }

        // Modal Inspector
        function inspectLog(indexInFiltered) {
            const log = filteredLogs[indexInFiltered];
            if (!log) return;
            
            document.getElementById('modalTime').innerText = log.timestamp;
            document.getElementById('modalIp').innerText = log.ip;
            document.getElementById('modalSource').innerText = log.source + ' Log';
            
            // Badge Type info di modal
            let badgeHtml = log.type;
            if (log.type === 'BLOCK-ML') {
                if (log.prediction === 'sqli') badgeHtml = `<span class="badge badge-sqli"><i class="fas fa-database"></i> SQL INJECTION (${log.confidence}%)</span>`;
                else if (log.prediction === 'xss') badgeHtml = `<span class="badge badge-xss"><i class="fas fa-code"></i> XSS (${log.confidence}%)</span>`;
                else if (log.prediction === 'directory_traversal' || log.prediction === 'traversal') badgeHtml = `<span class="badge badge-traversal"><i class="fas fa-folder-open"></i> DIRECTORY TRAVERSAL (${log.confidence}%)</span>`;
                else badgeHtml = `<span class="badge badge-ml"><i class="fas fa-brain"></i> ML DETECTED (${log.confidence || '0.0'}%)</span>`;
            }
            else if (log.type === 'BLOCK-CSRF') badgeHtml = '<span class="badge badge-csrf"><i class="fas fa-key"></i> CSRF VALIDATION FAIL</span>';
            else if (log.type === 'BLOCK-BRUTEFORCE') badgeHtml = '<span class="badge badge-bruteforce"><i class="fas fa-shield-virus"></i> BRUTE-FORCE PROTECTION</span>';
            else if (log.type === 'WEBHOOK_UNAUTHORIZED') badgeHtml = '<span class="badge badge-payment"><i class="fas fa-file-invoice-dollar"></i> WEBHOOK SPOOF DETECTED</span>';
            else if (log.type && log.type.startsWith('ERROR-ML')) badgeHtml = `<span class="badge badge-error"><i class="fas fa-triangle-exclamation"></i> ML API ERROR (${escapeHtml(log.type)})</span>`;
            
            document.getElementById('modalType').innerHTML = badgeHtml;
            document.getElementById('modalLatency').innerText = log.latency ? log.latency + ' ms' : 'N/A';
            
            // Indent JSON Payload
            let formattedPayload = log.payload;
            try {
                const parsed = JSON.parse(log.payload);
                formattedPayload = JSON.stringify(parsed, null, 4);
            } catch (e) {
                // bukan json valid
            }
            
            document.getElementById('modalPayload').innerText = formattedPayload;
            document.getElementById('detailsModal').classList.add('open');
        }

        function closeModal() {
            document.getElementById('detailsModal').classList.remove('open');
        }

        // Close modal on click outside content
        window.onclick = function(event) {
            const modal = document.getElementById('detailsModal');
            if (event.target == modal) {
                closeModal();
            }
        }

        // AJAX function for config toggle
        function toggleModule(moduleName, isChecked) {
            const formData = new FormData();
            formData.append('action', 'toggle_waf');
            formData.append('module', moduleName);
            formData.append('status', isChecked ? 'true' : 'false');
            formData.append('csrf_token', csrfToken);

            fetch('waf_monitor.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const statusText = data.status ? 'diaktifkan' : 'dinonaktifkan';
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: `Modul ${moduleName.replace('USE_', '').replace('_WAF', '')} berhasil ${statusText}`,
                        showConfirmButton: false,
                        timer: 2000
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: data.message || 'Terjadi kesalahan saat menyimpan pengaturan',
                        confirmButtonColor: '#2563eb'
                    });
                    // Revert UI switch
                    document.getElementById(moduleName === 'USE_ML_WAF' ? 'toggle-ml' : (moduleName === 'USE_CSRF_WAF' ? 'toggle-csrf' : 'toggle-bf')).checked = !isChecked;
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire({
                    icon: 'error',
                    title: 'Error Koneksi',
                    text: 'Tidak dapat menghubungi server untuk menyimpan pengaturan.',
                    confirmButtonColor: '#2563eb'
                });
                // Revert UI switch
                document.getElementById(moduleName === 'USE_ML_WAF' ? 'toggle-ml' : (moduleName === 'USE_CSRF_WAF' ? 'toggle-csrf' : 'toggle-bf')).checked = !isChecked;
            });
        }

        // Konfirmasi Hapus Log dengan SweetAlert2
        function confirmClearLogs() {
            Swal.fire({
                title: 'Bersihkan Semua Log?',
                text: 'Aksi ini akan menghapus seluruh catatan serangan keamanan (WAF & Pembayaran) secara permanen!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus Semua!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('clearForm').submit();
                }
            });
        }

        // Render Charts dengan Chart.js
        document.addEventListener('DOMContentLoaded', () => {
            // Render Tabel Pertama Kali
            renderTable();

            // 1. Chart Tren Harian (Line Chart)
            const trendCtx = document.getElementById('trendChart').getContext('2d');
            const trendRaw = <?= json_encode($trend_data_sliced) ?>;
            const labels = Object.keys(trendRaw);
            const dataCounts = Object.values(trendRaw);

            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Jumlah Serangan Dicegah',
                        data: dataCounts,
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3,
                        pointBackgroundColor: '#ef4444',
                        pointHoverRadius: 7
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            },
                            grid: {
                                color: '#f1f5f9'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });

            // 2. Chart Klasifikasi Serangan (Doughnut Chart)
            const distCtx = document.getElementById('distributionChart').getContext('2d');
            const statsData = <?= json_encode($stats) ?>;

            new Chart(distCtx, {
                type: 'doughnut',
                data: {
                    labels: ['SQL Injection', 'XSS', 'Dir Traversal', 'CSRF Fail', 'Brute Force', 'Webhook Spoof', 'Lainnya (ML)'],
                    datasets: [{
                        data: [
                            statsData.ml_sqli,
                            statsData.ml_xss,
                            statsData.ml_traversal,
                            statsData.csrf,
                            statsData.bruteforce,
                            statsData.payment,
                            statsData.ml_other
                        ],
                        backgroundColor: [
                            '#ef4444', // SQLi - Red
                            '#f97316', // XSS - Orange
                            '#eab308', // Traversal - Yellow
                            '#3b82f6', // CSRF - Blue
                            '#f59e0b', // BF - Amber
                            '#8b5cf6', // Webhook - Purple
                            '#64748b'  // Other - Slate
                        ],
                        borderWidth: 1,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                font: {
                                    size: 10
                                }
                            }
                        }
                    },
                    cutout: '60%'
                }
            });
        });

        // Banner success SweetAlert
        <?php if (isset($_GET['success'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '<?= htmlspecialchars($_GET['success'], ENT_QUOTES) ?>',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                const url = new URL(window.location);
                url.searchParams.delete('success');
                window.history.replaceState({}, document.title, url.pathname + url.search);
            });
        <?php endif; ?>
    </script>
</body>
</html>
