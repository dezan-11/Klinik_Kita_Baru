<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('pasien')) redirect('../auth/login.php');

$user_id = $_SESSION['user_id'];
$stmt = mysqli_prepare($conn, "SELECT p.*, u.name, u.email, u.phone FROM patients p JOIN users u ON p.user_id = u.id WHERE p.user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$patient = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// SISTEM AUTO-FIX: Jika profil pasien tidak ditemukan (karena error pembuatan tabel sebelumnya), buat otomatis.
if (!$patient) {
    mysqli_query($conn, "INSERT INTO patients (user_id) VALUES ($user_id)");
    mysqli_stmt_execute($stmt); // Jalankan ulang query
    $patient = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); // Ambil datanya lagi
}

$patient_id = $patient['id'];
$profileIncomplete = !isPatientProfileComplete($user_id);

$total    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM bookings WHERE patient_id = $patient_id"))['total'];
$menunggu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM bookings WHERE patient_id = $patient_id AND status = 'menunggu'"))['total'];
$konfirm  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM bookings WHERE patient_id = $patient_id AND status = 'dikonfirmasi'"))['total'];

$bookings = mysqli_query($conn, "SELECT b.*, u.name as dokter_name, d.specialization, s.day_of_week, s.start_time, s.end_time 
    FROM bookings b 
    JOIN doctors d ON b.doctor_id = d.id 
    JOIN users u ON d.user_id = u.id 
    JOIN schedules s ON b.schedule_id = s.id 
    WHERE b.patient_id = $patient_id 
    ORDER BY b.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pasien – Klinik Kita</title>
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
        <span style="font-size:14px;color:var(--text-muted);font-weight:600;">Halo, <?= htmlspecialchars($_SESSION['name']) ?></span>
        <div style="width:40px;height:40px;border-radius:50%;background:var(--primary-light);display:flex;align-items:center;justify-content:center;font-weight:bold;color:var(--primary); border: 2px solid white; box-shadow: var(--shadow-sm);">
            <?= strtoupper(substr($_SESSION['name'], 0, 1)) ?>
        </div>
    </div>
</nav>

<div class="dashboard-wrapper">
    <div class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= strtoupper(substr($_SESSION['name'], 0, 1)) ?></div>
            <h4><?= htmlspecialchars($_SESSION['name']) ?></h4>
            <span style="background: var(--bg-main); padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 700; color: var(--text-muted); margin-top: 8px; display: inline-block;">Pasien Terdaftar</span>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="active"><i class="ph-bold ph-squares-four"></i> Dashboard</a></li>
            <li><a href="booking.php"><i class="ph-bold ph-calendar-plus"></i> Buat Reservasi</a></li>
            <li><a href="riwayat.php"><i class="ph-bold ph-clock-counter-clockwise"></i> Riwayat Medis</a></li>
            <li><a href="profil.php"><i class="ph-bold ph-user-circle"></i> Profil Saya</a></li>
            <li style="margin-top: auto; padding-top: 24px;"><a href="../auth/logout.php" class="danger"><i class="ph-bold ph-sign-out"></i> Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div style="background: linear-gradient(135deg, var(--primary), var(--secondary)); border-radius: var(--radius-xl); padding: 32px; color: white; margin-bottom: 32px; display: flex; align-items: center; justify-content: space-between; box-shadow: var(--shadow-lg);">
            <div>
                <h1 style="font-size: 28px; font-weight: 800; margin-bottom: 8px;">Selamat datang, <?= htmlspecialchars($patient['name']) ?>! 👋</h1>
                <p style="font-size: 15px; opacity: 0.9;">Bagaimana kondisi kesehatan Anda hari ini? Kami siap memberikan pelayanan terbaik.</p>
            </div>
            <div style="font-size: 72px; opacity: 0.2;">
                <i class="ph-fill ph-stethoscope"></i>
            </div>
        </div>

        <?php if ($profileIncomplete): ?>
        <div class="alert alert-warning" style="margin-bottom: 24px;">
            <strong>Profil belum lengkap.</strong> Silakan lengkapi data diri Anda di <a href="profil.php" style="font-weight:700;color:inherit;text-decoration:underline;">Profil Saya</a> sebelum membuat booking.
        </div>
        <?php endif; ?>

        <div class="stat-cards">
            <div class="stat-card">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div class="label">Total Reservasi</div>
                    <i class="ph-fill ph-calendar-check" style="font-size: 24px; color: var(--text-muted);"></i>
                </div>
                <div class="num"><?= $total ?></div>
            </div>
            <div class="stat-card" style="border-bottom: 4px solid #f59e0b;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div class="label">Menunggu</div>
                    <i class="ph-fill ph-hourglass" style="font-size: 24px; color: var(--text-muted);"></i>
                </div>
                <div class="num"><?= $menunggu ?></div>
            </div>
            <div class="stat-card" style="border-bottom: 4px solid #10b981;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div class="label">Dikonfirmasi</div>
                    <i class="ph-fill ph-check-circle" style="font-size: 24px; color: var(--text-muted);"></i>
                </div>
                <div class="num"><?= $konfirm ?></div>
            </div>
        </div>
    </div>
</div>
</body>
</html>