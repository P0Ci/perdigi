<?php
$pageTitle = 'Kelola Buku - Admin';

// Muat session & database sebelum ada output agar header() dapat dipanggil tanpa warning
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$conn = getConnection();

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'tambah' || $action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $judul = trim($_POST['judul']);
        $penulis = trim($_POST['penulis']);
        $penerbit = trim($_POST['penerbit']);
        $tahun = (int)$_POST['tahun_terbit'];
        $isbn = trim($_POST['isbn']);
        $kategori = (int)$_POST['kategori_id'];
        $deskripsi = trim($_POST['deskripsi']);
        $stok = (int)$_POST['stok'];
        $rak = trim($_POST['rak_lokasi']);
        
        if ($action === 'tambah') {
            $stmt = $conn->prepare("INSERT INTO buku (judul, penulis, penerbit, tahun_terbit, isbn, kategori_id, deskripsi, stok, stok_tersedia, rak_lokasi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssisssiis", $judul, $penulis, $penerbit, $tahun, $isbn, $kategori, $deskripsi, $stok, $stok, $rak);
            $stmt->execute();
            setFlash('success', 'Buku berhasil ditambahkan!');
        } else {
            $stmt = $conn->prepare("UPDATE buku SET judul=?, penulis=?, penerbit=?, tahun_terbit=?, isbn=?, kategori_id=?, deskripsi=?, stok=?, rak_lokasi=? WHERE id=?");
            $stmt->bind_param("sssisssisi", $judul, $penulis, $penerbit, $tahun, $isbn, $kategori, $deskripsi, $stok, $rak, $id);
            $stmt->execute();
            setFlash('success', 'Buku berhasil diperbarui!');
        }
    } elseif ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM buku WHERE id = $id");
        setFlash('info', 'Buku berhasil dihapus.');
    }
    
    header('Location: /perpustakaan/admin/buku.php');
    exit;
}

// Ambil data buku
$bukuList = $conn->query("
    SELECT b.*, k.nama_kategori,
           (SELECT COUNT(*) FROM peminjaman WHERE buku_id = b.id AND status IN ('dipinjam', 'terlambat')) as sedang_dipinjam
    FROM buku b
    LEFT JOIN kategori k ON b.kategori_id = k.id
    ORDER BY b.created_at DESC
");

// Ambil kategori untuk form
$kategoriList = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");
$kategoriArr = [];
while ($k = $kategoriList->fetch_assoc()) {
    $kategoriArr[] = $k;
}
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>

<main class="main-content">
    <div class="top-navbar">
        <div class="d-flex align-items-center">
            <button class="btn btn-link sidebar-toggle d-lg-none me-2">
                <i class="fas fa-bars"></i>
            </button>
            <h5 class="mb-0 fw-semibold">Kelola Buku</h5>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalBuku">
            <i class="fas fa-plus me-1"></i> Tambah Buku
        </button>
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
                    <table class="table table-modern" id="tableBuku">
                        <thead>
                            <tr>
                                <th>Judul</th>
                                <th>Penulis</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                                <th>Dipinjam</th>
                                <th>Rak</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($buku = $bukuList->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($buku['judul']) ?></div>
                                        <small class="text-muted">ISBN: <?= htmlspecialchars($buku['isbn'] ?? '-') ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($buku['penulis']) ?></td>
                                    <td><span class="badge bg-primary bg-opacity-10 text-primary"><?= htmlspecialchars($buku['nama_kategori'] ?? '-') ?></span></td>
                                    <td><?= $buku['stok_tersedia'] ?>/<?= $buku['stok'] ?></td>
                                    <td><?= $buku['sedang_dipinjam'] ?></td>
                                    <td><?= htmlspecialchars($buku['rak_lokasi'] ?? '-') ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary me-1" onclick="editBuku(<?= htmlspecialchars(json_encode($buku)) ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus buku ini?')">
                                            <input type="hidden" name="action" value="hapus">
                                            <input type="hidden" name="id" value="<?= $buku['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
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

<!-- Modal Buku -->
<div class="modal fade" id="modalBuku" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" id="formAction" value="tambah">
                <input type="hidden" name="id" id="bukuId">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Buku</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Judul Buku *</label>
                            <input type="text" name="judul" id="judul" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">ISBN</label>
                            <input type="text" name="isbn" id="isbn" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Penulis *</label>
                            <input type="text" name="penulis" id="penulis" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Penerbit</label>
                            <input type="text" name="penerbit" id="penerbit" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tahun Terbit</label>
                            <input type="number" name="tahun_terbit" id="tahun_terbit" class="form-control" min="1900" max="<?= date('Y') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kategori</label>
                            <select name="kategori_id" id="kategori_id" class="form-select">
                                <option value="">Pilih Kategori</option>
                                <?php foreach ($kategoriArr as $kat): ?>
                                    <option value="<?= $kat['id'] ?>"><?= htmlspecialchars($kat['nama_kategori']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Lokasi Rak</label>
                            <input type="text" name="rak_lokasi" id="rak_lokasi" class="form-control" placeholder="A-01">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jumlah Stok *</label>
                            <input type="number" name="stok" id="stok" class="form-control" min="1" value="1" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" id="deskripsi" class="form-control" rows="3"></textarea>
                        </div>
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
function editBuku(buku) {
    document.getElementById('formAction').value = 'edit';
    document.getElementById('modalTitle').textContent = 'Edit Buku';
    document.getElementById('bukuId').value = buku.id;
    document.getElementById('judul').value = buku.judul;
    document.getElementById('penulis').value = buku.penulis;
    document.getElementById('penerbit').value = buku.penerbit || '';
    document.getElementById('tahun_terbit').value = buku.tahun_terbit || '';
    document.getElementById('isbn').value = buku.isbn || '';
    document.getElementById('kategori_id').value = buku.kategori_id || '';
    document.getElementById('deskripsi').value = buku.deskripsi || '';
    document.getElementById('stok').value = buku.stok;
    document.getElementById('rak_lokasi').value = buku.rak_lokasi || '';
    
    new bootstrap.Modal(document.getElementById('modalBuku')).show();
}

document.getElementById('modalBuku').addEventListener('hidden.bs.modal', function() {
    document.getElementById('formAction').value = 'tambah';
    document.getElementById('modalTitle').textContent = 'Tambah Buku';
    this.querySelector('form').reset();
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
