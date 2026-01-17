<?php
$pageTitle = 'Dashboard - Perpustakaan Digital';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$conn = getConnection();

$stats = getStatistikUser($conn, $_SESSION['user_id']);

// Ambil peminjaman aktif
$peminjamanAktif = $conn->prepare("
    SELECT p.*, b.judul, b.penulis, b.cover 
    FROM peminjaman p 
    JOIN buku b ON p.buku_id = b.id 
    WHERE p.user_id = ? AND p.status IN ('dipinjam', 'terlambat')
    ORDER BY p.tanggal_harus_kembali ASC
    LIMIT 5
");
$peminjamanAktif->bind_param("i", $_SESSION['user_id']);
$peminjamanAktif->execute();
$aktifResult = $peminjamanAktif->get_result();

// Ambil buku populer
$bukuPopuler = $conn->query("
    SELECT b.*, k.nama_kategori, 
           (SELECT AVG(rating) FROM rating_buku WHERE buku_id = b.id) as avg_rating,
           (SELECT COUNT(*) FROM rating_buku WHERE buku_id = b.id) as total_review
    FROM buku b
    LEFT JOIN kategori k ON b.kategori_id = k.id
    WHERE b.stok_tersedia > 0
    ORDER BY avg_rating DESC, total_review DESC
    LIMIT 4
");

// Ambil notifikasi terbaru
$notifTerbaru = $conn->prepare("SELECT * FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$notifTerbaru->bind_param("i", $_SESSION['user_id']);
$notifTerbaru->execute();
$notifResult = $notifTerbaru->get_result();
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

<main class="main-content">
    <!-- Top Navbar -->
    <div class="top-navbar">
        <div class="d-flex align-items-center">
            <button class="btn btn-link sidebar-toggle d-lg-none me-2">
                <i class="fas fa-bars" style="color: #6B7280;"></i>
            </button>
            <div class="search-box d-none d-md-block">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Cari buku..." id="searchBook">
            </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <a href="/perpustakaan/user/notifikasi.php" class="btn btn-link position-relative">
                <i class="fas fa-bell fa-lg text-muted"></i>
                <?php if ($stats['notifikasi'] > 0): ?>
                    <span class="notification-badge"><?= $stats['notifikasi'] ?></span>
                <?php endif; ?>
            </a>
            <div class="dropdown user-dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                    <img src="/perpustakaan/assets/images/<?= $user['foto_profil'] ?>" alt="Profile">
                    <div class="ms-2 d-none d-md-block">
                        <div class="fw-semibold text-dark"><?= htmlspecialchars($user['nama']) ?></div>
                        <small class="text-muted">Member</small>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="/perpustakaan/user/profil.php"><i class="fas fa-user me-2"></i>Profil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="/perpustakaan/auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Keluar</a></li>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Content -->
    <div class="content-area">
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                <?= $flash['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Welcome Section -->
        <div class="mb-4">
            <h4 class="fw-bold" style="color: #1F2937;">Selamat Datang, <?= htmlspecialchars($user['nama']) ?>!</h4>
            <p class="text-muted">Berikut adalah ringkasan aktivitas perpustakaan Anda.</p>
        </div>
        
        <!-- Stats Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Buku Dipinjam</div>
                            <div class="stat-value"><?= $stats['sedang_dipinjam'] ?></div>
                        </div>
                        <!-- Orange primary icon -->
                        <div class="icon-box" style="background: rgba(249, 115, 22, 0.1);">
                            <i class="fas fa-book" style="color: #F97316;"></i>
                        </div>
                    </div>
                    <small class="text-muted">Maks. <?= MAX_PINJAM ?> buku</small>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Total Peminjaman</div>
                            <div class="stat-value"><?= $stats['total_peminjaman'] ?></div>
                        </div>
                        <div class="icon-box bg-success bg-opacity-10 text-success">
                            <i class="fas fa-history"></i>
                        </div>
                    </div>
                    <small class="text-muted">Sepanjang waktu</small>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Total Denda</div>
                            <div class="stat-value"><?= formatRupiah($stats['total_denda']) ?></div>
                        </div>
                        <!-- Orange warning icon -->
                        <div class="icon-box" style="background: rgba(251, 191, 36, 0.1);">
                            <i class="fas fa-coins" style="color: #F59E0B;"></i>
                        </div>
                    </div>
                    <small class="text-muted">Denda terkumpul</small>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Wishlist</div>
                            <div class="stat-value"><?= $stats['wishlist'] ?></div>
                        </div>
                        <div class="icon-box bg-danger bg-opacity-10 text-danger">
                            <i class="fas fa-heart"></i>
                        </div>
                    </div>
                    <small class="text-muted">Buku favorit</small>
                </div>
            </div>
        </div>
        
        <div class="row g-4">
            <!-- Peminjaman Aktif -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0 py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-semibold" style="color: #1F2937;">Peminjaman Aktif</h5>
                            <!-- Orange outline button -->
                            <a href="/perpustakaan/user/peminjaman.php" class="btn btn-sm" style="border: 1px solid #F97316; color: #F97316;">Lihat Semua</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($aktifResult->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-modern mb-0">
                                    <thead>
                                        <tr>
                                            <th>Buku</th>
                                            <th>Tanggal Pinjam</th>
                                            <th>Batas Kembali</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($row = $aktifResult->fetch_assoc()): 
                                            $sisaHari = floor((strtotime($row['tanggal_harus_kembali']) - time()) / 86400);
                                        ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <!-- Orange book icon background -->
                                                        <div class="rounded p-2 me-2" style="background: rgba(249, 115, 22, 0.1);">
                                                            <i class="fas fa-book" style="color: #F97316;"></i>
                                                        </div>
                                                        <div>
                                                            <div class="fw-semibold"><?= htmlspecialchars($row['judul']) ?></div>
                                                            <small class="text-muted"><?= htmlspecialchars($row['penulis']) ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?= formatTanggal($row['tanggal_pinjam']) ?></td>
                                                <td>
                                                    <?= formatTanggal($row['tanggal_harus_kembali']) ?>
                                                    <?php if ($sisaHari <= 2 && $sisaHari >= 0): ?>
                                                        <!-- Orange warning text -->
                                                        <br><small style="color: #F97316;"><i class="fas fa-exclamation-circle"></i> <?= $sisaHari ?> hari lagi</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($row['status'] == 'terlambat'): ?>
                                                        <span class="badge bg-danger">Terlambat</span>
                                                        <br><small class="text-danger"><?= formatRupiah(hitungDenda($row['tanggal_harus_kembali'])) ?></small>
                                                    <?php else: ?>
                                                        <span class="badge bg-success">Dipinjam</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Anda belum meminjam buku apapun</p>
                                <!-- Orange primary button -->
                                <a href="/perpustakaan/user/katalog.php" class="btn" style="background: #F97316; color: white;">Jelajahi Katalog</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Buku Populer -->
                <div class="mt-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-semibold mb-0" style="color: #1F2937;">Buku Populer</h5>
                        <a href="/perpustakaan/user/katalog.php" class="text-decoration-none" style="color: #F97316;">Lihat Semua <i class="fas fa-arrow-right ms-1"></i></a>
                    </div>
                    <div class="row g-3">
                        <?php while ($buku = $bukuPopuler->fetch_assoc()): ?>
                            <div class="col-md-6 col-lg-3">
                                <div class="book-card">
                                    <div class="book-cover">
                                        <?php if ($buku['cover'] && $buku['cover'] != 'default-book.jpg'): ?>
                                            <img src="/perpustakaan/assets/images/covers/<?= $buku['cover'] ?>" alt="<?= htmlspecialchars($buku['judul']) ?>">
                                        <?php else: ?>
                                            <i class="fas fa-book"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="book-info">
                                        <h6 class="book-title"><?= htmlspecialchars($buku['judul']) ?></h6>
                                        <p class="book-author mb-2"><?= htmlspecialchars($buku['penulis']) ?></p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <!-- Orange star rating -->
                                                <i class="fas fa-star" style="color: #F97316;"></i>
                                                <small><?= number_format($buku['avg_rating'] ?? 0, 1) ?></small>
                                            </div>
                                            <!-- Orange outline button -->
                                            <a href="/perpustakaan/user/buku-detail.php?id=<?= $buku['id'] ?>" class="btn btn-sm" style="border: 1px solid #F97316; color: #F97316;">Detail</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
            
            <!-- Notifikasi -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0 py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-semibold" style="color: #1F2937;">Notifikasi</h5>
                            <a href="/perpustakaan/user/notifikasi.php" class="text-decoration-none small" style="color: #F97316;">Lihat Semua</a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if ($notifResult->num_rows > 0): ?>
                            <div class="list-group list-group-flush">
                                <?php while ($notif = $notifResult->fetch_assoc()): ?>
                                    <div class="list-group-item px-3 py-3 <?= $notif['dibaca'] ? '' : 'bg-light' ?>">
                                        <div class="d-flex">
                                            <div class="me-3">
                                                <?php
                                                $iconClass = match($notif['tipe']) {
                                                    'warning' => 'background: rgba(251, 191, 36, 0.2); color: #F59E0B;',
                                                    'danger' => 'background: rgba(239, 68, 68, 0.2); color: #EF4444;',
                                                    'success' => 'background: rgba(34, 197, 94, 0.2); color: #22C55E;',
                                                    default => 'background: rgba(249, 115, 22, 0.2); color: #F97316;'
                                                };
                                                ?>
                                                <div class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; <?= $iconClass ?>">
                                                    <i class="fas fa-bell fa-sm"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="fw-semibold small" style="color: #1F2937;"><?= htmlspecialchars($notif['judul']) ?></div>
                                                <p class="text-muted small mb-1"><?= htmlspecialchars($notif['pesan']) ?></p>
                                                <small class="text-muted"><?= formatTanggal($notif['created_at'], 'd M Y H:i') ?></small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-bell-slash fa-2x text-muted mb-2"></i>
                                <p class="text-muted small mb-0">Tidak ada notifikasi</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
