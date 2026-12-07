<?php
// Header untuk halaman customer
?>

<style>
    .customer-header {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: white;
        padding: 1.5rem 2rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
        position: sticky;
        top: 0;
        z-index: 100;
    }

    .customer-header-content {
        max-width: 1400px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .customer-header-brand {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .customer-header-logo {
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

    .customer-header-title {
        display: flex;
        flex-direction: column;
    }

    .customer-header-title h1 {
        margin: 0;
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .customer-header-title span {
        font-size: 0.85rem;
        opacity: 0.9;
        font-weight: 400;
    }

    .customer-header-actions {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .customer-header-login {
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

    .customer-header-login:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: translateY(-2px);
    }

    @media (max-width: 768px) {
        .customer-header {
            padding: 1rem;
        }

        .customer-header-content {
            flex-direction: column;
            gap: 1rem;
        }

        .customer-header-brand {
            width: 100%;
            justify-content: center;
        }

        .customer-header-title h1 {
            font-size: 1.2rem;
        }

        .customer-header-actions {
            width: 100%;
            justify-content: center;
        }

        .customer-header-login {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }
    }
</style>

<div class="customer-header">
    <div class="customer-header-content">
        <div class="customer-header-brand">
            <div class="customer-header-logo">
                <i class="fas fa-store"></i>
            </div>
            <div class="customer-header-title">
                <h1>Warung Bu Imas</h1>
                <span>Belanja Mudah & Hemat</span>
            </div>
        </div>
        <div class="customer-header-actions">
            <?php if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer'): ?>
                <a href="../login.php?return=<?= urlencode($_SERVER['REQUEST_URI']) ?>" class="customer-header-login">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Login</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

