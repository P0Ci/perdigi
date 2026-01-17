<?php
$pageTitle = 'Dashboard Admin - Perpustakaan Digital';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$conn = getConnection();

$stats = getStatistikAdmin($conn);

// Data untuk chart peminjaman bulanan
$chartData = $conn->query("
    SELECT DATE_FORMAT(tanggal_pinjam, '%Y-%m') as bulan, COUNT(*) as total
    FROM peminjaman
    WHERE tanggal_pinjam >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(tanggal_pinjam, '%Y-%m')
    ORDER BY bulan ASC
");

$chartLabels = [];
$chartValues = [];
while ($row = $chartData->fetch_assoc()) {
    $chartLabels[] = date('M Y', strtotime($row['bulan'] . '-01'));
    $chartValues[] = $row['total'];
}

// Peminjaman terbaru
$peminjamanTerbaru = $conn->query("
    SELECT p.*, u.nama, b.judul
    FROM peminjaman p
    JOIN users u ON p.user_id = u.id
    JOIN buku b ON p.buku_id = b.id
    ORDER BY p.created_at DESC
    LIMIT 5
");

// Buku populer
$bukuPopuler = $conn->query("
    SELECT b.judul, COUNT(p.id) as total_pinjam
    FROM buku b
    LEFT JOIN peminjaman p ON b.id = p.buku_id
    GROUP BY b.id
    ORDER BY total_pinjam DESC
    LIMIT 5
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
            <h5 class="mb-0 fw-semibold" style="color: #1F2937;">Dashboard</h5>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted"><?= date('l, d F Y') ?></span>
            <div class="dropdown user-dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                    <img src="/perpustakaan/assets/images/<?= $user['foto_profil'] ?>" alt="Profile">
                    <div class="ms-2 d-none d-md-block">
                        <div class="fw-semibold text-dark"><?= htmlspecialchars($user['nama']) ?></div>
                        <small class="text-muted">Administrator</small>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item text-danger" href="/perpustakaan/auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Keluar</a></li>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="content-area">
        <!-- Stats Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Total Buku</div>
                            <div class="stat-value"><?= number_format($stats['total_buku']) ?></div>
                        </div>
                        <!-- Orange primary icon -->
                        <div class="icon-box" style="background: rgba(249, 115, 22, 0.1);">
                            <i class="fas fa-book" style="color: #F97316;"></i>
                        </div>
                    </div>
                    <a href="/perpustakaan/admin/buku.php" class="text-decoration-none small" style="color: #F97316;">Lihat detail <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Total Anggota</div>
                            <div class="stat-value"><?= number_format($stats['total_user']) ?></div>
                        </div>
                        <div class="icon-box bg-success bg-opacity-10 text-success">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <a href="/perpustakaan/admin/users.php" class="text-decoration-none small" style="color: #F97316;">Lihat detail <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Sedang Dipinjam</div>
                            <div class="stat-value"><?= number_format($stats['buku_dipinjam']) ?></div>
                        </div>
                        <!-- Orange warning icon -->
                        <div class="icon-box" style="background: rgba(251, 191, 36, 0.1);">
                            <i class="fas fa-hand-holding" style="color: #F59E0B;"></i>
                        </div>
                    </div>
                    <?php if ($stats['terlambat'] > 0): ?>
                        <span class="text-danger small"><i class="fas fa-exclamation-circle"></i> <?= $stats['terlambat'] ?> terlambat</span>
                    <?php else: ?>
                        <span class="text-success small">Semua tepat waktu</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Total Denda</div>
                            <div class="stat-value"><?= formatRupiah($stats['total_denda']) ?></div>
                        </div>
                        <div class="icon-box bg-danger bg-opacity-10 text-danger">
                            <i class="fas fa-coins"></i>
                        </div>
                    </div>
                    <a href="/perpustakaan/admin/denda.php" class="text-decoration-none small" style="color: #F97316;">Lihat detail <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
        
        <div class="row g-4">
            <!-- Chart -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 fw-semibold" style="color: #1F2937;">Statistik Peminjaman</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="peminjamanChart" height="300"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Buku Populer -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 fw-semibold" style="color: #1F2937;">Buku Populer</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php $rank = 1; while ($buku = $bukuPopuler->fetch_assoc()): ?>
                                <div class="list-group-item d-flex align-items-center px-3 py-3">
                                    <!-- Orange badge -->
                                    <span class="badge me-3" style="background: #F97316;"><?= $rank++ ?></span>
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold" style="color: #1F2937;"><?= htmlspecialchars($buku['judul']) ?></div>
                                        <small class="text-muted"><?= $buku['total_pinjam'] ?> kali dipinjam</small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Peminjaman Terbaru -->
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white border-0 py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-semibold" style="color: #1F2937;">Peminjaman Terbaru</h5>
                    <!-- Orange outline button -->
                    <a href="/perpustakaan/admin/peminjaman.php" class="btn btn-sm" style="border: 1px solid #F97316; color: #F97316;">Lihat Semua</a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead>
                            <tr>
                                <th>Anggota</th>
                                <th>Buku</th>
                                <th>Tanggal Pinjam</th>
                                <th>Batas Kembali</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $peminjamanTerbaru->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nama']) ?></td>
                                    <td><?= htmlspecialchars($row['judul']) ?></td>
                                    <td><?= formatTanggal($row['tanggal_pinjam']) ?></td>
                                    <td><?= formatTanggal($row['tanggal_harus_kembali']) ?></td>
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
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('peminjamanChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'Jumlah Peminjaman',
                data: <?= json_encode($chartValues) ?>,
                borderColor: '#F97316',
                backgroundColor: 'rgba(249, 115, 22, 0.1)',
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1 }
                }
            }
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
