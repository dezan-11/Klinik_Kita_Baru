<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('dokter')) redirect('../auth/login.php');

$user_id = $_SESSION['user_id'];
    
    $query_dokter = mysqli_query($conn, 
        "SELECT d.*, u.name FROM doctors d JOIN users u ON d.user_id = u.id WHERE d.user_id = $user_id");
    $dokter = mysqli_fetch_assoc($query_dokter);

    // SISTEM AUTO-FIX
    if (!$dokter) {
        mysqli_query($conn, "INSERT INTO doctors (user_id, specialization, is_active) VALUES ($user_id, 'Dokter Umum', 1)");
        $query_dokter = mysqli_query($conn, "SELECT d.*, u.name FROM doctors d JOIN users u ON d.user_id = u.id WHERE d.user_id = $user_id");
        $dokter = mysqli_fetch_assoc($query_dokter);
    }
    
    $doctor_id = $dokter['id'];

// Semua booking mendatang
$bookings = mysqli_query($conn, 
    "SELECT b.*, up.name as pasien_name, s.day_of_week, s.start_time, s.end_time
     FROM bookings b
     JOIN patients p ON b.patient_id = p.id
     JOIN users up ON p.user_id = up.id
     JOIN schedules s ON b.schedule_id = s.id
     WHERE b.doctor_id = $doctor_id
     AND b.booking_date >= CURDATE()
     AND b.status IN ('menunggu','dikonfirmasi')
     ORDER BY b.booking_date ASC, s.start_time ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Mendatang – Klinik Kita</title>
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
            <li><a href="dashboard.php"><i class="ph-bold ph-squares-four"></i> Ruang Praktik</a></li>
            <li><a href="jadwal.php" class="active"><i class="ph-bold ph-calendar-check"></i> Jadwal Mendatang</a></li>
            <li><a href="riwayat.php"><i class="ph-bold ph-clock-counter-clockwise"></i> Riwayat Pasien</a></li>
            <li style="margin-top: auto; padding-top: 24px;"><a href="../auth/logout.php" class="danger"><i class="ph-bold ph-sign-out"></i> Selesai Praktik</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="page-title">Jadwal Mendatang</div>
        <div class="page-subtitle">Daftar reservasi pasien yang akan datang pada hari ini dan selanjutnya</div>

        <div class="table-card">
            <?php if (mysqli_num_rows($bookings) > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal Kunjungan</th>
                            <th>Nama Pasien</th>
                            <th>Sesi Waktu</th>
                            <th>Keluhan Awal</th>
                            <th style="text-align: right;">Status Reservasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($b = mysqli_fetch_assoc($bookings)): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 800; color: var(--text-main); font-size: 15px;"><i class="ph-bold ph-calendar-blank" style="color: var(--primary);"></i> <?= date('d M Y', strtotime($b['booking_date'])) ?></div>
                                <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px; font-weight: 600;"><?= $b['day_of_week'] ?></div>
                            </td>
                            <td><div style="font-weight: 700; font-size: 15px; color: var(--text-main);"><?= htmlspecialchars($b['pasien_name']) ?></div></td>
                            <td><div style="background: rgba(255,255,255,0.8); padding: 6px 12px; border-radius: 8px; display: inline-block; font-size: 14px; font-weight: 700; color: var(--text-main); border: 1px solid rgba(0,0,0,0.05);"><i class="ph-bold ph-clock"></i> <?= substr($b['start_time'],0,5) ?> – <?= substr($b['end_time'],0,5) ?></div></td>
                            <td><div style="font-size: 14px; color: var(--text-muted); font-weight: 500;"><?= $b['complaint'] ? htmlspecialchars($b['complaint']) : '<span style="color:#94a3b8; font-style: italic;">Tidak ada catatan</span>' ?></div></td>
                            <td style="text-align: right;">
                                <?php if ($b['status'] == 'dikonfirmasi'): ?>
                                <span class="badge badge-success"><i class="ph-bold ph-check-circle"></i> Siap Dilayani</span>
                                <?php else: ?>
                                <span class="badge badge-warning"><i class="ph-bold ph-hourglass-high"></i> Menunggu Admin</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div style="text-align:center;padding:64px 20px;color:var(--text-muted);">
                <i class="ph-fill ph-calendar-check" style="font-size: 64px; margin-bottom: 16px; opacity: 0.4; color: var(--secondary);"></i>
                <p style="font-weight:700; font-size: 18px; color: var(--text-main);">Belum ada jadwal pasien mendatang.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>