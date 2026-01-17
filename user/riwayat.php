<?php
$pageTitle = 'Riwayat Peminjaman - Perpustakaan Digital';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$conn = getConnection();

// Ambil riwayat peminjaman
$stmt = $conn->prepare("
    SELECT p.*, b.judul, b.penulis, b.cover
    FROM peminjaman p
    JOIN buku b ON p.buku_id = b.id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$riwayatResult = $stmt->get_result();
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

<main class="main-content">
    <div class="top-navbar">
        <div class="d-flex align-items-center">
            <button class="btn btn-link sidebar-toggle d-lg-none me-2">
                <i class="fas fa-bars"></i>
            </button>
            <h5 class="mb-0 fw-semibold">Riwayat Peminjaman</h5>
        </div>
    </div>
    
    <div class="content-area">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <?php if ($riwayatResult->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-modern">
                            <thead>
                                <tr>
                                    <th>Buku</th>
                                    <th>Tanggal Pinjam</th>
                                    <th>Batas Kembali</th>
                                    <th>Tanggal Kembali</th>
                                    <th>Status</th>
                                    <th>Denda</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $riwayatResult->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="bg-primary bg-opacity-10 rounded p-2 me-2">
                                                    <i class="fas fa-book text-primary"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-semibold"><?= htmlspecialchars($row['judul']) ?></div>
                                                    <small class="text-muted"><?= htmlspecialchars($row['penulis']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= formatTanggal($row['tanggal_pinjam']) ?></td>
                                        <td><?= formatTanggal($row['tanggal_harus_kembali']) ?></td>
                                        <td>
                                            <?= $row['tanggal_kembali'] ? formatTanggal($row['tanggal_kembali']) : '-' ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $statusClass = match($row['status']) {
                                                'dikembalikan' => 'bg-success',
                                                'terlambat' => 'bg-danger',
                                                default => 'bg-warning'
                                            };
                                            $statusText = match($row['status']) {
                                                'dikembalikan' => 'Dikembalikan',
                                                'terlambat' => 'Terlambat',
                                                default => 'Dipinjam'
                                            };
                                            ?>
                                            <span class="badge <?= $statusClass ?>"><?= $statusText ?></span>
                                        </td>
                                        <td>
                                            <?php if ($row['denda'] > 0): ?>
                                                <span class="text-danger"><?= formatRupiah($row['denda']) ?></span>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="/perpustakaan/user/buku-detail.php?id=<?= $row['buku_id'] ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                        <h5>Belum ada riwayat</h5>
                        <p class="text-muted">Anda belum pernah meminjam buku.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
