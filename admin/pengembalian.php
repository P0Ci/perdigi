<?php
$pageTitle = 'Proses Pengembalian - Admin';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$conn = getConnection();

// Handle pengembalian
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $peminjamanId = (int)$_POST['peminjaman_id'];
    
    // Ambil data peminjaman
    $stmt = $conn->prepare("SELECT * FROM peminjaman WHERE id = ?");
    $stmt->bind_param("i", $peminjamanId);
    $stmt->execute();
    $peminjaman = $stmt->get_result()->fetch_assoc();
    
    if ($peminjaman && $peminjaman['status'] != 'dikembalikan') {
        $tanggalKembali = date('Y-m-d');
        $denda = hitungDenda($peminjaman['tanggal_harus_kembali'], $tanggalKembali);
        
        $conn->begin_transaction();
        try {
            // Update peminjaman
            $stmt = $conn->prepare("UPDATE peminjaman SET status = 'dikembalikan', tanggal_kembali = ?, denda = ? WHERE id = ?");
            $stmt->bind_param("sdi", $tanggalKembali, $denda, $peminjamanId);
            $stmt->execute();
            
            // Update stok buku
            $conn->query("UPDATE buku SET stok_tersedia = stok_tersedia + 1 WHERE id = {$peminjaman['buku_id']}");
            
            // Notifikasi ke user
            $pesan = $denda > 0 
                ? "Buku telah dikembalikan dengan denda " . formatRupiah($denda)
                : "Buku telah berhasil dikembalikan. Terima kasih!";
            buatNotifikasi($conn, $peminjaman['user_id'], "Pengembalian Buku", $pesan, $denda > 0 ? 'warning' : 'success');
            
            $conn->commit();
            setFlash('success', 'Buku berhasil dikembalikan!' . ($denda > 0 ? ' Denda: ' . formatRupiah($denda) : ''));
        } catch (Exception $e) {
            $conn->rollback();
            setFlash('danger', 'Gagal memproses pengembalian.');
        }
    }
    
    header('Location: /perpustakaan/admin/pengembalian.php');
    exit;
}

// Ambil peminjaman aktif
$peminjamanAktif = $conn->query("
    SELECT p.*, u.nama, u.email, b.judul, b.isbn
    FROM peminjaman p
    JOIN users u ON p.user_id = u.id
    JOIN buku b ON p.buku_id = b.id
    WHERE p.status IN ('dipinjam', 'terlambat')
    ORDER BY p.tanggal_harus_kembali ASC
");
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>

<main class="main-content">
    <div class="top-navbar">
        <div class="d-flex align-items-center">
            <button class="btn btn-link sidebar-toggle d-lg-none me-2">
                <i class="fas fa-bars"></i>
            </button>
            <h5 class="mb-0 fw-semibold">Proses Pengembalian</h5>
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
                <h5 class="mb-0">Buku yang Belum Dikembalikan</h5>
            </div>
            <div class="card-body">
                <?php if ($peminjamanAktif->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-modern">
                            <thead>
                                <tr>
                                    <th>Anggota</th>
                                    <th>Buku</th>
                                    <th>Tgl Pinjam</th>
                                    <th>Batas Kembali</th>
                                    <th>Status</th>
                                    <th>Estimasi Denda</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $peminjamanAktif->fetch_assoc()): 
                                    $denda = hitungDenda($row['tanggal_harus_kembali']);
                                ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($row['nama']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($row['email']) ?></small>
                                        </td>
                                        <td>
                                            <div><?= htmlspecialchars($row['judul']) ?></div>
                                            <small class="text-muted">ISBN: <?= htmlspecialchars($row['isbn'] ?? '-') ?></small>
                                        </td>
                                        <td><?= formatTanggal($row['tanggal_pinjam']) ?></td>
                                        <td><?= formatTanggal($row['tanggal_harus_kembali']) ?></td>
                                        <td>
                                            <?php if ($row['status'] == 'terlambat'): ?>
                                                <span class="badge bg-danger">Terlambat</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Dipinjam</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($denda > 0): ?>
                                                <span class="text-danger fw-semibold"><?= formatRupiah($denda) ?></span>
                                            <?php else: ?>
                                                <span class="text-success">Tidak ada denda</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" onsubmit="return confirm('Konfirmasi pengembalian buku ini?')">
                                                <input type="hidden" name="peminjaman_id" value="<?= $row['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="fas fa-undo me-1"></i> Kembalikan
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                        <h5>Semua buku sudah dikembalikan</h5>
                        <p class="text-muted">Tidak ada peminjaman aktif saat ini.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
