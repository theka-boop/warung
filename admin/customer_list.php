<?php
session_start();
require '../config.php';
require_once __DIR__ . '/../includes/whatsapp.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}


// Logika pencarian dengan join ke customer_registrations
$search = isset($_GET['search']) ? $_GET['search'] : '';
if ($search) {
    $stmt = $pdo->prepare("SELECT u.*, cr.status, cr.alamat, cr.no_hp, cr.created_at as reg_date
        FROM users u 
        LEFT JOIN customer_registrations cr ON u.id = cr.user_id
        WHERE u.role = 'customer' AND 
        (u.username LIKE :search OR u.id LIKE :search) 
        ORDER BY cr.status ASC, u.username");
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT u.*, cr.status, cr.alamat, cr.no_hp, cr.created_at as reg_date
        FROM users u 
        LEFT JOIN customer_registrations cr ON u.id = cr.user_id
        WHERE u.role = 'customer' 
        ORDER BY cr.status ASC, u.username");
}
$customers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Kelola Customer</title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <link rel="alternate icon" href="../assets/favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .header {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header h2 {
            margin: 0;
            font-size: 1.8rem;
        }

        .header-actions {
            display: flex;
            gap: 1rem;
        }

        .btn {
            padding: 0.7rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-success {
            background: #10b981;
            color: white;
        }

        .btn-success:hover {
            background: #059669;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background: #2563eb;
        }

        .btn-warning {
            background: #f59e0b;
            color: white;
        }

        .btn-warning:hover {
            background: #d97706;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .search-box {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .search-box form {
            display: flex;
            gap: 1rem;
        }

        .search-input {
            flex: 1;
            padding: 0.8rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
        }

        .search-input:focus {
            outline: none;
            border-color: #2563eb;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background-color: #f8fafc;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #64748b;
            border-bottom: 2px solid #e2e8f0;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }

        tr:hover {
            background-color: #f8fafc;
        }

        .text-center {
            text-align: center;
        }

        .status-badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-confirmed {
            background: #d1fae5;
            color: #065f46;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-none {
            background: #e5e7eb;
            color: #374151;
        }

        .info-text {
            font-size: 0.85rem;
            color: #64748b;
            margin-top: 0.25rem;
        }

        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.875rem;
        }

        .btn-confirm {
            background: #10b981;
            color: white;
        }

        .btn-confirm:hover {
            background: #059669;
        }

        .btn-reject {
            background: #ef4444;
            color: white;
        }

        .btn-reject:hover {
            background: #dc2626;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-users"></i> Kelola Customer</h2>
            <div class="header-actions">
                <a href="customer_tambah.php" class="btn btn-success">
                    <i class="fas fa-plus"></i> Tambah Customer
                </a>
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                </a>
            </div>
        </div>


        <div class="search-box">
            <form method="GET" action="">
                <input type="text" 
                       name="search" 
                       class="search-input" 
                       placeholder="Cari customer..."
                       value="<?= htmlspecialchars($search ?? '') ?>">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Cari
                </button>
            </form>
        </div>

        <div class="card">
            <div class="table-container">
                <table>
                    <tr>
                        <th>No</th>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Alamat</th>
                        <th>No. HP</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                    <?php 
                    if (count($customers) > 0):
                        $no = 1;
                        foreach ($customers as $customer): 
                            $status = $customer['status'] ?? 'none';
                            $status_class = 'status-' . $status;
                            $status_text = ucfirst($status);
                            if ($status === 'none') $status_text = 'Aktif';
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= $customer['id'] ?></td>
                        <td><?= htmlspecialchars($customer['username']) ?></td>
                        <td>
                            <?= htmlspecialchars($customer['alamat'] ?? '-') ?>
                            <?php if ($customer['reg_date']): ?>
                                <div class="info-text">Daftar: <?= date('d/m/Y', strtotime($customer['reg_date'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $waUrl = !empty($customer['no_hp']) ? whatsapp_chat_url($customer['no_hp']) : '';
                            if ($waUrl):
                            ?>
                                <a href="<?= htmlspecialchars($waUrl) ?>" target="_blank" rel="noopener" style="color:#0f766e;text-decoration:none;">
                                    <i class="fab fa-whatsapp"></i> <?= htmlspecialchars($customer['no_hp']) ?>
                                </a>
                            <?php else: ?>
                                <span style="color:#94a3b8;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge <?= $status_class ?>">
                                <?= $status_text ?>
                            </span>
                        </td>
                        <td>
                            <?php
                            if ($status === 'pending' && !empty($customer['no_hp'])):
                                $waConfirmMsg = 'Halo ' . $customer['username'] . ", akun pendaftaran Anda di Warung sedang kami proses. Mohon konfirmasi data Anda. Terima kasih.";
                                $waConfirmUrl = whatsapp_chat_url($customer['no_hp'], $waConfirmMsg);
                                if ($waConfirmUrl):
                            ?>
                                <a href="<?= htmlspecialchars($waConfirmUrl) ?>" target="_blank" rel="noopener" class="btn btn-sm" style="background:#25D366;color:#fff;margin-bottom:4px;display:inline-flex;align-items:center;gap:4px;">
                                    <i class="fab fa-whatsapp"></i> Hubungi WA
                                </a>
                            <?php endif; endif; ?>
                            <?php if ($status === 'pending'): ?>
                                <a href="customer_confirm.php?id=<?= $customer['id'] ?>&action=confirm" 
                                   class="btn btn-confirm btn-sm"
                                   onclick="event.preventDefault(); Swal.fire({title: 'Konfirmasi Customer', text: 'Konfirmasi customer ini?', icon: 'question', showCancelButton: true, confirmButtonColor: '#10b981', cancelButtonColor: '#6b7280', confirmButtonText: 'Ya, Konfirmasi', cancelButtonText: 'Batal'}).then((result) => { if (result.isConfirmed) { window.location.href = this.href; } }); return false;">
                                    <i class="fas fa-check"></i> Konfirmasi
                                </a>
                                <a href="customer_confirm.php?id=<?= $customer['id'] ?>&action=reject" 
                                   class="btn btn-reject btn-sm"
                                   onclick="event.preventDefault(); Swal.fire({title: 'Tolak Customer', text: 'Tolak customer ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#6b7280', confirmButtonText: 'Ya, Tolak', cancelButtonText: 'Batal'}).then((result) => { if (result.isConfirmed) { window.location.href = this.href; } }); return false;">
                                    <i class="fas fa-times"></i> Tolak
                                </a>
                            <?php else: ?>
                                <a href="customer_edit.php?id=<?= $customer['id'] ?>" 
                                   class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="customer_hapus.php?id=<?= $customer['id'] ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="event.preventDefault(); Swal.fire({title: 'Hapus Customer', text: 'Yakin ingin menghapus customer ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#6b7280', confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal'}).then((result) => { if (result.isConfirmed) { window.location.href = this.href; } }); return false;">
                                    <i class="fas fa-trash"></i> Hapus
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                        endforeach;
                    else:
                    ?>
                    <tr>
                        <td colspan="7" class="text-center">Tidak ada customer yang ditemukan</td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
    <script>
        <?php if (isset($_GET['msg'])): ?>
            Swal.fire({
                icon: '<?= $_GET['msg'] === 'confirmed' ? 'success' : 'info' ?>',
                title: '<?= $_GET['msg'] === 'confirmed' ? 'Berhasil!' : 'Info' ?>',
                text: '<?= $_GET['msg'] === 'confirmed' ? 'Customer berhasil dikonfirmasi!' : 'Customer ditolak.' ?>',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                const url = new URL(window.location);
                url.searchParams.delete('msg');
                window.history.replaceState({}, document.title, url.pathname + url.search);
            });
        <?php endif; ?>
        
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
        
        <?php if (isset($_GET['error'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: '<?= htmlspecialchars($_GET['error'], ENT_QUOTES) ?>',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                const url = new URL(window.location);
                url.searchParams.delete('error');
                window.history.replaceState({}, document.title, url.pathname + url.search);
            });
        <?php endif; ?>
    </script>
</body>
</html>

