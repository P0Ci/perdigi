<?php
$pageTitle = 'Notifikasi - Perpustakaan Digital';

// Muat session dan database dulu sehingga kita bisa melakukan aksi sebelum output HTML dikirim
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

// Tandai semua sebagai dibaca jika ada parameter — lakukan sebelum include header agar header() bisa dipanggil
if (isset($_GET['read_all'])) {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE notifikasi SET dibaca = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    header('Location: /perpustakaan/user/notifikasi.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';

// Ambil semua notifikasi
$stmt = $conn->prepare("SELECT * FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$notifResult = $stmt->get_result();

// Hitung belum dibaca
$unreadCount = $conn->prepare("SELECT COUNT(*) as c FROM notifikasi WHERE user_id = ? AND dibaca = 0");
$unreadCount->bind_param("i", $_SESSION['user_id']);
$unreadCount->execute();
$unread = $unreadCount->get_result()->fetch_assoc()['c'];
?>

<?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

<main class="main-content">
    <div class="top-navbar">
        <div class="d-flex align-items-center">
            <button class="btn btn-link sidebar-toggle d-lg-none me-2">
                <i class="fas fa-bars"></i>
            </button>
            <h5 class="mb-0 fw-semibold">Notifikasi</h5>
        </div>
        <?php if ($unread > 0): ?>
            <a href="?read_all=1" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-check-double me-1"></i> Tandai Semua Dibaca
            </a>
        <?php endif; ?>
    </div>
    
    <div class="content-area">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <?php if ($notifResult->num_rows > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($notif = $notifResult->fetch_assoc()): ?>
                            <div class="list-group-item px-4 py-3 <?= $notif['dibaca'] ? '' : 'bg-light' ?>">
                                <div class="d-flex">
                                    <div class="me-3">
                                        <?php
                                        $iconBg = match($notif['tipe']) {
                                            'warning' => 'bg-warning',
                                            'danger' => 'bg-danger',
                                            'success' => 'bg-success',
                                            default => 'bg-info'
                                        };
                                        $icon = match($notif['tipe']) {
                                            'warning' => 'fa-exclamation-triangle',
                                            'danger' => 'fa-times-circle',
                                            'success' => 'fa-check-circle',
                                            default => 'fa-info-circle'
                                        };
                                        ?>
                                        <div class="rounded-circle p-2 <?= $iconBg ?> text-white" style="width: 44px; height: 44px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas <?= $icon ?>"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between">
                                            <strong><?= htmlspecialchars($notif['judul']) ?></strong>
                                            <small class="text-muted"><?= formatTanggal($notif['created_at'], 'd M Y, H:i') ?></small>
                                        </div>
                                        <p class="text-muted mb-0 mt-1"><?= htmlspecialchars($notif['pesan']) ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                        <h5>Tidak ada notifikasi</h5>
                        <p class="text-muted">Anda belum memiliki notifikasi apapun.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
