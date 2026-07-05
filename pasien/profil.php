<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('pasien')) redirect('../auth/login.php');

$user_id = $_SESSION['user_id'];

// Ambil data user & patient
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id"));
$patient = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM patients WHERE user_id = $user_id"));

$success = '';
$error = '';
$info = '';

if (isset($_GET['required'])) {
    $info = 'Silakan lengkapi profil Anda terlebih dahulu sebelum melakukan booking.';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name    = trim($_POST['name']);
    $phone   = trim($_POST['phone']);
    $dob     = $_POST['date_of_birth'];
    $gender  = $_POST['gender'];
    $address = trim($_POST['address']);

    if (empty($name)) {
        $error = 'Nama tidak boleh kosong.';
    } else {
        // Update users
        $stmt = mysqli_prepare($conn, "UPDATE users SET name = ?, phone = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $name, $phone, $user_id);
        mysqli_stmt_execute($stmt);

        // Update patients
        $stmt2 = mysqli_prepare($conn, "UPDATE patients SET date_of_birth = ?, gender = ?, address = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt2, "sssi", $dob, $gender, $address, $user_id);
        mysqli_stmt_execute($stmt2);

        $_SESSION['name'] = $name;
        $success = 'Profil berhasil diperbarui!';

        // Refresh data
        $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id"));
        $patient = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM patients WHERE user_id = $user_id"));
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya – Klinik Kita</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>

<nav class="navbar">
    <a href="../index.php" class="navbar-brand">
        <div class="logo"><i class="ph-bold ph-heartbeat"></i></div>
        <span>Klinik Kita</span>
    </a>
    <div style="display:flex;align-items:center;gap:12px;">
        <span style="font-size:13px;color:#64748B;">Halo, <?= htmlspecialchars($_SESSION['name']) ?></span>
        <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#2563EB,#0EA5E9);display:flex;align-items:center;justify-content:center;font-weight:800;color:white;font-size:13px;">
            <?= strtoupper(substr($_SESSION['name'], 0, 1)) ?>
        </div>
    </div>
</nav>

<div class="dashboard-wrapper">
    <div class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= strtoupper(substr($_SESSION['name'], 0, 1)) ?></div>
            <h4><?= htmlspecialchars($_SESSION['name']) ?></h4>
            <span>Pasien</span>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="ph-bold ph-squares-four"></i> Dashboard</a></li>
            <li><a href="booking.php"><i class="ph-bold ph-calendar-plus"></i> Buat Reservasi</a></li>
            <li><a href="riwayat.php"><i class="ph-bold ph-clock-counter-clockwise"></i> Riwayat Booking</a></li>
            <li><a href="profil.php" class="active"><i class="ph-bold ph-user-circle"></i> Profil Saya</a></li>
            <li><a href="../auth/logout.php" class="danger"><i class="ph-bold ph-sign-out"></i> Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="page-title">Profil Saya</div>
        <div class="page-subtitle">Kelola informasi data diri Anda</div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($info): ?>
        <div class="alert alert-warning"><?= $info ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <div class="profile-layout">

            <!-- KARTU PROFIL -->
            <div class="table-card" style="text-align:center;padding:32px;">
                <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,#2563EB,#0EA5E9);margin:0 auto 16px;display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:800;color:white;box-shadow:0 4px 20px rgba(37,99,235,0.3);">
                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                </div>
                <h3 style="font-size:18px;font-weight:700;color:#0F172A;margin-bottom:4px;"><?= htmlspecialchars($user['name']) ?></h3>
                <p style="font-size:13px;color:#64748B;margin-bottom:4px;"><?= htmlspecialchars($user['email']) ?></p>
                <span class="badge badge-primary">Pasien</span>
                <div style="margin-top:20px;padding-top:20px;border-top:1px solid #E2E8F0;text-align:left;">
                    <p style="font-size:12px;color:#94A3B8;margin-bottom:6px;">TELEPON</p>
                    <p style="font-size:14px;font-weight:600;color:#334155;"><?= $user['phone'] ?? '–' ?></p>
                    <p style="font-size:12px;color:#94A3B8;margin-top:12px;margin-bottom:6px;">TERDAFTAR SEJAK</p>
                    <p style="font-size:14px;font-weight:600;color:#334155;"><?= date('d M Y', strtotime($user['created_at'])) ?></p>
                </div>
            </div>

            <!-- FORM EDIT PROFIL -->
            <div class="table-card">
                <h3 style="margin-bottom:20px;">Edit Profil</h3>
                <form method="POST">
                    <div class="profile-form-grid">
                        <div class="form-group">
                            <label>Nama Lengkap *</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Nomor Telepon</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Tanggal Lahir</label>
                            <input type="date" name="date_of_birth" value="<?= $patient['date_of_birth'] ?? '' ?>">
                        </div>
                        <div class="form-group">
                            <label>Jenis Kelamin</label>
                            <select name="gender">
                                <option value="">-- Pilih --</option>
                                <option value="Laki-laki" <?= ($patient['gender'] ?? '') == 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                                <option value="Perempuan" <?= ($patient['gender'] ?? '') == 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="address" rows="3" placeholder="Masukkan alamat lengkap"><?= htmlspecialchars($patient['address'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled style="opacity:0.6;cursor:not-allowed;">
                        <small style="color:#94A3B8;font-size:12px;">Email tidak dapat diubah</small>
                    </div>
                    <div style="display:flex;gap:10px;margin-top:8px;">
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>