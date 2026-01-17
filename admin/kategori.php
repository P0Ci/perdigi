<?php
$pageTitle = 'Kelola Kategori - Admin';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$conn = getConnection();

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'tambah') {
        $nama = trim($_POST['nama_kategori']);
        $deskripsi = trim($_POST['deskripsi']);
        
        $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)");
        $stmt->bind_param("ss", $nama, $deskripsi);
        $stmt->execute();
        setFlash('success', 'Kategori berhasil ditambahkan!');
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id'];
        $nama = trim($_POST['nama_kategori']);
        $deskripsi = trim($_POST['deskripsi']);
        
        $stmt = $conn->prepare("UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id = ?");
        $stmt->bind_param("ssi", $nama, $deskripsi, $id);
        $stmt->execute();
        setFlash('success', 'Kategori berhasil diperbarui!');
    } elseif ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM kategori WHERE id = $id");
        setFlash('info', 'Kategori berhasil dihapus.');
    }
    
    header('Location: /perpustakaan/admin/kategori.php');
    exit;
}

// Ambil data kategori
$kategoriList = $conn->query("
    SELECT k.*, (SELECT COUNT(*) FROM buku WHERE kategori_id = k.id) as jumlah_buku
    FROM kategori k
    ORDER BY k.nama_kategori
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
            <h5 class="mb-0 fw-semibold">Kelola Kategori</h5>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalKategori">
            <i class="fas fa-plus me-1"></i> Tambah Kategori
        </button>
    </div>
    
    <div class="content-area">
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                <?= $flash['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row g-4">
            <?php while ($kat = $kategoriList->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="icon-box bg-primary bg-opacity-10 text-primary" style="width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-tag"></i>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-link text-muted p-0" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="#" onclick="editKategori(<?= htmlspecialchars(json_encode($kat)) ?>)">
                                                <i class="fas fa-edit me-2"></i>Edit
                                            </a>
                                        </li>
                                        <li>
                                            <form method="POST" onsubmit="return confirm('Yakin hapus kategori ini?')">
                                                <input type="hidden" name="action" value="hapus">
                                                <input type="hidden" name="id" value="<?= $kat['id'] ?>">
                                                <button type="submit" class="dropdown-item text-danger">
                                                    <i class="fas fa-trash me-2"></i>Hapus
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <h5 class="fw-semibold"><?= htmlspecialchars($kat['nama_kategori']) ?></h5>
                            <p class="text-muted small mb-3"><?= htmlspecialchars($kat['deskripsi'] ?? 'Tidak ada deskripsi') ?></p>
                            <span class="badge bg-light text-dark"><?= $kat['jumlah_buku'] ?> buku</span>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</main>

<!-- Modal Kategori -->
<div class="modal fade" id="modalKategori" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" id="formAction" value="tambah">
                <input type="hidden" name="id" id="kategoriId">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Kategori *</label>
                        <input type="text" name="nama_kategori" id="nama_kategori" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" id="deskripsi" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editKategori(kat) {
    document.getElementById('formAction').value = 'edit';
    document.getElementById('modalTitle').textContent = 'Edit Kategori';
    document.getElementById('kategoriId').value = kat.id;
    document.getElementById('nama_kategori').value = kat.nama_kategori;
    document.getElementById('deskripsi').value = kat.deskripsi || '';
    
    new bootstrap.Modal(document.getElementById('modalKategori')).show();
}

document.getElementById('modalKategori').addEventListener('hidden.bs.modal', function() {
    document.getElementById('formAction').value = 'tambah';
    document.getElementById('modalTitle').textContent = 'Tambah Kategori';
    this.querySelector('form').reset();
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
