<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('admin')) redirect('../auth/login.php');

$pasien_list = mysqli_query($conn, 
    "SELECT u.*, p.date_of_birth, p.gender, p.address,
     (SELECT COUNT(*) FROM bookings b JOIN patients pt ON b.patient_id = pt.id WHERE pt.user_id = u.id) as total_booking
     FROM users u
     LEFT JOIN patients p ON p.user_id = u.id
     WHERE u.role = 'pasien'
     ORDER BY u.created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pasien – Klinik Kita</title>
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
            <li><a href="kelola_jadwal.php"><i class="ph-bold ph-calendar-gear"></i> Kelola Jadwal</a></li>
            <li><a href="kelola_pasien.php" class="active"><i class="ph-bold ph-users"></i> Kelola Pasien</a></li>
            <li style="margin-top: auto; padding-top: 24px;"><a href="../auth/logout.php" class="danger"><i class="ph-bold ph-sign-out"></i> Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="page-title">Data Pasien Terdaftar</div>
        <div class="page-subtitle">Daftar lengkap seluruh rekam akun pasien yang menggunakan platform online Klinik Kita</div>

        <div class="table-card">
            <?php if (mysqli_num_rows($pasien_list) > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Lengkap</th>
                            <th>Kontak Email & Telepon</th>
                            <th>Gender</th>
                            <th>Intensitas Booking</th>
                            <th>Tanggal Registrasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($p = mysqli_fetch_assoc($pasien_list)): ?>
                        <tr>
                            <td><div style="font-weight: 800; color: var(--primary);"><?= $no++ ?></div></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:14px;">
                                    <div style="width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg, var(--primary), var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:800;color:white;font-size:16px;box-shadow:0 4px 10px rgba(2, 132, 199, 0.3);">
                                        <?= strtoupper(substr($p['name'], 0, 1)) ?>
                                    </div>
                                    <div style="font-weight: 800; font-size: 15px; color: var(--text-main);"><?= htmlspecialchars($p['name']) ?></div>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 15px; font-weight: 700; color: var(--text-main);"><?= htmlspecialchars($p['email']) ?></div>
                                <div style="font-size: 13px; color: var(--text-muted); margin-top:2px;"><i class="ph-bold ph-phone"></i> <?= $p['phone'] ?? '–' ?></div>
                            </td>
                            <td><span style="font-weight: 700; color: var(--text-main);"><?= $p['gender'] ?? '<span style="color:#94a3b8; font-weight:500; font-style:italic;">Belum diisi</span>' ?></span></td>
                            <td><span class="badge badge-primary"><i class="ph-bold ph-calendar-check"></i> <?= $p['total_booking'] ?> Kali Booking</span></td>
                            <td><div style="font-size: 14px; font-weight: 700; color: var(--text-muted);"><i class="ph-bold ph-clock"></i> <?= date('d M Y', strtotime($p['created_at'])) ?></div></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div style="text-align:center;padding:64px 20px;color:var(--text-muted);">
                <i class="ph-fill ph-users" style="font-size: 64px; margin-bottom: 16px; opacity: 0.4;"></i>
                <p style="font-weight:700; font-size: 18px;">Belum ada data pasien terdaftar.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>