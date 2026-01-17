<?php
$pageTitle = 'Kelola Anggota - Admin';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$conn = getConnection();

// Handle update status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)$_POST['user_id'];
    $status = $_POST['status'];
    
    $conn->query("UPDATE users SET status = '$status' WHERE id = $userId AND role = 'user'");
    setFlash('success', 'Status anggota berhasil diperbarui!');
    header('Location: /perpustakaan/admin/users.php');
    exit;
}

// Ambil data users
$userList = $conn->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM peminjaman WHERE user_id = u.id AND status IN ('dipinjam', 'terlambat')) as pinjaman_aktif,
           (SELECT COUNT(*) FROM peminjaman WHERE user_id = u.id) as total_pinjaman
    FROM users u
    WHERE u.role = 'user'
    ORDER BY u.created_at DESC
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
            <h5 class="mb-0 fw-semibold">Kelola Anggota</h5>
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
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th>Anggota</th>
                                <th>No. Telepon</th>
                                <th>Pinjaman Aktif</th>
                                <th>Total Pinjaman</th>
                                <th>Bergabung</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($user = $userList->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="/perpustakaan/assets/images/<?= $user['foto_profil'] ?? 'default.jpg' ?>" class="rounded-circle me-2" width="40" height="40" style="object-fit: cover;">
                                            <div>
                                                <div class="fw-semibold"><?= htmlspecialchars($user['nama']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($user['email']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($user['no_telepon'] ?? '-') ?></td>
                                    <td>
                                        <span class="badge bg-primary"><?= $user['pinjaman_aktif'] ?> buku</span>
                                    </td>
                                    <td><?= $user['total_pinjaman'] ?></td>
                                    <td><?= formatTanggal($user['created_at']) ?></td>
                                    <td>
                                        <?php if ($user['status'] == 'aktif'): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <?php if ($user['status'] == 'aktif'): ?>
                                                <input type="hidden" name="status" value="nonaktif">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Nonaktifkan anggota ini?')">
                                                    <i class="fas fa-ban"></i>
                                                </button>
                                            <?php else: ?>
                                                <input type="hidden" name="status" value="aktif">
                                                <button type="submit" class="btn btn-sm btn-outline-success" onclick="return confirm('Aktifkan anggota ini?')">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            <?php endif; ?>
                                        </form>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
