<?php
session_start();
require '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php');
    exit;
}

// Ambil data customer
$stmt = $pdo->prepare("SELECT u.*, cr.alamat, cr.no_hp FROM users u 
                       LEFT JOIN customer_registrations cr ON u.id = cr.user_id 
                       WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$customer = $stmt->fetch();

if (!$customer) {
    header('Location: katalog.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $alamat = trim($_POST['alamat']);
    $no_hp = $_POST['no_hp'] ?? '';

    try {
        // Cek apakah username sudah digunakan oleh user lain
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $_SESSION['user_id']]);
        
        if ($stmt->fetch()) {
            $error = "Username sudah digunakan!";
        } else {
            // Update username
            $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
            $stmt->execute([$username, $_SESSION['user_id']]);
            $_SESSION['user'] = $username;

            // Update password jika diisi
            if (!empty($password)) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $_SESSION['user_id']]);
            }

            // Update atau insert ke customer_registrations
            $stmt = $pdo->prepare("SELECT id FROM customer_registrations WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            if ($stmt->fetch()) {
                // Update
                $stmt = $pdo->prepare("UPDATE customer_registrations SET alamat = ?, no_hp = ? WHERE user_id = ?");
                $stmt->execute([$alamat, $no_hp, $_SESSION['user_id']]);
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO customer_registrations (user_id, alamat, no_hp, status) VALUES (?, ?, ?, 'confirmed')");
                $stmt->execute([$_SESSION['user_id'], $alamat, $no_hp]);
            }

            $success = "Profil berhasil diupdate!";
            
            // Refresh data
            $stmt = $pdo->prepare("SELECT u.*, cr.alamat, cr.no_hp FROM users u 
                                   LEFT JOIN customer_registrations cr ON u.id = cr.user_id 
                                   WHERE u.id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $customer = $stmt->fetch();
        }
    } catch(PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil</title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <link rel="alternate icon" href="../assets/favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .container {
            max-width: 600px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .header {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header h2 {
            margin: 0;
            font-size: 1.8rem;
        }

        .card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #1e293b;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
            box-sizing: border-box;
        }

        .form-control:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }

        .form-help {
            font-size: 0.875rem;
            color: #64748b;
            margin-top: 0.25rem;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .btn-secondary {
            background: #64748b;
            color: white;
        }

        .btn-secondary:hover {
            background: #475569;
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #93c5fd;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 0.5rem;
                margin: 1rem auto;
            }

            .header {
                padding: 1.5rem 1rem;
            }

            .header h2 {
                font-size: 1.5rem;
            }

            .card {
                padding: 1rem;
            }

            .form-control {
                padding: 0.7rem;
                font-size: 0.95rem;
            }

            .btn {
                padding: 0.7rem 1rem;
                font-size: 0.9rem;
            }

            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="container">
        <div class="header">
            <h2><i class="fas fa-user-edit"></i> Edit Profil</h2>
        </div>

        <div class="card">

            <form method="POST">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Username:</label>
                    <!-- TANPA htmlspecialchars -->
                    <input type="text" 
                           name="username" 
                           class="form-control" 
                           value="<?= $customer['username'] ?>" 
                           required 
                           autofocus>
                </div>

                <div class="form-group">
                    <label>Password Baru:</label>
                    <input type="password" 
                           name="password" 
                           class="form-control">
                    <div class="form-help">Kosongkan jika tidak ingin mengubah password</div>
                </div>

                <div class="form-group">
                    <label>Alamat:</label>
                    <!-- TANPA htmlspecialchars -->
                    <textarea name="alamat" 
                              class="form-control"><?= $customer['alamat'] ?? '' ?></textarea>
                    <div class="form-help">Alamat lengkap Anda</div>
                </div>

                <div class="form-group">
                    <label>No. HP:</label>
                    <!-- TANPA htmlspecialchars -->
                    <input type="text" 
                           name="no_hp" 
                           class="form-control" 
                           value="<?= $customer['no_hp'] ?? '' ?>"
                           placeholder="08xxxxxxxxxx">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                    <a href="katalog.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
    <script>
        <?php if (isset($success)): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                // TANPA htmlspecialchars
                text: '<?= $success ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                // TANPA htmlspecialchars
                text: '<?= $error ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php endif; ?>
    </script>
</body>
</html>