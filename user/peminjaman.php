<?php
$pageTitle = 'Peminjaman Saya - Perpustakaan Digital';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$conn = getConnection();

// Ambil peminjaman aktif
$stmt = $conn->prepare("
    SELECT p.*, b.judul, b.penulis, b.cover, b.isbn
    FROM peminjaman p
    JOIN buku b ON p.buku_id = b.id
    WHERE p.user_id = ? AND p.status IN ('dipinjam', 'terlambat')
    ORDER BY p.tanggal_harus_kembali ASC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$peminjamanResult = $stmt->get_result();
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

<main class="main-content">
    <div class="top-navbar">
        <div class="d-flex align-items-center">
            <button class="btn btn-link sidebar-toggle d-lg-none me-2">
                <i class="fas fa-bars"></i>
            </button>
            <h5 class="mb-0 fw-semibold">Peminjaman Saya</h5>
        </div>
    </div>
    
    <div class="content-area">
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                <?= $flash['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Buku yang Sedang Dipinjam</h5>
                    <span class="badge bg-primary"><?= $peminjamanResult->num_rows ?> / <?= MAX_PINJAM ?> Buku</span>
                </div>
            </div>
            <div class="card-body">
                <?php if ($peminjamanResult->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-modern">
                            <thead>
                                <tr>
                                    <th>Buku</th>
                                    <th>Tanggal Pinjam</th>
                                    <th>Batas Kembali</th>
                                    <th>Sisa Waktu</th>
                                    <th>Status</th>
                                    <th>Denda</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $peminjamanResult->fetch_assoc()): 
                                    $sisaHari = floor((strtotime($row['tanggal_harus_kembali']) - time()) / 86400);
                                    $denda = hitungDenda($row['tanggal_harus_kembali']);
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="bg-primary bg-opacity-10 rounded p-2 me-3" style="width: 50px; height: 70px; display: flex; align-items: center; justify-content: center;">
                                                    <i class="fas fa-book text-primary"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-semibold"><?= htmlspecialchars($row['judul']) ?></div>
                                                    <small class="text-muted"><?= htmlspecialchars($row['penulis']) ?></small>
                                                    <br><small class="text-muted">ISBN: <?= htmlspecialchars($row['isbn'] ?? '-') ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= formatTanggal($row['tanggal_pinjam']) ?></td>
                                        <td><?= formatTanggal($row['tanggal_harus_kembali']) ?></td>
                                        <td>
                                            <?php if ($sisaHari < 0): ?>
                                                <span class="text-danger fw-semibold">
                                                    <i class="fas fa-exclamation-triangle"></i> Terlambat <?= abs($sisaHari) ?> hari
                                                </span>
                                            <?php elseif ($sisaHari <= 2): ?>
                                                <span class="text-warning fw-semibold">
                                                    <i class="fas fa-clock"></i> <?= $sisaHari ?> hari lagi
                                                </span>
                                            <?php else: ?>
                                                <span class="text-success">
                                                    <?= $sisaHari ?> hari lagi
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['status'] == 'terlambat'): ?>
                                                <span class="badge bg-danger">Terlambat</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Dipinjam</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($denda > 0): ?>
                                                <span class="text-danger fw-semibold"><?= formatRupiah($denda) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="alert alert-info mt-3 mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Informasi:</strong> Untuk mengembalikan buku, silakan datang langsung ke perpustakaan dan serahkan buku ke petugas.
                        Denda keterlambatan adalah <strong><?= formatRupiah(DENDA_PER_HARI) ?></strong> per hari.
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                        <h5>Tidak ada peminjaman aktif</h5>
                        <p class="text-muted">Anda belum meminjam buku apapun saat ini.</p>
                        <a href="/perpustakaan/user/katalog.php" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i> Jelajahi Katalog
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
