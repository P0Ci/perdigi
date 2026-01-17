<?php
$pageTitle = 'Detail Buku - Perpustakaan Digital';

// Muat session dan database sebelum ada output agar pemanggilan header() tidak memicu warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$bukuId = (int)($_GET['id'] ?? 0);

if (!$bukuId) {
    header('Location: /perpustakaan/user/katalog.php');
    exit;
}

// Koneksi untuk proses awal (query & form handling)
$conn = getConnection();
require_once __DIR__ . '/../includes/functions.php';

// Ambil detail buku
$stmt = $conn->prepare("
    SELECT b.*, k.nama_kategori 
    FROM buku b 
    LEFT JOIN kategori k ON b.kategori_id = k.id 
    WHERE b.id = ?
");
$stmt->bind_param("i", $bukuId);
$stmt->execute();
$buku = $stmt->get_result()->fetch_assoc();

if (!$buku) {
    header('Location: /perpustakaan/user/katalog.php');
    exit;
}

// Rating
$rating = getRatingBuku($conn, $bukuId);

// Cek apakah user sudah meminjam buku ini dan belum dikembalikan
$cekPinjam = $conn->prepare("SELECT * FROM peminjaman WHERE user_id = ? AND buku_id = ? AND status IN ('dipinjam', 'terlambat')");
$cekPinjam->bind_param("ii", $_SESSION['user_id'], $bukuId);
$cekPinjam->execute();
$sudahPinjam = $cekPinjam->get_result()->num_rows > 0;

// Cek jumlah pinjaman aktif user
$cekTotal = $conn->prepare("SELECT COUNT(*) as total FROM peminjaman WHERE user_id = ? AND status IN ('dipinjam', 'terlambat')");
$cekTotal->bind_param("i", $_SESSION['user_id']);
$cekTotal->execute();
$totalPinjam = $cekTotal->get_result()->fetch_assoc()['total'];

// Cek wishlist
$cekWishlist = $conn->prepare("SELECT * FROM wishlist WHERE user_id = ? AND buku_id = ?");
$cekWishlist->bind_param("ii", $_SESSION['user_id'], $bukuId);
$cekWishlist->execute();
$inWishlist = $cekWishlist->get_result()->num_rows > 0;

// Cek apakah user sudah pernah review
$cekReview = $conn->prepare("SELECT * FROM rating_buku WHERE user_id = ? AND buku_id = ?");
$cekReview->bind_param("ii", $_SESSION['user_id'], $bukuId);
$cekReview->execute();
$userReview = $cekReview->get_result()->fetch_assoc();

// Ambil semua review
$reviews = $conn->prepare("
    SELECT r.*, u.nama, u.foto_profil 
    FROM rating_buku r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.buku_id = ? 
    ORDER BY r.created_at DESC
");
$reviews->bind_param("i", $bukuId);
$reviews->execute();
$reviewResult = $reviews->get_result();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'pinjam':
            if ($buku['stok_tersedia'] > 0 && !$sudahPinjam && $totalPinjam < MAX_PINJAM) {
                $tanggalPinjam = date('Y-m-d');
                $tanggalKembali = date('Y-m-d', strtotime("+".LAMA_PINJAM." days"));
                
                $conn->begin_transaction();
                try {
                    // Insert peminjaman
                    $insertPinjam = $conn->prepare("INSERT INTO peminjaman (user_id, buku_id, tanggal_pinjam, tanggal_harus_kembali) VALUES (?, ?, ?, ?)");
                    $insertPinjam->bind_param("iiss", $_SESSION['user_id'], $bukuId, $tanggalPinjam, $tanggalKembali);
                    $insertPinjam->execute();
                    
                    // Update stok
                    $conn->query("UPDATE buku SET stok_tersedia = stok_tersedia - 1 WHERE id = $bukuId");
                    
                    // Notifikasi
                    buatNotifikasi($conn, $_SESSION['user_id'], "Peminjaman Berhasil", "Anda berhasil meminjam buku '{$buku['judul']}'. Harap kembalikan sebelum " . formatTanggal($tanggalKembali), 'success');
                    
                    // Log
                    logAktivitas($conn, $_SESSION['user_id'], 'Peminjaman Buku', "Meminjam buku: {$buku['judul']}");
                    
                    $conn->commit();
                    setFlash('success', 'Buku berhasil dipinjam!');
                } catch (Exception $e) {
                    $conn->rollback();
                    setFlash('danger', 'Gagal meminjam buku.');
                }
            }
            break;
            
        case 'wishlist':
            if ($inWishlist) {
                $conn->query("DELETE FROM wishlist WHERE user_id = {$_SESSION['user_id']} AND buku_id = $bukuId");
                setFlash('info', 'Buku dihapus dari wishlist.');
            } else {
                $conn->query("INSERT INTO wishlist (user_id, buku_id) VALUES ({$_SESSION['user_id']}, $bukuId)");
                setFlash('success', 'Buku ditambahkan ke wishlist!');
            }
            break;
            
        case 'review':
            $ratingValue = (int)($_POST['rating'] ?? 0);
            $reviewText = trim($_POST['review'] ?? '');
            
            if ($ratingValue >= 1 && $ratingValue <= 5) {
                if ($userReview) {
                    $stmt = $conn->prepare("UPDATE rating_buku SET rating = ?, review = ? WHERE user_id = ? AND buku_id = ?");
                    $stmt->bind_param("isii", $ratingValue, $reviewText, $_SESSION['user_id'], $bukuId);
                } else {
                    $stmt = $conn->prepare("INSERT INTO rating_buku (user_id, buku_id, rating, review) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("iiis", $_SESSION['user_id'], $bukuId, $ratingValue, $reviewText);
                }
                $stmt->execute();
                setFlash('success', 'Review berhasil disimpan!');
            }
            break;
    }
    
    header("Location: /perpustakaan/user/buku-detail.php?id=$bukuId");
    exit;
}
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

<main class="main-content">
    <div class="top-navbar">
        <div class="d-flex align-items-center">
            <a href="/perpustakaan/user/katalog.php" class="btn btn-link text-muted me-2">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h5 class="mb-0 fw-semibold">Detail Buku</h5>
        </div>
    </div>
    
    <div class="content-area">
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                <?= $flash['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row g-4">
            <!-- Book Cover -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="book-cover" style="height: 400px; border-radius: 12px 12px 0 0;">
                        <?php if ($buku['cover'] && $buku['cover'] != 'default-book.jpg'): ?>
                            <img src="/perpustakaan/assets/images/covers/<?= $buku['cover'] ?>" alt="<?= htmlspecialchars($buku['judul']) ?>" style="border-radius: 12px 12px 0 0;">
                        <?php else: ?>
                            <i class="fas fa-book fa-4x"></i>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="d-flex gap-2">
                            <?php if ($buku['stok_tersedia'] > 0 && !$sudahPinjam && $totalPinjam < MAX_PINJAM): ?>
                                <form method="POST" class="flex-grow-1">
                                    <input type="hidden" name="action" value="pinjam">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-hand-holding me-1"></i> Pinjam Buku
                                    </button>
                                </form>
                            <?php elseif ($sudahPinjam): ?>
                                <button class="btn btn-secondary flex-grow-1" disabled>
                                    <i class="fas fa-check me-1"></i> Sedang Dipinjam
                                </button>
                            <?php elseif ($totalPinjam >= MAX_PINJAM): ?>
                                <button class="btn btn-secondary flex-grow-1" disabled>
                                    Batas Pinjam Tercapai
                                </button>
                            <?php else: ?>
                                <button class="btn btn-secondary flex-grow-1" disabled>
                                    Stok Habis
                                </button>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <input type="hidden" name="action" value="wishlist">
                                <button type="submit" class="btn <?= $inWishlist ? 'btn-danger' : 'btn-outline-danger' ?>">
                                    <i class="fas fa-heart"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Book Details -->
            <div class="col-md-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <span class="badge bg-primary mb-2"><?= htmlspecialchars($buku['nama_kategori'] ?? 'Umum') ?></span>
                                <h3 class="fw-bold mb-1"><?= htmlspecialchars($buku['judul']) ?></h3>
                                <p class="text-muted mb-0">oleh <?= htmlspecialchars($buku['penulis']) ?></p>
                            </div>
                            <div class="text-end">
                                <div class="h4 text-warning mb-0">
                                    <i class="fas fa-star"></i> <?= $rating['rating'] ?>
                                </div>
                                <small class="text-muted"><?= $rating['total'] ?> ulasan</small>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <small class="text-muted d-block">Penerbit</small>
                                <strong><?= htmlspecialchars($buku['penerbit'] ?? '-') ?></strong>
                            </div>
                            <div class="col-6 col-md-3">
                                <small class="text-muted d-block">Tahun Terbit</small>
                                <strong><?= $buku['tahun_terbit'] ?? '-' ?></strong>
                            </div>
                            <div class="col-6 col-md-3">
                                <small class="text-muted d-block">ISBN</small>
                                <strong><?= htmlspecialchars($buku['isbn'] ?? '-') ?></strong>
                            </div>
                            <div class="col-6 col-md-3">
                                <small class="text-muted d-block">Lokasi Rak</small>
                                <strong><?= htmlspecialchars($buku['rak_lokasi'] ?? '-') ?></strong>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <h6 class="fw-semibold">Sinopsis</h6>
                            <p class="text-muted"><?= nl2br(htmlspecialchars($buku['deskripsi'] ?? 'Tidak ada deskripsi.')) ?></p>
                        </div>
                        
                        <div class="d-flex gap-4">
                            <div>
                                <span class="badge <?= $buku['stok_tersedia'] > 0 ? 'bg-success' : 'bg-danger' ?> bg-opacity-10 <?= $buku['stok_tersedia'] > 0 ? 'text-success' : 'text-danger' ?> px-3 py-2">
                                    <i class="fas fa-box me-1"></i>
                                    Stok: <?= $buku['stok_tersedia'] ?>/<?= $buku['stok'] ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Review Form -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 fw-semibold">Tulis Ulasan</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="review">
                            <div class="mb-3">
                                <label class="form-label">Rating</label>
                                <div class="star-rating-input">
                                    <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <input type="radio" name="rating" value="<?= $i ?>" id="star<?= $i ?>" <?= ($userReview['rating'] ?? 0) == $i ? 'checked' : '' ?>>
                                        <label for="star<?= $i ?>"><i class="fas fa-star fa-lg"></i></label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Ulasan (opsional)</label>
                                <textarea name="review" class="form-control" rows="3" placeholder="Bagikan pendapat Anda tentang buku ini..."><?= htmlspecialchars($userReview['review'] ?? '') ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-1"></i> <?= $userReview ? 'Update Ulasan' : 'Kirim Ulasan' ?>
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Reviews List -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 fw-semibold">Ulasan Pembaca (<?= $rating['total'] ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($reviewResult->num_rows > 0): ?>
                            <?php while ($rev = $reviewResult->fetch_assoc()): ?>
                                <div class="d-flex mb-4 pb-4 border-bottom">
                                    <img src="/perpustakaan/assets/images/<?= $rev['foto_profil'] ?? 'default.jpg' ?>" class="rounded-circle me-3" width="48" height="48" style="object-fit: cover;">
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <strong><?= htmlspecialchars($rev['nama']) ?></strong>
                                                <div class="text-warning">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star <?= $i <= $rev['rating'] ? '' : 'text-muted' ?> small"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <small class="text-muted"><?= formatTanggal($rev['created_at']) ?></small>
                                        </div>
                                        <?php if ($rev['review']): ?>
                                            <p class="text-muted mt-2 mb-0"><?= nl2br(htmlspecialchars($rev['review'])) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-comments fa-2x text-muted mb-2"></i>
                                <p class="text-muted mb-0">Belum ada ulasan. Jadilah yang pertama!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.star-rating-input {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-end;
    gap: 4px;
}
.star-rating-input input { display: none; }
.star-rating-input label {
    cursor: pointer;
    color: #CBD5E1;
    transition: color 0.2s;
}
/* Updated star rating color from yellow to orange */
.star-rating-input input:checked ~ label,
.star-rating-input label:hover,
.star-rating-input label:hover ~ label {
    color: #F97316;
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
