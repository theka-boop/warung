<?php
// Sidebar untuk customer yang sudah login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer' || !isset($_SESSION['user_id'])) {
    return;
}

// Ambil data customer
$stmt = $pdo->prepare("SELECT u.*, cr.alamat, cr.no_hp FROM users u 
                       LEFT JOIN customer_registrations cr ON u.id = cr.user_id 
                       WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$customer_data = $stmt->fetch();

if (!$customer_data) {
    return;
}

// Hitung jumlah item di keranjang
$cart_count = 0;
if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
?>

<style>
    .sidebar {
        position: fixed;
        top: 0;
        right: -300px;
        width: 300px;
        height: 100vh;
        background: white;
        box-shadow: -2px 0 10px rgba(0,0,0,0.1);
        transition: right 0.3s ease;
        z-index: 1000;
        overflow-y: auto;
    }

    .sidebar.open {
        right: 0;
    }

    .sidebar-header {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: white;
        padding: 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .sidebar-header h3 {
        margin: 0;
        font-size: 1.2rem;
    }

    .close-sidebar {
        background: none;
        border: none;
        color: white;
        font-size: 1.5rem;
        cursor: pointer;
        padding: 0;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .sidebar-content {
        padding: 1.5rem;
    }

    .user-info {
        text-align: center;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 1.5rem;
    }

    .user-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        font-weight: 600;
        margin: 0 auto 1rem;
    }

    .user-name {
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 0.5rem;
    }

    .user-role {
        color: #64748b;
        font-size: 0.9rem;
    }

    .sidebar-menu {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .sidebar-menu li {
        margin-bottom: 0.5rem;
    }

    .sidebar-menu a {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        color: #1e293b;
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.3s;
    }

    .sidebar-menu a:hover {
        background: #f8fafc;
        color: #2563eb;
    }

    .sidebar-menu a i {
        width: 20px;
        text-align: center;
    }

    .sidebar-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 999;
        display: none;
    }

    .sidebar-overlay.show {
        display: block;
    }

    .menu-toggle {
        position: fixed;
        top: 1rem;
        right: 1rem;
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 50%;
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 998;
        transition: all 0.3s;
    }

    .menu-toggle:hover {
        background: #1d4ed8;
        transform: scale(1.1);
    }

    @media (max-width: 768px) {
        .sidebar {
            width: 280px;
        }

        .menu-toggle {
            width: 45px;
            height: 45px;
            top: 0.5rem;
            right: 0.5rem;
        }
    }
</style>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<button class="menu-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-user"></i> Menu</h3>
        <button class="close-sidebar" onclick="closeSidebar()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="sidebar-content">
        <div class="user-info">
            <div class="user-avatar">
                <?= strtoupper(substr($customer_data['username'], 0, 1)) ?>
            </div>
            <div class="user-name"><?= htmlspecialchars($customer_data['username']) ?></div>
            <div class="user-role">Customer</div>
        </div>

        <ul class="sidebar-menu">
            <li>
                <a href="katalog.php">
                    <i class="fas fa-store"></i>
                    <span>Katalog Produk</span>
                </a>
            </li>
            <li>
                <a href="cart.php">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Keranjang</span>
                    <span id="sidebarCartCount" style="margin-left: auto; background: #ef4444; color: white; padding: 0.2rem 0.5rem; border-radius: 12px; font-size: 0.75rem; display: <?= $cart_count > 0 ? 'block' : 'none' ?>;"><?= $cart_count ?></span>
                </a>
            </li>
            <li>
                <a href="orders.php">
                    <i class="fas fa-receipt"></i>
                    <span>Riwayat Pesanan</span>
                </a>
            </li>
            <li>
                <a href="profile.php">
                    <i class="fas fa-user-edit"></i>
                    <span>Edit Profil</span>
                </a>
            </li>
            <li>
                <a href="../logout.php" onclick="event.preventDefault(); Swal.fire({title: 'Konfirmasi Logout', text: 'Apakah Anda yakin ingin logout?', icon: 'question', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#6b7280', confirmButtonText: 'Ya, Logout', cancelButtonText: 'Batal'}).then((result) => { if (result.isConfirmed) { window.location.href = '../logout.php'; } }); return false;">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        sidebar.classList.toggle('open');
        overlay.classList.toggle('show');
    }

    function closeSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
    }

    // Tutup sidebar saat klik di luar
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const menuToggle = document.querySelector('.menu-toggle');
        const overlay = document.getElementById('sidebarOverlay');
        
        if (sidebar.classList.contains('open') && 
            !sidebar.contains(event.target) && 
            !menuToggle.contains(event.target)) {
            closeSidebar();
        }
    });
    
    // Auto-update cart count di sidebar setiap 3 detik
    function updateSidebarCartCount() {
        fetch('api/get_data.php?type=cart_count')
            .then(response => response.json())
            .then(data => {
                if (!data.error) {
                    const cartCountBadge = document.getElementById('sidebarCartCount');
                    if (data.count > 0) {
                        cartCountBadge.textContent = data.count;
                        cartCountBadge.style.display = 'block';
                    } else {
                        cartCountBadge.style.display = 'none';
                    }
                }
            })
            .catch(error => console.error('Error updating sidebar cart count:', error));
    }
    
    // Update setiap 3 detik
    setInterval(updateSidebarCartCount, 3000);
    
    // Update pertama kali setelah 1 detik
    setTimeout(updateSidebarCartCount, 1000);
</script>

