<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('admin')) redirect('../auth/login.php');

$filter = isset($_GET['status']) ? $_GET['status'] : 'semua';

$where = $filter != 'semua' ? "WHERE b.status = '$filter'" : '';

$bookings = mysqli_query($conn, 
    "SELECT b.*, 
     up.name as pasien_name, 
     ud.name as dokter_name, 
     d.specialization,
     s.day_of_week, s.start_time, s.end_time
     FROM bookings b
     JOIN patients p ON b.patient_id = p.id
     JOIN users up ON p.user_id = up.id
     JOIN doctors d ON b.doctor_id = d.id
     JOIN users ud ON d.user_id = ud.id
     JOIN schedules s ON b.schedule_id = s.id
     $where
     ORDER BY b.created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Booking – Klinik Kita</title>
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
            <li><a href="kelola_booking.php" class="active"><i class="ph-bold ph-list-checks"></i> Kelola Booking</a></li>
            <li><a href="kelola_dokter.php"><i class="ph-bold ph-user-md"></i> Kelola Dokter</a></li>
            <li><a href="kelola_jadwal.php"><i class="ph-bold ph-calendar-gear"></i> Kelola Jadwal</a></li>
            <li><a href="kelola_pasien.php"><i class="ph-bold ph-users"></i> Kelola Pasien</a></li>
            <li style="margin-top: auto; padding-top: 24px;"><a href="../auth/logout.php" class="danger"><i class="ph-bold ph-sign-out"></i> Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="page-title">Kelola Reservasi</div>
        <div class="page-subtitle">Konfirmasi, filter, dan pantau seluruh data booking pemeriksaan pasien</div>

        <div style="display:flex; gap:12px; margin-bottom:32px; flex-wrap:wrap; background: rgba(255,255,255,0.6); padding: 16px; border-radius: var(--radius-xl); border: 1px solid rgba(255,255,255,0.8); box-shadow: var(--glass-shadow);">
            <?php foreach (['semua','menunggu','dikonfirmasi','ditolak','selesai','dibatalkan'] as $s): ?>
            <a href="?status=<?= $s ?>" class="btn <?= $filter == $s ? 'btn-primary' : 'btn-outline' ?>" 
               style="font-size:14px; padding:10px 24px; text-transform:capitalize; border-radius: var(--radius-md);">
                <?php 
                if($s == 'semua') echo '<i class="ph-bold ph-squares-four"></i> ';
                if($s == 'menunggu') echo '<i class="ph-bold ph-hourglass"></i> ';
                if($s == 'dikonfirmasi') echo '<i class="ph-bold ph-check-circle"></i> ';
                if($s == 'ditolak') echo '<i class="ph-bold ph-x-circle"></i> ';
                if($s == 'selesai') echo '<i class="ph-bold ph-flag-checkered"></i> ';
                echo ucfirst($s);
                ?>
            </a>
            <?php endforeach; ?>
        </div>

        <div class="table-card">
            <?php if (mysqli_num_rows($bookings) > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Pasien</th>
                            <th>Dokter & Spesialisasi</th>
                            <th>Tanggal Kunjungan</th>
                            <th>Waktu Praktik</th>
                            <th>Keluhan</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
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
                                <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;"><?= $b['day_of_week'] ?></div>
                            </td>
                            <td><div style="background: rgba(255,255,255,0.8); padding: 6px 12px; border-radius: 8px; display: inline-block; font-size: 14px; font-weight: 700; color: var(--text-main); border: 1px solid rgba(0,0,0,0.05);"><i class="ph-bold ph-clock"></i> <?= substr($b['start_time'],0,5) ?> – <?= substr($b['end_time'],0,5) ?></div></td>
                            <td><div style="max-width: 200px; font-size: 14px; color: var(--text-muted); font-weight: 500; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;"><?= $b['complaint'] ? htmlspecialchars($b['complaint']) : '<span style="color:#94a3b8; font-style: italic;">Tidak ada catatan</span>' ?></div></td>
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
                                    <a href="aksi_booking.php?id=<?= $b['id'] ?>&aksi=konfirmasi" class="btn btn-success" style="padding: 8px 14px; font-size: 13px;" onclick="return confirm('Konfirmasi reservasi ini?')"><i class="ph-bold ph-check"></i> Terima</a>
                                    <a href="aksi_booking.php?id=<?= $b['id'] ?>&aksi=tolak" class="btn btn-danger" style="padding: 8px 14px; font-size: 13px;" onclick="return confirm('Tolak reservasi ini?')"><i class="ph-bold ph-x"></i> Tolak</a>
                                </div>
                                <?php elseif ($b['status'] == 'dikonfirmasi'): ?>
                                <a href="aksi_booking.php?id=<?= $b['id'] ?>&aksi=selesai" class="btn btn-outline" style="padding: 8px 14px; font-size: 13px;" onclick="return confirm('Tandai kunjungan selesai?')"><i class="ph-bold ph-flag-checkered"></i> Selesai</a>
                                <?php else: ?>
                                <span style="color:var(--text-muted); font-size:13px; font-weight: 700;"><i class="ph-bold ph-minus"></i></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div style="text-align:center;padding:64px 20px;color:var(--text-muted);">
                <i class="ph-fill ph-tray" style="font-size: 64px; margin-bottom: 16px; opacity: 0.4;"></i>
                <p style="font-weight:700; font-size: 18px;">Tidak ada reservasi dengan kriteria status ini.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>