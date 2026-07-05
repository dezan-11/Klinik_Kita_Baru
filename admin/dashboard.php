<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('admin')) redirect('../auth/login.php');

$total_pasien  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM patients"))['total'];
$total_dokter  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM doctors WHERE is_active = 1"))['total'];
$total_menunggu= mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'menunggu'"))['total'];
$total_hari_ini= mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM bookings WHERE booking_date = CURDATE() AND status NOT IN ('ditolak', 'dibatalkan')"))['total'];

$bookings = mysqli_query($conn, "SELECT b.*, 
    up.name as pasien_name, 
    ud.name as dokter_name, 
    d.specialization,
    s.start_time, s.end_time
    FROM bookings b
    JOIN patients p ON b.patient_id = p.id
    JOIN users up ON p.user_id = up.id
    JOIN doctors d ON b.doctor_id = d.id
    JOIN users ud ON d.user_id = ud.id
    JOIN schedules s ON b.schedule_id = s.id
    WHERE b.status NOT IN ('ditolak', 'dibatalkan')
    ORDER BY b.created_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Klinik</title>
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
            <li><a href="dashboard.php" class="active"><i class="ph-bold ph-chart-pie-slice"></i> Dashboard Admin</a></li>
            <li><a href="kelola_booking.php"><i class="ph-bold ph-list-checks"></i> Kelola Booking</a></li>
            <li><a href="kelola_dokter.php"><i class="ph-bold ph-user-md"></i> Kelola Dokter</a></li>
            <li><a href="kelola_jadwal.php"><i class="ph-bold ph-calendar-gear"></i> Kelola Jadwal</a></li>
            <li><a href="kelola_pasien.php"><i class="ph-bold ph-users"></i> Kelola Pasien</a></li>
            <li style="margin-top: auto; padding-top: 24px;"><a href="../auth/logout.php" class="danger"><i class="ph-bold ph-sign-out"></i> Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div style="background: linear-gradient(135deg, var(--primary), var(--secondary)); border-radius: var(--radius-xl); padding: 32px 40px; color: white; margin-bottom: 32px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 16px 32px rgba(2, 132, 199, 0.25); border: 1px solid rgba(255,255,255,0.2);">
            <div>
                <h1 style="font-size: 32px; font-weight: 800; margin-bottom: 8px; letter-spacing: -1px;">Halo, Tim Admin! ⚡</h1>
                <p style="font-size: 16px; opacity: 0.9; font-weight: 500;">Pantau seluruh aktivitas operasional Klinik Kita hari ini.</p>
            </div>
            <div style="font-size: 80px; opacity: 0.15; transform: rotate(10deg);">
                <i class="ph-fill ph-shield-check"></i>
            </div>
        </div>

        <div class="stat-cards">
            <div class="stat-card" style="border-top: 4px solid var(--primary);">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div class="label">Total Pasien</div>
                    <div style="background: rgba(255,255,255,0.8); padding: 8px; border-radius: 12px;"><i class="ph-bold ph-users" style="font-size: 24px; color: var(--primary);"></i></div>
                </div>
                <div class="num primary"><?= $total_pasien ?></div>
            </div>
            <div class="stat-card" style="border-top: 4px solid #10b981;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div class="label">Dokter Aktif</div>
                    <div style="background: rgba(255,255,255,0.8); padding: 8px; border-radius: 12px;"><i class="ph-bold ph-user-md" style="font-size: 24px; color: #10b981;"></i></div>
                </div>
                <div class="num" style="color: #10b981;"><?= $total_dokter ?></div>
            </div>
            <div class="stat-card" style="border-top: 4px solid #f59e0b;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div class="label">Menunggu Persetujuan</div>
                    <div style="background: rgba(255,255,255,0.8); padding: 8px; border-radius: 12px;"><i class="ph-bold ph-bell-ringing" style="font-size: 24px; color: #f59e0b;"></i></div>
                </div>
                <div class="num" style="color: #f59e0b;"><?= $total_menunggu ?></div>
            </div>
            <div class="stat-card" style="border-top: 4px solid var(--text-muted);">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div class="label">Kunjungan Hari Ini</div>
                    <div style="background: rgba(255,255,255,0.8); padding: 8px; border-radius: 12px;"><i class="ph-bold ph-calendar-check" style="font-size: 24px; color: var(--text-muted);"></i></div>
                </div>
                <div class="num"><?= $total_hari_ini ?></div>
            </div>
        </div>

        <div class="table-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px; padding-bottom: 16px; border-bottom: 1px solid rgba(0,0,0,0.06);">
                <h3 style="font-size: 20px; display: flex; align-items: center; gap: 8px;"><i class="ph-bold ph-tray" style="color: var(--primary);"></i> Permintaan Reservasi Masuk</h3>
                <a href="kelola_booking.php" style="font-size:14px;color:var(--primary);text-decoration:none;font-weight:800; display: flex; align-items: center; gap: 4px;">Lihat Semua <i class="ph-bold ph-arrow-right"></i></a>
            </div>

            <?php if (mysqli_num_rows($bookings) > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Data Pasien</th>
                            <th>Jadwal Dokter</th>
                            <th>Waktu Reservasi</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($b = mysqli_fetch_assoc($bookings)): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 800; color: var(--text-main); font-size: 15px;"><?= htmlspecialchars($b['pasien_name']) ?></div>
                                <div style="font-size: 13px; color: var(--text-muted); margin-top: 2px;">ID: #PT-<?= str_pad($b['patient_id'], 4, '0', STR_PAD_LEFT) ?></div>
                            </td>
                            <td>
                                <div style="font-weight: 700; font-size: 15px;"><i class="ph-fill ph-stethoscope" style="color: var(--primary);"></i> <?= htmlspecialchars($b['dokter_name']) ?></div>
                                <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;"><?= $b['specialization'] ?></div>
                            </td>
                            <td>
                                <div style="font-weight: 700; font-size: 15px;"><?= date('d M Y', strtotime($b['booking_date'])) ?></div>
                                <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;"><i class="ph-bold ph-clock"></i> <?= substr($b['start_time'], 0, 5) ?> – <?= substr($b['end_time'], 0, 5) ?></div>
                            </td>
                            <td>
                                <?php
                                $status_key = normalizeBookingStatus($b['status']);
                                $badge = getBookingStatusBadge($status_key);
                                $label = getBookingStatusLabel($status_key);
                                ?>
                                <span class="badge <?= $badge ?>"><?= $label ?></span>
                            </td>
                            <td style="text-align: right;">
                                <?php if ($b['status'] == 'menunggu'): ?>
                                <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                    <a href="aksi_booking.php?id=<?= $b['id'] ?>&aksi=konfirmasi" class="btn btn-success" style="padding: 8px 14px; font-size: 13px;" onclick="return confirm('Konfirmasi booking ini?')"><i class="ph-bold ph-check"></i> Terima</a>
                                    <a href="aksi_booking.php?id=<?= $b['id'] ?>&aksi=tolak" class="btn btn-danger" style="padding: 8px 14px; font-size: 13px;" onclick="return confirm('Tolak booking ini?')"><i class="ph-bold ph-x"></i> Tolak</a>
                                </div>
                                <?php elseif ($b['status'] == 'dikonfirmasi'): ?>
                                <a href="aksi_booking.php?id=<?= $b['id'] ?>&aksi=selesai" class="btn btn-outline" style="padding: 8px 14px; font-size: 13px;" onclick="return confirm('Tandai kunjungan selesai?')"><i class="ph-bold ph-flag-checkered"></i> Selesaikan</a>
                                <?php else: ?>
                                <span style="color:var(--text-muted); font-size: 13px; font-weight: 700;"><i class="ph-bold ph-minus"></i></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div style="text-align:center;padding:40px;color:var(--text-muted);">
                <i class="ph-fill ph-inbox" style="font-size: 64px; margin-bottom: 16px; opacity: 0.4; color: var(--primary);"></i>
                <p style="font-weight: 700; font-size: 18px;">Belum ada aktivitas reservasi masuk.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>