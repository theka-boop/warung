<?php
// Header untuk halaman admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    return;
}
?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    .admin-header {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: white;
        padding: 1.5rem 2rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
        position: sticky;
        top: 0;
        z-index: 100;
    }

    .admin-header-content {
        max-width: 1400px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .admin-header-brand {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .admin-header-logo {
        width: 50px;
        height: 50px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        font-weight: 600;
    }

    .admin-header-title {
        display: flex;
        flex-direction: column;
    }

    .admin-header-title h1 {
        margin: 0;
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .admin-header-title span {
        font-size: 0.85rem;
        opacity: 0.9;
        font-weight: 400;
    }

    .admin-header-actions {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .admin-header-user {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.5rem 1rem;
        background: rgba(255, 255, 255, 0.15);
        border-radius: 8px;
    }

    .admin-header-user-icon {
        width: 35px;
        height: 35px;
        background: rgba(255, 255, 255, 0.25);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
    }

    .admin-header-logout {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        padding: 0.6rem 1.2rem;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .admin-header-logout:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: translateY(-2px);
    }

    @media (max-width: 768px) {
        .admin-header {
            padding: 1rem;
        }

        .admin-header-content {
            flex-direction: column;
            gap: 1rem;
        }

        .admin-header-brand {
            width: 100%;
            justify-content: center;
        }

        .admin-header-title h1 {
            font-size: 1.2rem;
        }

        .admin-header-actions {
            width: 100%;
            justify-content: space-between;
        }

        .admin-header-user {
            flex: 1;
        }

        .admin-header-logout {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }
    }
</style>

<div class="admin-header">
    <div class="admin-header-content">
        <div class="admin-header-brand">
            <div class="admin-header-logo">
                <i class="fas fa-store"></i>
            </div>
            <div class="admin-header-title">
                <h1>Warung Bu Imas</h1>
                <span>Panel Admin</span>
            </div>
        </div>
        <div class="admin-header-actions">
            <div class="admin-header-user">
                <div class="admin-header-user-icon">
                    <?= strtoupper(substr($_SESSION['user'] ?? 'A', 0, 1)) ?>
                </div>
                <div>
                    <div style="font-weight: 600; font-size: 0.9rem;"><?= htmlspecialchars($_SESSION['user'] ?? 'Admin') ?></div>
                    <div style="font-size: 0.75rem; opacity: 0.8;">Administrator</div>
                </div>
            </div>
            <a href="../logout.php" class="admin-header-logout" onclick="event.preventDefault(); Swal.fire({title: 'Konfirmasi Logout', text: 'Apakah Anda yakin ingin logout?', icon: 'question', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#6b7280', confirmButtonText: 'Ya, Logout', cancelButtonText: 'Batal'}).then((result) => { if (result.isConfirmed) { window.location.href = '../logout.php'; } }); return false;">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
</div>

