<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika sudah login
if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? '/perpustakaan/admin/dashboard.php' : '/perpustakaan/user/dashboard.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getConnection();
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Email dan password harus diisi!';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND status = 'aktif'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['foto_profil'] = $user['foto_profil'];
                
                // Log aktivitas
                require_once __DIR__ . '/../includes/functions.php';
                logAktivitas($conn, $user['id'], 'Login', 'Login berhasil');
                
                // Redirect berdasarkan role
                if ($user['role'] === 'admin') {
                    header('Location: /perpustakaan/admin/dashboard.php');
                } else {
                    header('Location: /perpustakaan/user/dashboard.php');
                }
                exit;
            } else {
                $error = 'Password salah!';
            }
        } else {
            $error = 'Email tidak terdaftar atau akun tidak aktif!';
        }
    }
    
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        
        /* Orange gradient background */
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #F97316 0%, #FB923C 50%, #FDBA74 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .login-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.2);
            overflow: hidden;
            max-width: 1000px;
            width: 100%;
            display: flex;
        }
        /* Dark gray sidebar */
        .login-left {
            background: linear-gradient(135deg, #1F2937 0%, #111827 100%);
            padding: 3rem;
            color: white;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .login-left h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        /* Orange icon */
        .login-left h1 i {
            color: #F97316;
        }
        .login-left p {
            color: #9CA3AF;
            line-height: 1.6;
        }
        .login-right {
            padding: 3rem;
            flex: 1;
        }
        .form-control {
            padding: 0.75rem 1rem;
            border-radius: 10px;
            border: 2px solid #E5E7EB;
        }
        /* Orange focus state */
        .form-control:focus {
            border-color: #F97316;
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
        }
        /* Orange login button */
        .btn-login {
            background: linear-gradient(135deg, #F97316 0%, #EA580C 100%);
            border: none;
            padding: 0.75rem;
            border-radius: 10px;
            font-weight: 600;
            color: white;
        }
        .btn-login:hover {
            background: linear-gradient(135deg, #EA580C 0%, #C2410C 100%);
            color: white;
        }
        /* Orange accent for stats */
        .login-left h3 {
            color: #F97316;
        }
        /* Orange link */
        a {
            color: #F97316;
        }
        a:hover {
            color: #EA580C;
        }
        .input-group-text {
            border: 2px solid #E5E7EB;
            border-right: none;
        }
        .input-group .form-control {
            border-left: none;
        }
        .form-check-input:checked {
            background-color: #F97316;
            border-color: #F97316;
        }
        @media (max-width: 768px) {
            .login-left { display: none; }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-left">
            <div>
                <h1><i class="fas fa-book-reader me-2"></i><?= SITE_NAME ?></h1>
                <p>Selamat datang di sistem perpustakaan digital. Kelola peminjaman buku dengan mudah dan cepat.</p>
                <hr style="border-color: #374151; margin: 2rem 0;">
                <div class="d-flex gap-4">
                    <div>
                        <h3 class="mb-0">1000+</h3>
                        <small class="text-white">Koleksi Buku</small>
                    </div>
                    <div>
                        <h3 class="mb-0">500+</h3>
                        <small class="text-white">Anggota Aktif</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="login-right">
            <h2 class="mb-1" style="color: #1F2937;">Masuk</h2>
            <p class="text-muted mb-4">Masuk ke akun Anda untuk melanjutkan</p>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            
            <?php if ($flash = getFlash()): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label" style="color: #374151;">Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-envelope" style="color: #F97316;"></i></span>
                        <input type="email" name="email" class="form-control border-start-0" placeholder="nama@email.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" style="color: #374151;">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock" style="color: #F97316;"></i></span>
                        <input type="password" name="password" class="form-control border-start-0" placeholder="Masukkan password" required>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remember">
                        <label class="form-check-label" for="remember" style="color: #6B7280;">Ingat saya</label>
                    </div>
                    <a href="#" class="text-decoration-none">Lupa password?</a>
                </div>
                <button type="submit" class="btn btn-login w-100 mb-3">
                    <i class="fas fa-sign-in-alt me-2"></i>Masuk
                </button>
            </form>
            
            <p class="text-center mb-0" style="color: #6B7280;">
                Belum punya akun? <a href="/perpustakaan/auth/register.php" class="text-decoration-none fw-semibold">Daftar sekarang</a>
            </p>
            
            <hr class="my-4">
            <p class="text-center small" style="color: #9CA3AF;">
                <strong style="color: #374151;">Demo Account:</strong><br>
                Admin: admin@perpustakaan.com<br>
                User: user@demo.com<br>
                Password: password
            </p>
        </div>
    </div>
</body>
</html>
