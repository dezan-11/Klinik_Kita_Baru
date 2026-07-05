<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('admin')) redirect('../auth/login.php');

if (isset($_GET['toggle'])) {
    $id = (int) $_GET['toggle'];
    mysqli_query($conn, "UPDATE doctors SET is_active = !is_active WHERE id = $id");
    redirect('kelola_dokter.php');
}

$dokter_list = mysqli_query($conn, 
    "SELECT d.*, u.name, u.email, u.phone,
     (SELECT COUNT(*) FROM schedules s WHERE s.doctor_id = d.id) as total_jadwal,
     (SELECT COUNT(*) FROM bookings b WHERE b.doctor_id = d.id) as total_booking
     FROM doctors d
     JOIN users u ON d.user_id = u.id
     ORDER BY u.name ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Dokter – Klinik Kita</title>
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
            <li><a href="kelola_dokter.php" class="active"><i class="ph-bold ph-user-md"></i> Kelola Dokter</a></li>
            <li><a href="kelola_jadwal.php"><i class="ph-bold ph-calendar-gear"></i> Kelola Jadwal</a></li>
            <li><a href="kelola_pasien.php"><i class="ph-bold ph-users"></i> Kelola Pasien</a></li>
            <li style="margin-top: auto; padding-top: 24px;"><a href="../auth/logout.php" class="danger"><i class="ph-bold ph-sign-out"></i> Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="page-title">Manajemen Dokter</div>
        <div class="page-subtitle">Pantau status keaktifan, total penugasan, dan spesialisasi dokter praktik</div>

        <div class="table-card">
            <?php if (mysqli_num_rows($dokter_list) > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Dokter</th>
                            <th>Spesialisasi</th>
                            <th>Kontak & Email</th>
                            <th>Alokasi Jadwal</th>
                            <th>Total Booking</th>
                            <th>Status Medis</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($d = mysqli_fetch_assoc($dokter_list)): ?>
                        <tr>
                            <td><div style="font-weight: 800; color: var(--primary);"><?= $no++ ?></div></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:14px;">
                                    <div style="width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg, var(--primary), var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:800;color:white;font-size:16px;box-shadow:0 4px 10px rgba(2, 132, 199, 0.3);">
                                        <?= strtoupper(substr($d['name'], 4, 1)) ?>
                                    </div>
                                    <div style="font-weight: 800; font-size: 15px; color: var(--text-main);"><?= htmlspecialchars($d['name']) ?></div>
                                </div>
                            </td>
                            <td><span style="font-weight: 700; color: var(--text-main); background: rgba(255,255,255,0.6); padding: 4px 12px; border-radius: 20px; border: 1px solid rgba(0,0,0,0.05);"><?= htmlspecialchars($d['specialization']) ?></span></td>
                            <td>
                                <div style="font-size: 14px; color: var(--text-main); font-weight:700;"><?= htmlspecialchars($d['email']) ?></div>
                                <div style="font-size: 13px; color: var(--text-muted); margin-top:2px;"><i class="ph-bold ph-phone"></i> <?= $d['phone'] ?? '–' ?></div>
                            </td>
                            <td><span class="badge badge-primary"><i class="ph-bold ph-calendar"></i> <?= $d['total_jadwal'] ?> Jadwal</span></td>
                            <td><span class="badge badge-secondary"><i class="ph-bold ph-hash"></i> <?= $d['total_booking'] ?> Pasien</span></td>
                            <td>
                                <?php if ($d['is_active']): ?>
                                <span class="badge badge-success"><i class="ph-fill ph-circle" style="font-size:8px; vertical-align:middle; margin-right:4px;"></i> Aktif Praktik</span>
                                <?php else: ?>
                                <span class="badge badge-danger"><i class="ph-fill ph-circle" style="font-size:8px; vertical-align:middle; margin-right:4px;"></i> Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <a href="?toggle=<?= $d['id'] ?>" class="btn <?= $d['is_active'] ? 'btn-danger' : 'btn-primary' ?>" 
                                   style="font-size:13px; padding:8px 16px;"
                                   onclick="return confirm('Ubah status keaktifan dr. <?= htmlspecialchars(substr($d['name'], 4)) ?>?')">
                                    <?= $d['is_active'] ? '<i class="ph-bold ph-user-minus"></i> Nonaktifkan' : '<i class="ph-bold ph-user-plus"></i> Aktifkan' ?>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div style="text-align:center;padding:64px 20px;color:var(--text-muted);">
                <i class="ph-fill ph-user-md" style="font-size: 64px; margin-bottom: 16px; opacity: 0.4;"></i>
                <p style="font-weight:700; font-size: 18px;">Belum ada data dokter terdaftar di sistem.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>