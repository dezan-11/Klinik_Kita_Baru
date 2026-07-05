<?php
session_start();
require_once '../config/database.php';
/** @var mysqli $conn */

if (!isLoggedIn() || !hasRole('pasien')) redirect('../auth/login.php');

$user_id = $_SESSION['user_id'];
$patient = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM patients WHERE user_id = $user_id"));
$patient_id = $patient['id'];

// Filter status
$filter = isset($_GET['status']) ? $_GET['status'] : 'semua';
$allowed_filters = ['semua','menunggu','dikonfirmasi','ditolak','selesai','dibatalkan'];
if (!in_array($filter, $allowed_filters, true)) {
    $filter = 'semua';
}
$where = $filter != 'semua' ? "AND b.status = '$filter'" : '';

$riwayat = mysqli_query($conn, 
    "SELECT b.*, u.name as dokter_name, d.specialization, s.day_of_week, s.start_time, s.end_time
     FROM bookings b
     JOIN doctors d ON b.doctor_id = d.id
     JOIN users u ON d.user_id = u.id
     JOIN schedules s ON b.schedule_id = s.id
     WHERE b.patient_id = $patient_id $where
     ORDER BY b.created_at DESC");

$message = $_SESSION['booking_message'] ?? '';
$message_type = $_SESSION['booking_message_type'] ?? 'success';
unset($_SESSION['booking_message'], $_SESSION['booking_message_type']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Booking – Klinik Kita</title>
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
            <li><a href="riwayat.php" class="active"><i class="ph-bold ph-clock-counter-clockwise"></i> Riwayat Booking</a></li>
            <li><a href="profil.php"><i class="ph-bold ph-user-circle"></i> Profil Saya</a></li>
            <li><a href="../auth/logout.php" class="danger"><i class="ph-bold ph-sign-out"></i> Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="page-title">Riwayat Booking</div>
        <div class="page-subtitle">Semua riwayat reservasi Anda</div>

        <?php if ($message): ?>
        <div class="alert alert-<?= htmlspecialchars($message_type) ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- FILTER -->
        <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
            <?php foreach (['semua','menunggu','dikonfirmasi','ditolak','selesai','dibatalkan'] as $s): ?>
            <a href="?status=<?= $s ?>" class="btn <?= $filter == $s ? 'btn-primary' : 'btn-outline' ?>"
               style="font-size:12px;padding:6px 16px;">
                <?= ucfirst($s) ?>
            </a>
            <?php endforeach; ?>
        </div>

        <div class="table-card">
            <p class="table-scroll-hint">← Geser ke kanan untuk melihat kolom lainnya →</p>
            <?php if (mysqli_num_rows($riwayat) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Dokter</th>
                        <th>Spesialisasi</th>
                        <th>Hari</th>
                        <th>Waktu</th>
                        <th>Keluhan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = mysqli_fetch_assoc($riwayat)):
                        $status_key = normalizeBookingStatus($r['status']);
                        $badge = getBookingStatusBadge($status_key);
                        $label = getBookingStatusLabel($status_key);
                    ?>
                    <tr>
                        <td><?= date('d M Y', strtotime($r['booking_date'])) ?></td>
                        <td><?= htmlspecialchars($r['dokter_name']) ?></td>
                        <td><?= htmlspecialchars($r['specialization']) ?></td>
                        <td><?= $r['day_of_week'] ?></td>
                        <td><?= substr($r['start_time'],0,5) ?> – <?= substr($r['end_time'],0,5) ?></td>
                        <td><?= $r['complaint'] ? htmlspecialchars($r['complaint']) : '<span style="color:#94A3B8;">–</span>' ?></td>
                        <td><span class="badge <?= $badge ?>"><?= $label ?></span></td>
                        <td>
                            <?php if (in_array($status_key, ['menunggu', 'dikonfirmasi'])): ?>
                            <form method="POST" action="./aksi_booking.php" style="display:inline;" onsubmit="return confirm('Yakin ingin membatalkan booking ini?');">
                                <input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" name="cancel_booking" class="btn btn-danger" style="padding:6px 10px;font-size:12px;">Batalkan</button>
                            </form>
                            <?php else: ?>
                            <span style="color:#94A3B8;">–</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div style="text-align:center;padding:48px;color:#64748B;">
                <p style="font-size:36px;margin-bottom:12px;">📋</p>
                <p style="font-weight:600;">Belum ada riwayat booking.</p>
                <a href="booking.php" style="color:#2563EB;font-weight:600;">Buat booking sekarang →</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>