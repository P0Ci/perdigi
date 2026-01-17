<!-- Sidebar Admin -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <h4><i class="fas fa-book-reader me-2"></i>Admin Panel</h4>
        <small><?= SITE_NAME ?></small>
    </div>
    
    <nav class="sidebar-menu">
        <div class="menu-header">Menu Utama</div>
        <a href="/perpustakaan/admin/dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-pie"></i> Dashboard
        </a>
        
        <div class="menu-header">Manajemen</div>
        <a href="/perpustakaan/admin/buku.php" class="<?= basename($_SERVER['PHP_SELF']) == 'buku.php' ? 'active' : '' ?>">
            <i class="fas fa-book"></i> Data Buku
        </a>
        <a href="/perpustakaan/admin/kategori.php" class="<?= basename($_SERVER['PHP_SELF']) == 'kategori.php' ? 'active' : '' ?>">
            <i class="fas fa-tags"></i> Kategori
        </a>
        <a href="/perpustakaan/admin/peminjaman.php" class="<?= basename($_SERVER['PHP_SELF']) == 'peminjaman.php' ? 'active' : '' ?>">
            <i class="fas fa-exchange-alt"></i> Peminjaman
        </a>
        <a href="/perpustakaan/admin/pengembalian.php" class="<?= basename($_SERVER['PHP_SELF']) == 'pengembalian.php' ? 'active' : '' ?>">
            <i class="fas fa-undo"></i> Pengembalian
        </a>
        <a href="/perpustakaan/admin/users.php" class="<?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
            <i class="fas fa-users"></i> Data Anggota
        </a>
        
        <div class="menu-header">Laporan</div>
        <a href="/perpustakaan/admin/laporan.php" class="<?= basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active' : '' ?>">
            <i class="fas fa-file-alt"></i> Laporan
        </a>
        <a href="/perpustakaan/admin/denda.php" class="<?= basename($_SERVER['PHP_SELF']) == 'denda.php' ? 'active' : '' ?>">
            <i class="fas fa-money-bill"></i> Denda
        </a>
        
        <div class="menu-header">Akun</div>
        <a href="/perpustakaan/auth/logout.php" class="text-danger">
            <i class="fas fa-sign-out-alt"></i> Keluar
        </a>
    </nav>
</aside>
