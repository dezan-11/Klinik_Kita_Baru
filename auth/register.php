<?php
session_start();
require_once '../config/database.php';

if (isLoggedIn()) redirect('../index.php');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = 'Semua field wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = 'Email sudah terdaftar. Gunakan email lain.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            $stmt2 = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role, phone) VALUES (?, ?, ?, 'pasien', ?)");
            mysqli_stmt_bind_param($stmt2, "ssss", $name, $email, $hashed, $phone);

            if (mysqli_stmt_execute($stmt2)) {
                $user_id = mysqli_insert_id($conn);
                $stmt3 = mysqli_prepare($conn, "INSERT INTO patients (user_id) VALUES (?)");
                mysqli_stmt_bind_param($stmt3, "i", $user_id);
                mysqli_stmt_execute($stmt3);

                $success = 'Akun berhasil dibuat! Silakan login.';
            } else {
                $error = 'Terjadi kesalahan. Silakan coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar – Klinik Kita</title>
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
            <div style="width: 56px; height: 56px; background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 32px; margin: 0 auto 16px; box-shadow: 0 8px 16px rgba(14, 165, 233, 0.3);">
                <i class="ph-fill ph-identification-card"></i>
            </div>
            <h2>Buat Akun Pasien</h2>
            <p class="subtitle" style="color: var(--text-muted);">Lengkapi data diri Anda untuk mulai menggunakan layanan kami</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><i class="ph-bold ph-warning-circle" style="font-size: 20px;"></i> <?= $error ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="ph-bold ph-check-circle" style="font-size: 20px;"></i> 
            <div style="flex: 1;">
                <?= $success ?>
                <a href="login.php" style="display:block; font-weight:700; color:#065f46; margin-top:4px; text-decoration:none;">Klik di sini untuk login <i class="ph-bold ph-arrow-right"></i></a>
            </div>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Nama Lengkap <span style="color:red;">*</span></label>
                <div style="position: relative;">
                    <i class="ph-bold ph-user" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                    <input type="text" name="name" placeholder="Masukkan nama lengkap" value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>" style="padding-left: 44px;" required>
                </div>
            </div>
            <div class="form-group">
                <label>Email <span style="color:red;">*</span></label>
                <div style="position: relative; margin-bottom: 24px;">
                    <i class="ph-bold ph-envelope-simple" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                    <input type="email" name="email" placeholder="contoh@email.com" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" style="padding-left: 44px;" autocomplete="off" required>
                </div>
            </div>
            <div class="form-group">
                <label>Nomor Telepon <span style="color:red;">*</span></label>
                <div style="position: relative;">
                    <i class="ph-bold ph-phone" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                    <input type="tel" name="phone" placeholder="08xxxxxxxxxx" value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>" style="padding-left: 44px;" required>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Kata Sandi <span style="color:red;">*</span></label>
                    <div style="position: relative;">
                        <i class="ph-bold ph-lock-key" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                        <input type="password" name="password" placeholder="Min. 6 karakter" style="padding-left: 44px;" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Sandi <span style="color:red;">*</span></label>
                    <div style="position: relative;">
                        <i class="ph-bold ph-lock-key" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                        <input type="password" name="confirm_password" placeholder="Ulangi sandi" style="padding-left: 44px;" required>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 16px;">Daftar Sekarang <i class="ph-bold ph-user-plus"></i></button>
        </form>

        <div style="text-align: center; margin-top: 24px; font-size: 14px; color: var(--text-muted);">
            Sudah punya akun? <a href="login.php" style="color: var(--primary); font-weight: 700; text-decoration: none;">Masuk di sini</a>
        </div>
    </div>
</div>

</body>
</html>