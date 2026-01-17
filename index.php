<?php
/**
 * Halaman Utama - Landing Page
 * Perpustakaan Digital
 */
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

// Redirect jika sudah login
if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? '/perpustakaan/admin/dashboard.php' : '/perpustakaan/user/dashboard.php'));
    exit;
}

$conn = getConnection();

// Ambil statistik
$totalBuku = $conn->query("SELECT COUNT(*) as c FROM buku")->fetch_assoc()['c'];
$totalAnggota = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'user'")->fetch_assoc()['c'];
$totalPeminjaman = $conn->query("SELECT COUNT(*) as c FROM peminjaman")->fetch_assoc()['c'];

// Ambil buku terbaru
$bukuTerbaru = $conn->query("
    SELECT b.*, k.nama_kategori,
           (SELECT AVG(rating) FROM rating_buku WHERE buku_id = b.id) as avg_rating
    FROM buku b
    LEFT JOIN kategori k ON b.kategori_id = k.id
    ORDER BY b.created_at DESC
    LIMIT 8
");

// Ambil kategori
$kategori = $conn->query("SELECT k.*, COUNT(b.id) as total_buku FROM kategori k LEFT JOIN buku b ON k.id = b.kategori_id GROUP BY k.id ORDER BY total_buku DESC LIMIT 6");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> - Sistem Perpustakaan Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        
        :root {
            --primary: #F97316;
            --primary-dark: #EA580C;
            --primary-light: #FDBA74;
            --dark: #1F2937;
            --gray: #6B7280;
            --gray-light: #9CA3AF;
            --light: #F9FAFB;
        }
        
        body {
            background: var(--light);
        }
        
        /* Navbar */
        .navbar {
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            padding: 1rem 0;
        }
        
        .navbar-brand {
            font-weight: 800;
            font-size: 1.5rem;
            color: var(--dark);
        }
        
        .navbar-brand i {
            color: var(--primary);
        }
        
        .nav-link {
            color: var(--gray);
            font-weight: 500;
            margin: 0 0.5rem;
        }
        
        .nav-link:hover {
            color: var(--primary);
        }
        
        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .btn-outline-primary {
            border-color: var(--primary);
            color: var(--primary);
        }
        
        .btn-outline-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #1F2937 0%, #111827 100%);
            padding: 6rem 0;
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 50%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            clip-path: polygon(20% 0, 100% 0, 100% 100%, 0 100%);
            opacity: 0.1;
        }
        
        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            color: white;
            line-height: 1.2;
        }
        
        .hero h1 span {
            color: var(--primary);
        }
        
        .hero p {
            color: var(--gray-light);
            font-size: 1.25rem;
            line-height: 1.8;
        }
        
        /* Stats */
        .stats-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border: 1px solid #E5E7EB;
        }
        
        .stats-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(249, 115, 22, 0.15);
            border-color: var(--primary-light);
        }
        
        .stats-card .icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background: rgba(249, 115, 22, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
            color: var(--primary);
        }
        
        .stats-card h3 {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }
        
        .stats-card p {
            color: var(--gray);
            margin: 0;
        }
        
        /* Section Titles */
        .section-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        
        .section-subtitle {
            color: var(--gray);
            font-size: 1.1rem;
        }
        
        /* Book Cards */
        .book-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border: 1px solid #E5E7EB;
            height: 100%;
        }
        
        .book-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(249, 115, 22, 0.15);
        }
        
        .book-card .book-cover {
            height: 200px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }
        
        .book-card .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .book-card .book-info {
            padding: 1.25rem;
        }
        
        .book-card .book-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.25rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .book-card .book-author {
            color: var(--gray);
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }
        
        .book-card .book-rating {
            color: var(--primary);
        }
        
        /* Category Cards */
        .category-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s;
            border: 1px solid #E5E7EB;
        }
        
        .category-card:hover {
            background: var(--primary);
            border-color: var(--primary);
        }
        
        .category-card:hover * {
            color: white !important;
        }
        
        .category-card i {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 0.75rem;
        }
        
        .category-card h6 {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }
        
        .category-card small {
            color: var(--gray);
        }
        
        /* Features */
        .feature-card {
            text-align: center;
            padding: 2rem;
        }
        
        .feature-card .icon {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            background: rgba(249, 115, 22, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            color: var(--primary);
        }
        
        .feature-card h5 {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.75rem;
        }
        
        .feature-card p {
            color: var(--gray);
            margin: 0;
        }
        
        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 5rem 0;
            text-align: center;
        }
        
        .cta-section h2 {
            color: white;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .cta-section p {
            color: rgba(255,255,255,0.9);
            font-size: 1.2rem;
            margin-bottom: 2rem;
        }
        
        .cta-section .btn {
            padding: 0.75rem 2rem;
            font-weight: 600;
        }
        
        /* Footer */
        footer {
            background: var(--dark);
            color: var(--gray-light);
            padding: 3rem 0;
        }
        
        footer h5 {
            color: white;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        footer a {
            color: var(--gray-light);
            text-decoration: none;
            transition: color 0.2s;
        }
        
        footer a:hover {
            color: var(--primary);
        }
        
        .footer-brand {
            font-size: 1.5rem;
            font-weight: 800;
            color: white;
        }
        
        .footer-brand i {
            color: var(--primary);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-book-reader me-2"></i><?= SITE_NAME ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="#beranda">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="#koleksi">Koleksi</a></li>
                    <li class="nav-item"><a class="nav-link" href="#fitur">Fitur</a></li>
                    <li class="nav-item"><a class="nav-link" href="#kategori">Kategori</a></li>
                </ul>
                <div class="d-flex gap-2">
                    <a href="/perpustakaan/auth/login.php" class="btn btn-outline-primary">Masuk</a>
                    <a href="/perpustakaan/auth/register.php" class="btn btn-primary">Daftar</a>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <section class="hero" id="beranda">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1>Jelajahi Dunia<br>Melalui <span>Buku</span></h1>
                    <p class="my-4">Temukan ribuan koleksi buku digital berkualitas. Pinjam, baca, dan kembangkan pengetahuanmu bersama perpustakaan digital kami.</p>
                    <div class="d-flex gap-3">
                        <a href="/perpustakaan/auth/register.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-rocket me-2"></i>Mulai Sekarang
                        </a>
                        <a href="#koleksi" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-book me-2"></i>Lihat Koleksi
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 d-none d-lg-block">
                    <div class="text-center">
                        <i class="fas fa-books fa-10x" style="color: rgba(249, 115, 22, 0.3);"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Stats Section -->
    <section class="py-5" style="margin-top: -60px;">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="icon"><i class="fas fa-book"></i></div>
                        <h3><?= number_format($totalBuku) ?>+</h3>
                        <p>Koleksi Buku</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="icon"><i class="fas fa-users"></i></div>
                        <h3><?= number_format($totalAnggota) ?>+</h3>
                        <p>Anggota Aktif</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="icon"><i class="fas fa-handshake"></i></div>
                        <h3><?= number_format($totalPeminjaman) ?>+</h3>
                        <p>Total Peminjaman</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Koleksi Buku -->
    <section class="py-5" id="koleksi">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Koleksi Terbaru</h2>
                <p class="section-subtitle">Temukan buku-buku terbaru yang bisa Anda pinjam</p>
            </div>
            <div class="row g-4">
                <?php while ($buku = $bukuTerbaru->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="book-card">
                            <div class="book-cover">
                                <?php if ($buku['cover'] && $buku['cover'] != 'default-book.jpg'): ?>
                                    <img src="/perpustakaan/assets/images/covers/<?= $buku['cover'] ?>" alt="<?= htmlspecialchars($buku['judul']) ?>">
                                <?php else: ?>
                                    <i class="fas fa-book"></i>
                                <?php endif; ?>
                            </div>
                            <div class="book-info">
                                <h6 class="book-title"><?= htmlspecialchars($buku['judul']) ?></h6>
                                <p class="book-author"><?= htmlspecialchars($buku['penulis']) ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="book-rating">
                                        <i class="fas fa-star"></i>
                                        <small><?= number_format($buku['avg_rating'] ?? 0, 1) ?></small>
                                    </div>
                                    <span class="badge" style="background: rgba(249, 115, 22, 0.1); color: #F97316;">
                                        <?= $buku['nama_kategori'] ?? 'Umum' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            <div class="text-center mt-4">
                <a href="/perpustakaan/auth/login.php" class="btn btn-primary btn-lg">
                    Lihat Semua Koleksi <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>
    
    <!-- Fitur -->
    <section class="py-5 bg-white" id="fitur">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Fitur Unggulan</h2>
                <p class="section-subtitle">Nikmati berbagai kemudahan dalam meminjam dan membaca buku</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon"><i class="fas fa-search"></i></div>
                        <h5>Pencarian Mudah</h5>
                        <p>Cari buku favorit Anda dengan cepat menggunakan fitur pencarian canggih</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon"><i class="fas fa-bell"></i></div>
                        <h5>Notifikasi Pengingat</h5>
                        <p>Dapatkan pengingat otomatis sebelum batas waktu pengembalian</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon"><i class="fas fa-star"></i></div>
                        <h5>Rating & Review</h5>
                        <p>Berikan penilaian dan ulasan untuk buku yang telah Anda baca</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon"><i class="fas fa-heart"></i></div>
                        <h5>Wishlist</h5>
                        <p>Simpan buku favorit ke dalam wishlist untuk dipinjam nanti</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon"><i class="fas fa-history"></i></div>
                        <h5>Riwayat Peminjaman</h5>
                        <p>Pantau semua aktivitas peminjaman dan pengembalian buku</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon"><i class="fas fa-mobile-alt"></i></div>
                        <h5>Responsif</h5>
                        <p>Akses perpustakaan dari perangkat apapun, kapanpun</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Kategori -->
    <section class="py-5" id="kategori">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Kategori Buku</h2>
                <p class="section-subtitle">Jelajahi berbagai kategori buku yang tersedia</p>
            </div>
            <div class="row g-4">
                <?php 
                $icons = ['fa-laptop-code', 'fa-flask', 'fa-landmark', 'fa-palette', 'fa-heart', 'fa-globe'];
                $i = 0;
                while ($kat = $kategori->fetch_assoc()): 
                ?>
                    <div class="col-md-4 col-lg-2">
                        <div class="category-card">
                            <i class="fas <?= $icons[$i % count($icons)] ?>"></i>
                            <h6><?= htmlspecialchars($kat['nama_kategori']) ?></h6>
                            <small><?= $kat['total_buku'] ?> Buku</small>
                        </div>
                    </div>
                <?php $i++; endwhile; ?>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2>Siap Untuk Mulai Membaca?</h2>
            <p>Daftar sekarang dan nikmati akses ke ribuan koleksi buku digital</p>
            <a href="/perpustakaan/auth/register.php" class="btn btn-light btn-lg">
                <i class="fas fa-user-plus me-2"></i>Daftar Gratis
            </a>
        </div>
    </section>
    
    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="footer-brand mb-3">
                        <i class="fas fa-book-reader me-2"></i><?= SITE_NAME ?>
                    </div>
                    <p>Sistem perpustakaan digital modern untuk mengelola peminjaman buku dengan mudah dan efisien.</p>
                </div>
                <div class="col-lg-2">
                    <h5>Menu</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#beranda">Beranda</a></li>
                        <li class="mb-2"><a href="#koleksi">Koleksi</a></li>
                        <li class="mb-2"><a href="#fitur">Fitur</a></li>
                        <li class="mb-2"><a href="#kategori">Kategori</a></li>
                    </ul>
                </div>
                <div class="col-lg-2">
                    <h5>Akun</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="/perpustakaan/auth/login.php">Masuk</a></li>
                        <li class="mb-2"><a href="/perpustakaan/auth/register.php">Daftar</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h5>Kontak</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fas fa-envelope me-2" style="color: #F97316;"></i> info@perpustakaan.com</li>
                        <li class="mb-2"><i class="fas fa-phone me-2" style="color: #F97316;"></i> (021) 1234-5678</li>
                        <li class="mb-2"><i class="fas fa-map-marker-alt me-2" style="color: #F97316;"></i> Jakarta, Indonesia</li>
                    </ul>
                </div>
            </div>
            <hr style="border-color: #374151; margin: 2rem 0;">
            <div class="text-center">
                <p class="mb-0">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
