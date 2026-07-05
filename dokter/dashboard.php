<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('dokter')) redirect('../auth/login.php');

$user_id = $_SESSION['user_id'];

// Ambil data dokter
$query_dokter = mysqli_query($conn, 
    "SELECT d.*, u.name, u.email, u.phone 
     FROM doctors d 
     JOIN users u ON d.user_id = u.id 
     WHERE d.user_id = $user_id");
$dokter = mysqli_fetch_assoc($query_dokter);

// SISTEM AUTO-FIX: Jika profil dokter belum ada, buat otomatis
if (!$dokter) {
    mysqli_query($conn, "INSERT INTO doctors (user_id, specialization, is_active) VALUES ($user_id, 'Dokter Umum', 1)");
    $query_dokter = mysqli_query($conn, "SELECT d.*, u.name, u.email, u.phone FROM doctors d JOIN users u ON d.user_id = u.id WHERE d.user_id = $user_id");
    $dokter = mysqli_fetch_assoc($query_dokter);
}

$doctor_id = $dokter['id'];

// Statistik
$pasien_hari_ini = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as total FROM bookings 
     WHERE doctor_id = $doctor_id 
     AND booking_date = CURDATE() 
     AND status = 'dikonfirmasi'"))['total'];

$pasien_bulan_ini = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as total FROM bookings 
     WHERE doctor_id = $doctor_id 
     AND MONTH(booking_date) = MONTH(CURDATE()) 
     AND status NOT IN ('ditolak', 'dibatalkan')"))['total'];

$selesai_hari_ini = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as total FROM bookings 
     WHERE doctor_id = $doctor_id 
     AND booking_date = CURDATE() 
     AND status = 'selesai'"))['total'];

// Daftar pasien hari ini
$pasien_list = mysqli_query($conn, 
    "SELECT b.*, up.name as pasien_name, s.start_time, s.end_time
     FROM bookings b
     JOIN patients p ON b.patient_id = p.id
     JOIN users up ON p.user_id = up.id
     JOIN schedules s ON b.schedule_id = s.id
     WHERE b.doctor_id = $doctor_id
     AND b.booking_date = CURDATE()
     AND b.status IN ('dikonfirmasi', 'selesai')
     ORDER BY s.start_time ASC");

// Proses tandai selesai
if (isset($_GET['selesai'])) {
    $booking_id = (int) $_GET['selesai'];
    mysqli_query($conn, "UPDATE bookings SET status = 'selesai' WHERE id = $booking_id AND doctor_id = $doctor_id");
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Dokter – Klinik Kita</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>

<nav class="navbar">
    <a href="../index.php" class="navbar-brand">
        <div class="logo"><i class="ph-bold ph-heartbeat"></i></div>
        <span>Klinik Kita <span style="font-size: 12px; background: rgba(16, 185, 129, 0.2); color: #047857; padding: 2px 8px; border-radius: 12px; vertical-align: middle; margin-left: 8px;">DOKTER</span></span>
    </a>
    <div style="display:flex;align-items:center;gap:12px;">
        <span style="font-size:14px;color:var(--text-muted);font-weight:700;">dr. <?= htmlspecialchars(substr($_SESSION['name'], 4)) ?></span>
        <div style="width:40px;height:40px;border-radius:12px;background:var(--success-bg);display:flex;align-items:center;justify-content:center;font-weight:bold;color:var(--success-text); border: 2px solid white; box-shadow: var(--glass-shadow);">
            <?= strtoupper(substr($_SESSION['name'], 4, 1)) ?>
        </div>
    </div>
</nav>

<div class="dashboard-wrapper">
    <div class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar" style="background:var(--success-bg);color:var(--success-text);border-radius:16px;">
                <?= strtoupper(substr($_SESSION['name'], 4, 1)) ?>
            </div>
            <h4><?= htmlspecialchars($_SESSION['name']) ?></h4>
            <span style="background: rgba(255,255,255,0.6); padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; color: var(--primary); margin-top: 8px; display: inline-block; border: 1px solid rgba(0,0,0,0.05);"><?= htmlspecialchars($dokter['specialization']) ?></span>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="active"><i class="ph-bold ph-squares-four"></i> Ruang Praktik</a></li>
            <li><a href="jadwal.php"><i class="ph-bold ph-calendar-check"></i> Jadwal Mendatang</a></li>
            <li><a href="riwayat.php"><i class="ph-bold ph-clock-counter-clockwise"></i> Riwayat Pasien</a></li>
            <li style="margin-top: auto; padding-top: 24px;"><a href="../auth/logout.php" class="danger"><i class="ph-bold ph-sign-out"></i> Selesai Praktik</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div style="background: linear-gradient(135deg, #0d9488, #0284c7); border-radius: var(--radius-xl); padding: 32px 40px; color: white; margin-bottom: 32px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 16px 32px rgba(13, 148, 136, 0.25); border: 1px solid rgba(255,255,255,0.2);">
            <div>
                <h1 style="font-size: 32px; font-weight: 800; margin-bottom: 8px; letter-spacing: -1px;">Selamat bertugas, <?= htmlspecialchars($_SESSION['name']) ?>! 🩺</h1>
                <p style="font-size: 16px; opacity: 0.9; font-weight: 500;">Semoga hari ini berjalan lancar. Berikut adalah ringkasan jadwal praktik Anda hari ini.</p>
            </div>
            <div style="font-size: 80px; opacity: 0.15; transform: rotate(15deg);">
                <i class="ph-fill ph-first-aid-kit"></i>
            </div>
        </div>

        <div class="stat-cards">
            <div class="stat-card" style="border-top: 4px solid var(--primary);">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div class="label">Antrean Hari Ini</div>
                    <div style="background: rgba(255,255,255,0.8); padding: 8px; border-radius: 12px;"><i class="ph-bold ph-users" style="font-size: 24px; color: var(--primary);"></i></div>
                </div>
                <div class="num primary"><?= $pasien_hari_ini ?></div>
            </div>
            <div class="stat-card" style="border-top: 4px solid var(--accent);">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div class="label">Total Pasien Bulan Ini</div>
                    <div style="background: rgba(255,255,255,0.8); padding: 8px; border-radius: 12px;"><i class="ph-bold ph-calendar-plus" style="font-size: 24px; color: var(--accent);"></i></div>
                </div>
                <div class="num" style="color: var(--accent);"><?= $pasien_bulan_ini ?></div>
            </div>
            <div class="stat-card" style="border-top: 4px solid var(--success);">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div class="label">Selesai Ditangani Hari Ini</div>
                    <div style="background: rgba(255,255,255,0.8); padding: 8px; border-radius: 12px;"><i class="ph-bold ph-check-circle" style="font-size: 24px; color: #10b981;"></i></div>
                </div>
                <div class="num success"><?= $selesai_hari_ini ?></div>
            </div>
        </div>

        <div class="table-card">
            <h3 style="margin-bottom: 24px; font-size: 20px; display: flex; align-items: center; gap: 8px;"><i class="ph-bold ph-list-dashes" style="color: var(--primary);"></i> Daftar Pasien Hari Ini</h3>

            <?php if (mysqli_num_rows($pasien_list) > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>No Antrean</th>
                            <th>Nama Pasien</th>
                            <th>Waktu Sesi</th>
                            <th>Keluhan Awal</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi Medis</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($p = mysqli_fetch_assoc($pasien_list)): ?>
                        <tr style="<?= $p['status'] == 'selesai' ? 'opacity:0.6; background: rgba(255,255,255,0.3);' : '' ?>">
                            <td><div style="font-size: 18px; font-weight: 800; color: var(--primary);">#<?= str_pad($no++, 2, '0', STR_PAD_LEFT) ?></div></td>
                            <td>
                                <div style="font-weight: 800; color: var(--text-main);"><?= htmlspecialchars($p['pasien_name']) ?></div>
                            </td>
                            <td><div style="background: rgba(255,255,255,0.8); padding: 6px 10px; border-radius: 8px; display: inline-block; font-size: 14px; font-weight: 700; color: var(--text-main); border: 1px solid rgba(0,0,0,0.05);"><i class="ph-bold ph-clock" style="color: var(--primary);"></i> <?= substr($p['start_time'],0,5) ?> – <?= substr($p['end_time'],0,5) ?></div></td>
                            <td><div style="max-width: 200px; font-size: 14px; color: var(--text-muted); font-weight: 500; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;"><?= $p['complaint'] ? htmlspecialchars($p['complaint']) : '<span style="color:#94a3b8; font-style: italic;">Tidak ada catatan</span>' ?></div></td>
                            <td>
                                <?php if ($p['status'] == 'selesai'): ?>
                                <span class="badge badge-secondary"><i class="ph-bold ph-check"></i> Selesai</span>
                                <?php else: ?>
                                <span class="badge badge-primary" style="animation: pulse 2s infinite;"><i class="ph-bold ph-spinner"></i> Berlangsung</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <?php if ($p['status'] == 'dikonfirmasi'): ?>
                                <a href="dashboard.php?selesai=<?= $p['id'] ?>" 
                                   class="btn btn-success" style="font-size:13px; padding:8px 16px;"
                                   onclick="return confirm('Tandai sesi konsultasi dengan pasien ini selesai?')">
                                   <i class="ph-bold ph-check-square"></i> Tandai Selesai
                                </a>
                                <?php else: ?>
                                <span style="color:var(--text-muted); font-size:13px; font-weight: 700;"><i class="ph-bold ph-check-circle"></i> Tuntas</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div style="text-align:center;padding:64px 20px;color:var(--text-muted);">
                <i class="ph-fill ph-coffee" style="font-size: 64px; margin-bottom: 16px; opacity: 0.5; color: var(--primary);"></i>
                <p style="font-weight:700; font-size: 18px; color: var(--text-main);">Belum ada jadwal pasien untuk hari ini.</p>
                <p style="font-size: 15px; margin-top: 8px;">Anda bisa beristirahat sejenak atau mengecek riwayat pasien.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>