<?php
/**
 * Helper Functions
 */

require_once __DIR__ . '/../config/database.php';

// Format tanggal Indonesia
function formatTanggal($date, $format = 'd F Y') {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $timestamp = strtotime($date);
    $hari = date('d', $timestamp);
    $bln = (int)date('m', $timestamp);
    $tahun = date('Y', $timestamp);
    
    return "$hari {$bulan[$bln]} $tahun";
}

// Format rupiah
function formatRupiah($nominal) {
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

// Hitung denda
function hitungDenda($tanggal_harus_kembali, $tanggal_kembali = null) {
    $tgl_kembali = $tanggal_kembali ? strtotime($tanggal_kembali) : time();
    $tgl_harus = strtotime($tanggal_harus_kembali);
    
    if ($tgl_kembali > $tgl_harus) {
        $selisih = ceil(($tgl_kembali - $tgl_harus) / 86400);
        return $selisih * DENDA_PER_HARI;
    }
    return 0;
}

// Get rata-rata rating buku
function getRatingBuku($conn, $buku_id) {
    $sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_review 
            FROM rating_buku WHERE buku_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $buku_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    return [
        'rating' => round($result['avg_rating'] ?? 0, 1),
        'total' => $result['total_review']
    ];
}

// Buat notifikasi
function buatNotifikasi($conn, $user_id, $judul, $pesan, $tipe = 'info') {
    $sql = "INSERT INTO notifikasi (user_id, judul, pesan, tipe) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isss", $user_id, $judul, $pesan, $tipe);
    return $stmt->execute();
}

// Cek notifikasi pengingat pengembalian
function cekPengingatPengembalian($conn) {
    // Ambil peminjaman yang akan jatuh tempo dalam 2 hari
    $sql = "SELECT p.*, u.nama, b.judul 
            FROM peminjaman p 
            JOIN users u ON p.user_id = u.id 
            JOIN buku b ON p.buku_id = b.id 
            WHERE p.status = 'dipinjam' 
            AND p.tanggal_harus_kembali BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 2 DAY)";
    
    $result = $conn->query($sql);
    
    while ($row = $result->fetch_assoc()) {
        $judul = "Pengingat Pengembalian Buku";
        $pesan = "Buku '{$row['judul']}' harus dikembalikan pada " . formatTanggal($row['tanggal_harus_kembali']);
        
        // Cek apakah notifikasi sudah ada hari ini
        $cek = $conn->prepare("SELECT id FROM notifikasi WHERE user_id = ? AND judul = ? AND DATE(created_at) = CURDATE()");
        $cek->bind_param("is", $row['user_id'], $judul);
        $cek->execute();
        
        if ($cek->get_result()->num_rows == 0) {
            buatNotifikasi($conn, $row['user_id'], $judul, $pesan, 'warning');
        }
    }
    
    // Cek peminjaman yang sudah terlambat
    $sql2 = "SELECT p.*, u.nama, b.judul 
             FROM peminjaman p 
             JOIN users u ON p.user_id = u.id 
             JOIN buku b ON p.buku_id = b.id 
             WHERE p.status = 'dipinjam' 
             AND p.tanggal_harus_kembali < CURDATE()";
    
    $result2 = $conn->query($sql2);
    
    while ($row = $result2->fetch_assoc()) {
        // Update status jadi terlambat
        $conn->query("UPDATE peminjaman SET status = 'terlambat' WHERE id = {$row['id']}");
        
        $denda = hitungDenda($row['tanggal_harus_kembali']);
        $judul = "Peringatan Keterlambatan!";
        $pesan = "Buku '{$row['judul']}' sudah melewati batas pengembalian. Denda sementara: " . formatRupiah($denda);
        
        buatNotifikasi($conn, $row['user_id'], $judul, $pesan, 'danger');
    }
}

// Log aktivitas
function logAktivitas($conn, $user_id, $aktivitas, $detail = '') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $sql = "INSERT INTO log_aktivitas (user_id, aktivitas, detail, ip_address) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isss", $user_id, $aktivitas, $detail, $ip);
    $stmt->execute();
}

// Statistik untuk Dashboard Admin
function getStatistikAdmin($conn) {
    $stats = [];
    
    // Total Buku
    $result = $conn->query("SELECT COUNT(*) as total FROM buku");
    $stats['total_buku'] = $result->fetch_assoc()['total'];
    
    // Total User
    $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
    $stats['total_user'] = $result->fetch_assoc()['total'];
    
    // Buku Dipinjam
    $result = $conn->query("SELECT COUNT(*) as total FROM peminjaman WHERE status IN ('dipinjam', 'terlambat')");
    $stats['buku_dipinjam'] = $result->fetch_assoc()['total'];
    
    // Peminjaman Terlambat
    $result = $conn->query("SELECT COUNT(*) as total FROM peminjaman WHERE status = 'terlambat'");
    $stats['terlambat'] = $result->fetch_assoc()['total'];
    
    // Total Denda Terkumpul
    $result = $conn->query("SELECT SUM(denda) as total FROM peminjaman WHERE status = 'dikembalikan'");
    $stats['total_denda'] = $result->fetch_assoc()['total'] ?? 0;
    
    // Peminjaman Bulan Ini
    $result = $conn->query("SELECT COUNT(*) as total FROM peminjaman WHERE MONTH(tanggal_pinjam) = MONTH(CURDATE()) AND YEAR(tanggal_pinjam) = YEAR(CURDATE())");
    $stats['peminjaman_bulan_ini'] = $result->fetch_assoc()['total'];
    
    return $stats;
}

// Statistik untuk Dashboard User
function getStatistikUser($conn, $user_id) {
    $stats = [];
    
    // Buku Sedang Dipinjam
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM peminjaman WHERE user_id = ? AND status IN ('dipinjam', 'terlambat')");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['sedang_dipinjam'] = $stmt->get_result()->fetch_assoc()['total'];
    
    // Total Peminjaman
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM peminjaman WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['total_peminjaman'] = $stmt->get_result()->fetch_assoc()['total'];
    
    // Total Denda
    $stmt = $conn->prepare("SELECT SUM(denda) as total FROM peminjaman WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['total_denda'] = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    
    // Wishlist
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM wishlist WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['wishlist'] = $stmt->get_result()->fetch_assoc()['total'];
    
    // Notifikasi Belum Dibaca
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM notifikasi WHERE user_id = ? AND dibaca = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['notifikasi'] = $stmt->get_result()->fetch_assoc()['total'];
    
    return $stats;
}

// Render star rating
function renderStars($rating, $interactive = false, $name = 'rating') {
    $html = '<div class="star-rating">';
    for ($i = 1; $i <= 5; $i++) {
        if ($interactive) {
            $checked = $i == $rating ? 'checked' : '';
            $html .= "<input type='radio' name='{$name}' value='{$i}' id='star{$i}' {$checked}>";
            $html .= "<label for='star{$i}'><i class='fas fa-star'></i></label>";
        } else {
            $class = $i <= $rating ? 'fas fa-star text-warning' : 'far fa-star text-muted';
            $html .= "<i class='{$class}'></i>";
        }
    }
    $html .= '</div>';
    return $html;
}
