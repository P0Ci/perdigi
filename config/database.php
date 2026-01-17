<?php
/**
 * Konfigurasi Database
 * Sesuaikan dengan pengaturan XAMPP Anda
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Kosong untuk XAMPP default
define('DB_NAME', 'perpustakaan');

// Koneksi Database
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Fungsi untuk escape string
function escape($conn, $string) {
    return $conn->real_escape_string($string);
}

// Fungsi untuk hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Fungsi untuk verifikasi password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Konfigurasi Umum
define('SITE_NAME', 'Perpustakaan Digital');
define('DENDA_PER_HARI', 1000); // Denda Rp 1.000 per hari
define('LAMA_PINJAM', 14); // 14 hari masa pinjam
define('MAX_PINJAM', 3); // Maksimal 3 buku dipinjam sekaligus
