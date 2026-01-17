<?php
$pageTitle = 'Profil Saya - Perpustakaan Digital';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$conn = getConnection();

// Ambil data user lengkap
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$userData = $stmt->get_result()->fetch_assoc();

// Handle update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profil') {
        $nama = trim($_POST['nama']);
        $no_telepon = trim($_POST['no_telepon']);
        $alamat = trim($_POST['alamat']);
        
        $stmt = $conn->prepare("UPDATE users SET nama = ?, no_telepon = ?, alamat = ? WHERE id = ?");
        $stmt->bind_param("sssi", $nama, $no_telepon, $alamat, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $_SESSION['nama'] = $nama;
            setFlash('success', 'Profil berhasil diperbarui!');
        } else {
            setFlash('danger', 'Gagal memperbarui profil.');
        }
    } elseif ($action === 'update_password') {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if (!password_verify($current, $userData['password'])) {
            setFlash('danger', 'Password lama salah!');
        } elseif (strlen($new) < 6) {
            setFlash('danger', 'Password baru minimal 6 karakter!');
        } elseif ($new !== $confirm) {
            setFlash('danger', 'Konfirmasi password tidak cocok!');
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $conn->query("UPDATE users SET password = '$hashed' WHERE id = {$_SESSION['user_id']}");
            setFlash('success', 'Password berhasil diubah!');
        }
    }
    
    header('Location: /perpustakaan/user/profil.php');
    exit;
}
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

<main class="main-content">
    <div class="top-navbar">
        <div class="d-flex align-items-center">
            <button class="btn btn-link sidebar-toggle d-lg-none me-2">
                <i class="fas fa-bars"></i>
            </button>
            <h5 class="mb-0 fw-semibold">Profil Saya</h5>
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
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-4">
                        <img src="/perpustakaan/assets/images/<?= $userData['foto_profil'] ?? 'default.jpg' ?>" class="rounded-circle mb-3" width="120" height="120" style="object-fit: cover;">
                        <h5 class="fw-semibold mb-1"><?= htmlspecialchars($userData['nama']) ?></h5>
                        <p class="text-muted"><?= htmlspecialchars($userData['email']) ?></p>
                        <span class="badge bg-primary">Member</span>
                        <hr class="my-4">
                        <div class="text-start">
                            <p class="mb-2">
                                <i class="fas fa-phone text-muted me-2"></i>
                                <?= htmlspecialchars($userData['no_telepon'] ?? 'Belum diisi') ?>
                            </p>
                            <p class="mb-2">
                                <i class="fas fa-calendar text-muted me-2"></i>
                                Bergabung <?= formatTanggal($userData['created_at']) ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-8">
                <!-- Update Profil -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 fw-semibold">Edit Profil</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_profil">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nama Lengkap</label>
                                    <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($userData['nama']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" value="<?= htmlspecialchars($userData['email']) ?>" disabled>
                                    <small class="text-muted">Email tidak dapat diubah</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">No. Telepon</label>
                                    <input type="text" name="no_telepon" class="form-control" value="<?= htmlspecialchars($userData['no_telepon'] ?? '') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Alamat</label>
                                    <textarea name="alamat" class="form-control" rows="3"><?= htmlspecialchars($userData['alamat'] ?? '') ?></textarea>
                                </div>
                            </div>
                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Ubah Password -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 fw-semibold">Ubah Password</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_password">
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label">Password Lama</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Password Baru</label>
                                    <input type="password" name="new_password" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Konfirmasi Password Baru</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                            </div>
                            <div class="mt-3">
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-key me-1"></i> Ubah Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
