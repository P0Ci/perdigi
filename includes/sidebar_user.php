<!-- Sidebar User -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <h4><i class="fas fa-book-reader me-2"></i><?= SITE_NAME ?></h4>
        <small>Sistem Perpustakaan Digital</small>
    </div>
    
    <nav class="sidebar-menu">
        <div class="menu-header">Menu Utama</div>
        <a href="/perpustakaan/user/dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="/perpustakaan/user/katalog.php" class="<?= basename($_SERVER['PHP_SELF']) == 'katalog.php' ? 'active' : '' ?>">
            <i class="fas fa-book"></i> Katalog Buku
        </a>
        <a href="/perpustakaan/user/peminjaman.php" class="<?= basename($_SERVER['PHP_SELF']) == 'peminjaman.php' ? 'active' : '' ?>">
            <i class="fas fa-hand-holding"></i> Peminjaman Saya
        </a>
        <a href="/perpustakaan/user/riwayat.php" class="<?= basename($_SERVER['PHP_SELF']) == 'riwayat.php' ? 'active' : '' ?>">
            <i class="fas fa-history"></i> Riwayat
        </a>
        
        <div class="menu-header">Lainnya</div>
        <a href="/perpustakaan/user/wishlist.php" class="<?= basename($_SERVER['PHP_SELF']) == 'wishlist.php' ? 'active' : '' ?>">
            <i class="fas fa-heart"></i> Wishlist
        </a>
        <a href="/perpustakaan/user/notifikasi.php" class="<?= basename($_SERVER['PHP_SELF']) == 'notifikasi.php' ? 'active' : '' ?>">
            <i class="fas fa-bell"></i> Notifikasi
            <?php
            $notif = $conn->prepare("SELECT COUNT(*) as c FROM notifikasi WHERE user_id = ? AND dibaca = 0");
            $notif->bind_param("i", $_SESSION['user_id']);
            $notif->execute();
            $notifCount = $notif->get_result()->fetch_assoc()['c'];
            if ($notifCount > 0): ?>
                <span class="badge bg-danger ms-auto"><?= $notifCount ?></span>
            <?php endif; ?>
        </a>
        <a href="/perpustakaan/user/profil.php" class="<?= basename($_SERVER['PHP_SELF']) == 'profil.php' ? 'active' : '' ?>">
            <i class="fas fa-user"></i> Profil Saya
        </a>
        
        <div class="menu-header">Akun</div>
        <a href="/perpustakaan/auth/logout.php" class="text-danger">
            <i class="fas fa-sign-out-alt"></i> Keluar
        </a>
    </nav>
</aside>
