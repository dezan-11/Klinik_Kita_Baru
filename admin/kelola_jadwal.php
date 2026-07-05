<?php
session_start();
require_once '../config/database.php';
/** @var mysqli $conn */

if (!isLoggedIn() || !hasRole('admin')) redirect('../auth/login.php');

if (isset($_GET['toggle'])) {
    $id = (int) $_GET['toggle'];
    mysqli_query($conn, "UPDATE schedules SET is_available = !is_available WHERE id = $id");
    redirect('kelola_jadwal.php');
}

$jadwal_list = mysqli_query($conn, 
    "SELECT s.*, u.name as dokter_name, d.specialization
     FROM schedules s
     JOIN doctors d ON s.doctor_id = d.id
     JOIN users u ON d.user_id = u.id
     ORDER BY u.name ASC, 
     FIELD(s.day_of_week,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'),
     s.start_time ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Jadwal – Klinik Kita</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>

<nav class="navbar">
    <a href="../index.php" class="navbar-brand">
        <div class="logo"><i class="ph-bold ph-heartbeat"></i></div>
        <span>Klinik Kita <span style="font-size: 12px; background: rgba(239, 68, 68, 0.15); color: #b91c1c; padding: 2px 8px; border-radius: 12px; vertical-align: middle; margin-left: 8px;">ADMIN PANEL</span></span>
    </a>
    <div style="display:flex;align-items:center;gap:12px;">
        <span style="font-size:14px;color:var(--text-muted);font-weight:700;">Administrator</span>
        <div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg, var(--primary), var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:bold;color:white; border: 2px solid rgba(255,255,255,0.5); box-shadow: var(--glass-shadow);">A</div>
    </div>
</nav>

<div class="dashboard-wrapper">
    <div class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar" style="background: linear-gradient(135deg, var(--primary), var(--secondary)); box-shadow: 0 8px 24px rgba(2, 132, 199, 0.3);">A</div>
            <h4><?= htmlspecialchars($_SESSION['name']) ?></h4>
            <span style="background: rgba(255,255,255,0.6); padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; color: var(--primary); margin-top: 8px; display: inline-block; border: 1px solid rgba(0,0,0,0.05);">Super Admin</span>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="ph-bold ph-chart-pie-slice"></i> Dashboard Admin</a></li>
            <li><a href="kelola_booking.php"><i class="ph-bold ph-list-checks"></i> Kelola Booking</a></li>
            <li><a href="kelola_dokter.php"><i class="ph-bold ph-user-md"></i> Kelola Dokter</a></li>
            <li><a href="kelola_jadwal.php" class="active"><i class="ph-bold ph-calendar-gear"></i> Kelola Jadwal</a></li>
            <li><a href="kelola_pasien.php"><i class="ph-bold ph-users"></i> Kelola Pasien</a></li>
            <li style="margin-top: auto; padding-top: 24px;"><a href="../auth/logout.php" class="danger"><i class="ph-bold ph-sign-out"></i> Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="page-title">Atur Jadwal Praktik</div>
        <div class="page-subtitle">Konfigurasi batas kuota harian kunjungan pasien serta ketersediaan sesi dokter</div>

        <div class="table-card">
            <?php if (mysqli_num_rows($jadwal_list) > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Dokter</th>
                            <th>Hari</th>
                            <th>Jam Operasional</th>
                            <th>Batas Kuota</th>
                            <th>Status Ketersediaan</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($j = mysqli_fetch_assoc($jadwal_list)): ?>
                        <tr>
                            <td><div style="font-weight: 800; color: var(--primary);"><?= $no++ ?></div></td>
                            <td>
                                <div style="font-weight: 800; font-size: 15px; color: var(--text-main);"><i class="ph-fill ph-stethoscope" style="color: var(--primary);"></i> <?= htmlspecialchars($j['dokter_name']) ?></div>
                                <div style="font-size: 13px; color: var(--text-muted); margin-top:2px; font-weight: 600;"><?= htmlspecialchars($j['specialization']) ?></div>
                            </td>
                            <td><div style="font-weight: 700; font-size: 15px; color: var(--text-main);"><?= $j['day_of_week'] ?></div></td>
                            <td><div style="background: rgba(255,255,255,0.8); padding: 6px 12px; border-radius: 8px; display: inline-block; font-size: 14px; font-weight: 800; color: var(--primary); border: 1px solid rgba(0,0,0,0.05);"><i class="ph-bold ph-clock"></i> <?= substr($j['start_time'],0,5) ?> – <?= substr($j['end_time'],0,5) ?></div></td>
                            <td><span style="font-weight: 700; font-size: 14px; color: var(--text-main);"><i class="ph-bold ph-users-three"></i> Max <?= $j['max_patients'] ?> pasien</span></td>
                            <td>
                                <?php if ($j['is_available']): ?>
                                <span class="badge badge-success">Buka (Tersedia)</span>
                                <?php else: ?>
                                <span class="badge badge-danger">Tutup (Penuh)</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <a href="?toggle=<?= $j['id'] ?>" 
                                   class="btn <?= $j['is_available'] ? 'btn-danger' : 'btn-success' ?>"
                                   style="font-size:13px; padding:8px 16px;"
                                   onclick="return confirm('Ubah ketersediaan jadwal praktik ini?')">
                                    <?= $j['is_available'] ? '<i class="ph-bold ph-lock"></i> Tutup Slot' : '<i class="ph-bold ph-lock-open"></i> Buka Slot' ?>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div style="text-align:center;padding:64px 20px;color:var(--text-muted);">
                <i class="ph-fill ph-calendar-blank" style="font-size: 64px; margin-bottom: 16px; opacity: 0.4;"></i>
                <p style="font-weight:700; font-size: 18px;">Belum ada jadwal dokter yang terdaftar.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>