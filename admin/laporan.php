<?php
$pageTitle = 'Laporan - Admin';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$conn = getConnection();

// Filter periode
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

// Statistik bulan ini
$statsBulan = $conn->query("
    SELECT 
        COUNT(*) as total_peminjaman,
        SUM(CASE WHEN status = 'dikembalikan' THEN 1 ELSE 0 END) as dikembalikan,
        SUM(CASE WHEN status IN ('dipinjam', 'terlambat') THEN 1 ELSE 0 END) as belum_kembali,
        SUM(denda) as total_denda
    FROM peminjaman
    WHERE MONTH(tanggal_pinjam) = $bulan AND YEAR(tanggal_pinjam) = $tahun
")->fetch_assoc();

// Buku paling banyak dipinjam
$bukuPopuler = $conn->query("
    SELECT b.judul, b.penulis, COUNT(p.id) as total
    FROM buku b
    JOIN peminjaman p ON b.id = p.buku_id
    WHERE MONTH(p.tanggal_pinjam) = $bulan AND YEAR(p.tanggal_pinjam) = $tahun
    GROUP BY b.id
    ORDER BY total DESC
    LIMIT 10
");

// User paling aktif
$userAktif = $conn->query("
    SELECT u.nama, u.email, COUNT(p.id) as total
    FROM users u
    JOIN peminjaman p ON u.id = p.user_id
    WHERE MONTH(p.tanggal_pinjam) = $bulan AND YEAR(p.tanggal_pinjam) = $tahun
    GROUP BY u.id
    ORDER BY total DESC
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
            <h5 class="mb-0 fw-semibold">Laporan</h5>
        </div>
    </div>
    
    <div class="content-area">
        <!-- Filter -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Bulan</label>
                        <select name="bulan" class="form-select">
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?= $i ?>" <?= $bulan == $i ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0, 0, 0, $i, 1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tahun</label>
                        <select name="tahun" class="form-select">
                            <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                <option value="<?= $y ?>" <?= $tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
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
            <div
