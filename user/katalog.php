<?php
$pageTitle = 'Katalog Buku - Perpustakaan Digital';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$conn = getConnection();

// Filter dan Pencarian
$search = $_GET['search'] ?? '';
$kategori = $_GET['kategori'] ?? '';
$sort = $_GET['sort'] ?? 'terbaru';

// Query buku
$where = "WHERE 1=1";
$params = [];
$types = "";

if ($search) {
    $where .= " AND (b.judul LIKE ? OR b.penulis LIKE ? OR b.isbn LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
    $types .= "sss";
}

if ($kategori) {
    $where .= " AND b.kategori_id = ?";
    $params[] = $kategori;
    $types .= "i";
}

$orderBy = match($sort) {
    'judul' => 'b.judul ASC',
    'rating' => 'avg_rating DESC',
    'populer' => 'total_pinjam DESC',
    default => 'b.created_at DESC'
};

$sql = "SELECT b.*, k.nama_kategori,
        (SELECT AVG(rating) FROM rating_buku WHERE buku_id = b.id) as avg_rating,
        (SELECT COUNT(*) FROM rating_buku WHERE buku_id = b.id) as total_review,
        (SELECT COUNT(*) FROM peminjaman WHERE buku_id = b.id) as total_pinjam
        FROM buku b
        LEFT JOIN kategori k ON b.kategori_id = k.id
        $where
        ORDER BY $orderBy";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$bukuResult = $stmt->get_result();

// Ambil semua kategori
$kategoriList = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

<main class="main-content">
    <div class="top-navbar">
        <div class="d-flex align-items-center">
            <button class="btn btn-link sidebar-toggle d-lg-none me-2">
                <i class="fas fa-bars"></i>
            </button>
            <h5 class="mb-0 fw-semibold">Katalog Buku</h5>
        </div>
        <div class="d-flex align-items-center gap-3">
            <a href="/perpustakaan/user/notifikasi.php" class="btn btn-link position-relative">
                <i class="fas fa-bell fa-lg text-muted"></i>
            </a>
        </div>
    </div>
    
    <div class="content-area">
        <!-- Filter Section -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Cari judul, penulis, ISBN..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select name="kategori" class="form-select">
                            <option value="">Semua Kategori</option>
                            <?php while ($kat = $kategoriList->fetch_assoc()): ?>
                                <option value="<?= $kat['id'] ?>" <?= $kategori == $kat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($kat['nama_kategori']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="sort" class="form-select">
                            <option value="terbaru" <?= $sort == 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
                            <option value="judul" <?= $sort == 'judul' ? 'selected' : '' ?>>Judul (A-Z)</option>
                            <option value="rating" <?= $sort == 'rating' ? 'selected' : '' ?>>Rating Tertinggi</option>
                            <option value="populer" <?= $sort == 'populer' ? 'selected' : '' ?>>Paling Populer</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter me-1"></i> Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Book Grid -->
        <div class="row g-4">
            <?php if ($bukuResult->num_rows > 0): ?>
                <?php while ($buku = $bukuResult->fetch_assoc()): ?>
                    <div class="col-6 col-md-4 col-lg-3 col-xl-2">
                        <div class="book-card h-100">
                            <div class="book-cover position-relative">
                                <?php if ($buku['cover'] && $buku['cover'] != 'default-book.jpg'): ?>
                                    <img src="/perpustakaan/assets/images/covers/<?= $buku['cover'] ?>" alt="<?= htmlspecialchars($buku['judul']) ?>">
                                <?php else: ?>
                                    <i class="fas fa-book"></i>
                                <?php endif; ?>
                                
                                <?php if ($buku['stok_tersedia'] > 0): ?>
                                    <span class="position-absolute top-0 end-0 m-2 badge badge-available">Tersedia</span>
                                <?php else: ?>
                                    <span class="position-absolute top-0 end-0 m-2 badge badge-unavailable">Habis</span>
                                <?php endif; ?>
                            </div>
                            <div class="book-info">
                                <h6 class="book-title"><?= htmlspecialchars($buku['judul']) ?></h6>
                                <p class="book-author mb-2"><?= htmlspecialchars($buku['penulis']) ?></p>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <i class="fas fa-star text-warning"></i>
                                        <small><?= number_format($buku['avg_rating'] ?? 0, 1) ?> (<?= $buku['total_review'] ?>)</small>
                                    </div>
                                </div>
                                <a href="/perpustakaan/user/buku-detail.php?id=<?= $buku['id'] ?>" class="btn btn-primary btn-sm w-100">
                                    Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                        <h5>Tidak ada buku ditemukan</h5>
                        <p class="text-muted">Coba ubah kata kunci atau filter pencarian Anda</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
