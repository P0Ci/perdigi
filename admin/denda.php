<?php
$pageTitle = 'Laporan Denda - Admin';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$conn = getConnection();

// Filter
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');
$status = $_GET['status'] ?? '';

// Build where clause
$where = "WHERE MONTH(p.tanggal_pinjam) = $bulan AND YEAR(p.tanggal_pinjam) = $tahun AND p.denda > 0";
if ($status) {
    $where .= " AND p.status = '$status'";
}

// Statistik denda bulan ini
$statsDenda = $conn->query("
    SELECT 
        COUNT(*) as total_terlambat,
        SUM(p.denda) as total_denda,
        AVG(p.denda) as rata_rata_denda,
        COUNT(DISTINCT p.user_id) as anggota_terlambat
    FROM peminjaman p
    WHERE MONTH(p.tanggal_pinjam) = $bulan AND YEAR(p.tanggal_pinjam) = $tahun AND p.denda > 0
")->fetch_assoc();

// Ambil data denda detail
$dendaList = $conn->query("
    SELECT p.id, p.tanggal_pinjam, p.tanggal_harus_kembali, p.tanggal_kembali, p.status, p.denda, 
           u.id as user_id, u.nama, u.email, u.no_telepon,
           b.judul, b.isbn
    FROM peminjaman p
    JOIN users u ON p.user_id = u.id
    JOIN buku b ON p.buku_id = b.id
    $where
    ORDER BY p.denda DESC, p.tanggal_kembali DESC
");

// Top anggota dengan denda terbanyak
$topAnggota = $conn->query("
    SELECT u.id, u.nama, u.email, COUNT(p.id) as jumlah_keterlambatan, SUM(p.denda) as total_denda
    FROM users u
    JOIN peminjaman p ON u.id = p.user_id
    WHERE MONTH(p.tanggal_pinjam) = $bulan AND YEAR(p.tanggal_pinjam) = $tahun AND p.denda > 0
    GROUP BY u.id
    ORDER BY total_denda DESC
    LIMIT 10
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
            <h5 class="mb-0 fw-semibold">Laporan Denda</h5>
        </div>
    </div>
    
    <div class="content-area">
        <!-- Filter -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label">Bulan</label>
                        <select name="bulan" class="form-select">
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?= $i ?>" <?= $bulan == $i ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0, 0, 0, $i, 1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Tahun</label>
                        <select name="tahun" class="form-select">
                            <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                <option value="<?= $y ?>" <?= $tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="dipinjam" <?= $status == 'dipinjam' ? 'selected' : '' ?>>Masih Dipinjam (Terlambat)</option>
                            <option value="terlambat" <?= $status == 'terlambat' ? 'selected' : '' ?>>Terlambat Saat Dikembalikan</option>
                            <option value="dikembalikan" <?= $status == 'dikembalikan' ? 'selected' : '' ?>>Sudah Dikembalikan</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Tampilkan</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Stats -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <small class="text-muted d-block mb-2">Total Denda</small>
                                <h4 class="mb-0"><?= formatRupiah($statsDenda['total_denda'] ?? 0) ?></h4>
                            </div>
                            <div class="rounded-circle bg-danger bg-opacity-10 p-3">
                                <i class="fas fa-money-bill-wave text-danger"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <small class="text-muted d-block mb-2">Keterlambatan</small>
                                <h4 class="mb-0"><?= $statsDenda['total_terlambat'] ?? 0 ?></h4>
                            </div>
                            <div class="rounded-circle bg-warning bg-opacity-10 p-3">
                                <i class="fas fa-clock text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <small class="text-muted d-block mb-2">Rata-rata Denda</small>
                                <h4 class="mb-0"><?= formatRupiah($statsDenda['rata_rata_denda'] ?? 0) ?></h4>
                            </div>
                            <div class="rounded-circle bg-info bg-opacity-10 p-3">
                                <i class="fas fa-chart-line text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <small class="text-muted d-block mb-2">Anggota Terlambat</small>
                                <h4 class="mb-0"><?= $statsDenda['anggota_terlambat'] ?? 0 ?></h4>
                            </div>
                            <div class="rounded-circle bg-danger bg-opacity-10 p-3">
                                <i class="fas fa-users text-danger"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Tabel Detail Denda -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom bg-light">
                <h6 class="mb-0 fw-semibold">Detail Denda Keterlambatan</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th>Anggota</th>
                                <th>Buku</th>
                                <th>Tgl Peminjaman</th>
                                <th>Batas Kembali</th>
                                <th>Tgl Kembali</th>
                                <th>Hari Terlambat</th>
                                <th>Denda</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($dendaList->num_rows > 0): ?>
                                <?php while ($row = $dendaList->fetch_assoc()): 
                                    $selisihHari = 0;
                                    if ($row['tanggal_kembali']) {
                                        $selisihHari = ceil((strtotime($row['tanggal_kembali']) - strtotime($row['tanggal_harus_kembali'])) / 86400);
                                    } else {
                                        $selisihHari = ceil((time() - strtotime($row['tanggal_harus_kembali'])) / 86400);
                                    }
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
                                        <td><?= $row['tanggal_kembali'] ? formatTanggal($row['tanggal_kembali']) : '<span class="badge bg-danger">Belum Kembali</span>' ?></td>
                                        <td>
                                            <span class="badge bg-danger"><?= $selisihHari ?> hari</span>
                                        </td>
                                        <td>
                                            <span class="text-danger fw-semibold"><?= formatRupiah($row['denda']) ?></span>
                                        </td>
                                        <td>
                                            <?php 
                                            $badgeClass = match($row['status']) {
                                                'dikembalikan' => 'bg-success',
                                                'terlambat' => 'bg-danger',
                                                default => 'bg-warning text-dark'
                                            };
                                            ?>
                                            <span class="badge <?= $badgeClass ?>"><?= ucfirst($row['status']) ?></span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="fas fa-check-circle me-2"></i>Tidak ada data denda untuk periode ini
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Top Anggota dengan Denda Terbanyak -->
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header border-bottom bg-light">
                        <h6 class="mb-0 fw-semibold">Top 10 Anggota dengan Denda Terbanyak</h6>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <?php if ($topAnggota->num_rows > 0): ?>
                                <?php $nomor = 1; while ($row = $topAnggota->fetch_assoc()): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                                        <div class="flex-grow-1">
                                            <div class="fw-semibold"><?= $nomor ?>. <?= htmlspecialchars($row['nama']) ?></div>
                                            <small class="text-muted"><?= $row['jumlah_keterlambatan'] ?> keterlambatan</small>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-danger fw-semibold"><?= formatRupiah($row['total_denda']) ?></div>
                                        </div>
                                    </div>
                                    <?php $nomor++; endwhile; ?>
                            <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    Tidak ada data
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Statistik Tambahan -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header border-bottom bg-light">
                        <h6 class="mb-0 fw-semibold">Informasi Denda</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Denda Per Hari</span>
                                <span class="fw-semibold"><?= formatRupiah(DENDA_PER_HARI) ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Masa Pinjam</span>
                                <span class="fw-semibold"><?= LAMA_PINJAM ?> hari</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Periode Laporan</span>
                                <span class="fw-semibold"><?= date('F Y', mktime(0, 0, 0, $bulan, 1, $tahun)) ?></span>
                            </div>
                        </div>
                        
                        <hr class="my-3">
                        
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            <small>Denda dihitung otomatis berdasarkan jumlah hari keterlambatan dikalikan dengan denda per hari yang telah ditentukan.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
