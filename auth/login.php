<?php
session_start();
require_once '../config/database.php';

if (isLoggedIn()) {
    if ($_SESSION['role'] == 'admin') redirect('../admin/dashboard.php');
    elseif ($_SESSION['role'] == 'dokter') redirect('../dokter/dashboard.php');
    else redirect('../pasien/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['email']   = $user['email'];

            if ($user['role'] == 'admin') redirect('../admin/dashboard.php');
            elseif ($user['role'] == 'dokter') redirect('../dokter/dashboard.php');
            else redirect('../pasien/dashboard.php');
        } else {
            $error = 'Email atau kata sandi salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – Klinik Kita</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>

<nav class="navbar">
    <a href="../index.php" class="navbar-brand">
        <div class="logo"><i class="ph-bold ph-heartbeat"></i></div>
        <span>Klinik Kita</span>
    </a>
    <a href="../index.php" class="btn btn-outline"><i class="ph-bold ph-arrow-left"></i> Kembali</a>
</nav>

<div class="auth-wrapper">
    <div class="auth-card">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="width: 56px; height: 56px; background: var(--primary-light); color: var(--primary); border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 32px; margin: 0 auto 16px;">
                <i class="ph-fill ph-user-circle"></i>
            </div>
            <h2>Selamat Datang Kembali</h2>
            <p class="subtitle" style="color: var(--text-muted);">Masukkan kredensial Anda untuk mengakses layanan kesehatan</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><i class="ph-bold ph-warning-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <div style="position: relative;">
                    <i class="ph-bold ph-envelope-simple" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                    <input type="email" name="email" id="email" placeholder="contoh@email.com" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" style="padding-left: 44px;" required>
                </div>
            </div>
            <div class="form-group">
                <label>Password</label>
                <div style="position: relative;">
                    <i class="ph-bold ph-lock-key" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                    <input type="password" name="password" id="password" placeholder="Masukkan kata sandi" style="padding-left: 44px;" required>
                </div>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
                <label style="display:flex;align-items:center;gap:8px;font-size:14px;color:var(--text-muted); cursor:pointer;">
                    <input type="checkbox" name="ingat"> Ingat saya
                </label>
                <a href="#" style="font-size:14px;color:var(--primary);text-decoration:none;font-weight:600;">Lupa sandi?</a>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Masuk ke Sistem <i class="ph-bold ph-sign-in"></i></button>
        </form>

        <div style="text-align: center; margin-top: 24px; font-size: 14px; color: var(--text-muted);">
            Belum punya akun pasien? <a href="register.php" style="color: var(--primary); font-weight: 700; text-decoration: none;">Daftar di sini</a>
        </div>
    </div>
</div>

</body>
</html>