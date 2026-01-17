<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    $conn = getConnection();
    logAktivitas($conn, $_SESSION['user_id'], 'Logout', 'Logout dari sistem');
    $conn->close();
}

session_destroy();
header('Location: /perpustakaan/auth/login.php');
exit;
