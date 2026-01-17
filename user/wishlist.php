<?php
$pageTitle = 'Wishlist - Perpustakaan Digital';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$conn = getConnection();

// Handle hapus wishlist
if (isset($_GET['hapus'])) {
    $hapusId = (int)$_GET['hapus'];
    $conn->query("DELETE FROM wishlist WHERE id = $hapusId AND user_id = {$_SESSION['user_id']}");
    setFlash('info', 'Buku dihapus dari wishlist.');
    header('Location: /perpustakaan/user/wishlist.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';

// Ambil wishlist
$stmt = $conn->prepare("
    SELECT w.*, b.judul, b.penulis, b.cover, b.stok_tersedia,
           (SELECT AVG(rating) FROM rating_buku WHERE buku_id = b.id) as avg_rating
    FROM wishlist w
    JOIN buku b ON w.buku_id = b.id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$wishlistResult = $stmt->get_result();
?>

<?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

<main class="main-content">
    <div class="top-navbar">
        <div class="d-flex align-items-center">
            <button class="btn btn-link sidebar-toggle d-lg-none me-2">
                <i class="fas fa-bars"></i>
            </button>
            <h5 class="mb-0 fw-semibold">Wishlist Saya</h5>
        </div>
    </div>
    
    <div class="content-area">
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                <?= $flash['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($wishlistResult->num_rows > 0): ?>
            <div class="row g-4">
                <?php while ($item = $wishlistResult->fetch_assoc()): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="book-card h-100">
                            <div class="book-cover position-relative">
                                <?php if ($item['cover'] && $item['cover'] != 'default-book.jpg'): ?>
                                    <img src="/perpustakaan/assets/images/covers/<?= $item['cover'] ?>" alt="">
                                <?php else: ?>
                                    <i class="fas fa-book"></i>
                                <?php endif; ?>
                                
                                <a href="?hapus=<?= $item['id'] ?>" class="position-absolute top-0 end-0 m-2 btn btn-sm btn-danger" onclick="return confirm('Hapus dari wishlist?')">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                            <div class="book-info">
                                <h6 class="book-title"><?= htmlspecialchars($item['judul']) ?></h6>
                                <p class="book-author mb-2"><?= htmlspecialchars($item['penulis']) ?></p>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <i class="fas fa-star text-warning"></i>
                                        <small><?= number_format($item['avg_rating'] ?? 0, 1) ?></small>
                                    </div>
                                    <?php if ($item['stok_tersedia'] > 0): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success">Tersedia</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger">Habis</span>
                                    <?php endif; ?>
                                </div>
                                <a href="/perpustakaan/user/buku-detail.php?id=<?= $item['buku_id'] ?>" class="btn btn-primary btn-sm w-100">
                                    Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                    <h5>Wishlist kosong</h5>
                    <p class="text-muted">Anda belum menambahkan buku ke wishlist.</p>
                    <a href="/perpustakaan/user/katalog.php" class="btn btn-primary">
                        <i class="fas fa-search me-1"></i> Jelajahi Katalog
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
