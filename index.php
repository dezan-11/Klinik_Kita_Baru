<?php
session_start();
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') header("Location: admin/dashboard.php");
    elseif ($_SESSION['role'] == 'dokter') header("Location: dokter/dashboard.php");
    else header("Location: pasien/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klinik Kita - Layanan Kesehatan Digital</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        /* Khusus halaman depan agar lebih menonjol */
        .hero {
            padding: 120px 5%; display: flex; align-items: center; justify-content: space-between; gap: 60px; min-height: calc(100vh - 76px);
        }
        .hero-text h1 { font-size: 56px; font-weight: 800; line-height: 1.1; margin-bottom: 24px; letter-spacing: -1.5px; }
        .hero-text h1 span { background: linear-gradient(135deg, var(--primary), var(--secondary)); background-clip: text; -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .hero-text p { font-size: 18px; color: var(--text-muted); margin-bottom: 40px; max-width: 500px; font-weight: 500; }
        .section { padding: 100px 5%; }
        .section-title { font-size: 36px; font-weight: 800; text-align: center; margin-bottom: 16px; letter-spacing: -0.5px; }
        .section-subtitle { font-size: 18px; color: var(--text-muted); text-align: center; margin-bottom: 64px; }
        .footer { background: var(--glass-bg); backdrop-filter: blur(24px); border-top: 1px solid var(--glass-border); padding: 32px 5%; text-align: center; font-weight: 600; color: var(--text-muted); }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="navbar-brand">
        <div class="logo"><i class="ph-bold ph-heartbeat"></i></div>
        <span>Klinik Kita</span>
    </a>
    <ul class="navbar-menu">
        <li><a href="#beranda">Beranda</a></li>
        <li><a href="#dokter">Dokter Spesialis</a></li>
        <li><a href="#cara-kerja">Cara Kerja</a></li>
    </ul>
    <div class="navbar-actions">
        <a href="auth/login.php" class="btn btn-outline"><i class="ph-bold ph-sign-in"></i> Masuk</a>
        <a href="auth/register.php" class="btn btn-primary">Daftar <i class="ph-bold ph-arrow-right"></i></a>
    </div>
</nav>

<section class="hero" id="beranda">
    <div class="hero-text">
        <div class="hero-badge">
            <i class="ph-fill ph-star"></i> Layanan Kesehatan Terpercaya
        </div>
        <h1>Booking Dokter <span>Mudah & Cepat</span> Tanpa Antrian</h1>
        <p>Akses layanan kesehatan terbaik dalam genggaman Anda. Pilih dokter, tentukan jadwal, dan dapatkan kepastian kunjungan secara *real-time*.</p>
        <div class="hero-actions">
            <a href="auth/register.php" class="btn btn-primary">Buat Reservasi <i class="ph-bold ph-calendar-plus"></i></a>
            <a href="#dokter" class="btn btn-outline">Lihat Dokter</a>
        </div>
    </div>
    <div class="hero-visual">
        <i class="ph-fill ph-first-aid"></i>
    </div>
</section>

<section class="section" id="dokter">
    <div class="section-title">Dokter Spesialis Kami</div>
    <div class="section-subtitle">Didukung oleh tenaga medis profesional dan berpengalaman di bidangnya</div>
    <div class="doctor-grid">
        <?php
        require_once 'config/database.php';
        $query = "SELECT u.name, d.specialization FROM doctors d 
                  JOIN users u ON d.user_id = u.id 
                  WHERE d.is_active = 1 LIMIT 3";
        $result = mysqli_query($conn, $query);
        while ($row = mysqli_fetch_assoc($result)):
            $inisial = strtoupper(substr($row['name'], 4, 1));
        ?>
        <div class="card doctor-card">
            <div class="doctor-avatar">
                <?= $inisial ?>
            </div>
            <h3><?= htmlspecialchars($row['name']) ?></h3>
            <p><?= htmlspecialchars($row['specialization']) ?></p>
            <a href="auth/register.php" class="btn btn-outline btn-block">Pilih Jadwal <i class="ph-bold ph-caret-right"></i></a>
        </div>
        <?php endwhile; ?>
    </div>
</section>

<section class="section" id="cara-kerja" style="background: rgba(255,255,255,0.3);">
    <div class="section-title">Cara Kerja Sistem</div>
    <div class="section-subtitle">Hanya butuh 3 langkah sederhana untuk memastikan kesehatan Anda</div>
    <div class="steps-grid">
        <div class="step">
            <div class="step-icon step-icon-primary">
                <i class="ph-fill ph-user-circle-plus"></i>
            </div>
            <h3>1. Buat Akun</h3>
            <p>Daftarkan diri Anda untuk merekam riwayat medis secara aman dan privat.</p>
        </div>
        <div class="step">
            <div class="step-icon step-icon-secondary">
                <i class="ph-fill ph-calendar"></i>
            </div>
            <h3>2. Pilih Jadwal</h3>
            <p>Tentukan dokter dan pilih waktu kunjungan yang paling sesuai untuk Anda.</p>
        </div>
        <div class="step">
            <div class="step-icon step-icon-accent">
                <i class="ph-fill ph-check-circle"></i>
            </div>
            <h3>3. Konfirmasi</h3>
            <p>Datang ke klinik sesuai jadwal yang telah dikonfirmasi oleh sistem admin.</p>
        </div>
    </div>
</section>

<footer class="footer">
    <p>© 2026 Klinik Kita. Dibangun dengan <i class="ph-fill ph-heart" style="color: var(--primary);"></i> untuk Indonesia yang lebih sehat.</p>
</footer>

</body>
</html>