<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('pasien')) redirect('../auth/login.php');

$user_id = $_SESSION['user_id'];
$patient = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM patients WHERE user_id = $user_id"));
$patient_id = $patient['id'];

if (!isPatientProfileComplete($user_id)) {
    redirect('profil.php?required=1');
}

$error = '';
$success = '';
$info = '';

// Proses submit booking
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $doctor_id    = (int) $_POST['doctor_id'];
    $schedule_id  = isset($_POST['schedule_id']) ? (int) $_POST['schedule_id'] : 0;
    $booking_date = isset($_POST['booking_date']) ? trim($_POST['booking_date']) : '';
    $complaint    = isset($_POST['complaint']) ? trim($_POST['complaint']) : '';

    // Terima format dd/mm/yyyy atau yyyy-mm-dd, lalu konversi menjadi format database
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $booking_date, $matches)) {
        $booking_date = $matches[3] . '-' . $matches[2] . '-' . $matches[1];
    }

    if (empty($doctor_id) || empty($schedule_id) || empty($booking_date)) {
        $error = 'Semua field wajib diisi.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_date)) {
        $error = 'Format tanggal tidak valid. Gunakan dd/mm/yyyy.';
    } else {
        list($year, $month, $day) = explode('-', $booking_date);
        if (!checkdate((int)$month, (int)$day, (int)$year)) {
            $error = 'Tanggal kunjungan tidak valid.';
        } elseif ($booking_date < date('Y-m-d')) {
            $error = 'Tanggal kunjungan harus hari ini atau setelahnya.';
        } else {
            // Cek apakah sudah booking di jadwal & tanggal yang sama
            $cek = mysqli_prepare($conn, "SELECT id FROM bookings WHERE patient_id = ? AND schedule_id = ? AND booking_date = ? AND status NOT IN ('ditolak', 'dibatalkan')");
            mysqli_stmt_bind_param($cek, "iis", $patient_id, $schedule_id, $booking_date);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {
                $error = 'Anda sudah memiliki booking pada jadwal dan tanggal tersebut.';
            } else {
                // Cek kapasitas jadwal untuk tanggal yang dipilih
                $capStmt = mysqli_prepare($conn, "SELECT max_patients FROM schedules WHERE id = ?");
                mysqli_stmt_bind_param($capStmt, "i", $schedule_id);
                mysqli_stmt_execute($capStmt);
                mysqli_stmt_bind_result($capStmt, $max_patients);
                if (!mysqli_stmt_fetch($capStmt)) {
                    $error = 'Jadwal tidak ditemukan.';
                }
                mysqli_stmt_close($capStmt);

                if (empty($error)) {
                    $countStmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM bookings WHERE schedule_id = ? AND booking_date = ? AND status NOT IN ('ditolak','dibatalkan')");
                    mysqli_stmt_bind_param($countStmt, "is", $schedule_id, $booking_date);
                    mysqli_stmt_execute($countStmt);
                    mysqli_stmt_bind_result($countStmt, $current_count);
                    mysqli_stmt_fetch($countStmt);
                    mysqli_stmt_close($countStmt);

                    if ($current_count >= (int)$max_patients) {
                        $info = 'Jadwal pada tanggal yang dipilih sudah penuh. Silakan pilih tanggal lain atau jadwal berbeda.';
                    } else {
                        $stmt = mysqli_prepare($conn, "INSERT INTO bookings (patient_id, doctor_id, schedule_id, booking_date, complaint, status) VALUES (?, ?, ?, ?, ?, 'menunggu')");
                        mysqli_stmt_bind_param($stmt, "iiiss", $patient_id, $doctor_id, $schedule_id, $booking_date, $complaint);

                        if (mysqli_stmt_execute($stmt)) {
                            $success = 'Booking berhasil dibuat! Menunggu konfirmasi dari admin.';
                        } else {
                            $error = 'Terjadi kesalahan. Silakan coba lagi.';
                        }
                    }
                }
            }
        }
    }
}

// Ambil daftar dokter
$dokters = mysqli_query($conn, "SELECT d.*, u.name FROM doctors d JOIN users u ON d.user_id = u.id WHERE d.is_active = 1");

// Ambil jadwal jika dokter dipilih
$schedules = [];
$selected_doctor = isset($_POST['doctor_id']) ? (int)$_POST['doctor_id'] : 0;
if ($selected_doctor) {
    $res = mysqli_query($conn, "SELECT * FROM schedules WHERE doctor_id = $selected_doctor AND is_available = 1");
    while ($row = mysqli_fetch_assoc($res)) $schedules[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Booking – Klinik Kita</title>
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
        <span style="font-size:13px;color:#6b7280;">Halo, <?= htmlspecialchars($_SESSION['name']) ?></span>
        <div style="width:34px;height:34px;border-radius:50%;background:#ccfbf1;display:flex;align-items:center;justify-content:center;font-weight:bold;color:#0d9488;">
            <?= strtoupper(substr($_SESSION['name'], 0, 1)) ?>
        </div>
    </div>
</nav>

<div class="dashboard-wrapper">
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= strtoupper(substr($_SESSION['name'], 0, 1)) ?></div>
            <h4><?= htmlspecialchars($_SESSION['name']) ?></h4>
            <span>Pasien</span>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="ph-bold ph-squares-four"></i> Dashboard</a></li>
            <li><a href="booking.php" class="active"><i class="ph-bold ph-calendar-plus"></i> Buat Reservasi</a></li>
            <li><a href="riwayat.php"><i class="ph-bold ph-clock-counter-clockwise"></i> Riwayat Booking</a></li>
            <li><a href="profil.php"><i class="ph-bold ph-user-circle"></i> Profil Saya</a></li>
            <li><a href="../auth/logout.php" class="danger"><i class="ph-bold ph-sign-out"></i> Keluar Sistem</a></li>
        </ul>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="page-title">Buat Reservasi Baru</div>
        <div class="page-subtitle">Pilih dokter dan jadwal yang tersedia</div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($info): ?>
        <div class="alert alert-info"><?= $info ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <?= $success ?>
            <a href="dashboard.php" style="font-weight:600;color:#15803d;">Lihat Dashboard →</a>
        </div>
        <?php endif; ?>

        <div class="table-card">
            <form method="POST" id="bookingForm">

                <!-- STEP 1: Pilih Dokter -->
                <div style="margin-bottom:24px;">
                    <h3 style="margin-bottom:16px;">Step 1 – Pilih Dokter</h3>
                    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
                        <?php
                        $dokter_list = [];
                        mysqli_data_seek($dokters, 0);
                        while ($d = mysqli_fetch_assoc($dokters)):
                            $dokter_list[] = $d;
                            $isSelected = $selected_doctor == $d['id'];
                        ?>
                        <label style="cursor:pointer;">
                            <input type="radio" name="doctor_id" value="<?= $d['id'] ?>" 
                                   <?= $isSelected ? 'checked' : '' ?>
                                   onchange="this.form.submit()" style="display:none;">
                            <div style="border:2px solid <?= $isSelected ? '#0d9488' : '#e5e7eb' ?>;
                                        background:<?= $isSelected ? '#f0fdfa' : 'white' ?>;
                                        border-radius:12px;padding:16px;text-align:center;transition:all 0.2s;">
                                <div style="width:48px;height:48px;border-radius:50%;background:#ccfbf1;
                                            margin:0 auto 10px;display:flex;align-items:center;
                                            justify-content:center;font-size:18px;font-weight:bold;color:#0d9488;">
                                    <?= strtoupper(substr($d['name'], 4, 1)) ?>
                                </div>
                                <div style="font-size:13px;font-weight:600;color:#111827;"><?= htmlspecialchars($d['name']) ?></div>
                                <div style="font-size:12px;color:#6b7280;margin-top:2px;"><?= htmlspecialchars($d['specialization']) ?></div>
                                <?php if ($isSelected): ?>
                                <div style="margin-top:8px;font-size:11px;background:#0d9488;color:white;padding:3px 10px;border-radius:20px;display:inline-block;">✓ Terpilih</div>
                                <?php endif; ?>
                            </div>
                        </label>
                        <?php endwhile; ?>
                    </div>
                </div>

                <?php if ($selected_doctor && !empty($schedules)): ?>
                <!-- STEP 2: Pilih Jadwal -->
                <div style="border-top:1px solid #e5e7eb;padding-top:24px;margin-bottom:24px;">
                    <h3 style="margin-bottom:16px;">Step 2 – Pilih Jadwal & Tanggal</h3>
                    <div class="form-group">
                        <label>Pilih Jadwal Praktik</label>
                        <select name="schedule_id" id="schedule_select" required style="width:100%;">
                            <option value="">-- Pilih Jadwal --</option>
                            <?php foreach ($schedules as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= (isset($_POST['schedule_id']) && $_POST['schedule_id'] == $s['id']) ? 'selected' : '' ?>>
                                <?= $s['day_of_week'] ?> | <?= substr($s['start_time'],0,5) ?> – <?= substr($s['end_time'],0,5) ?> (Maks. <?= $s['max_patients'] ?> pasien)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="slotInfo" style="margin-top:8px;"></div>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Kunjungan</label>
                        <input type="date" name="booking_date" id="booking_date" min="<?= date('Y-m-d') ?>" 
                               value="<?= isset($booking_date) ? htmlspecialchars($booking_date) : '' ?>" required>
                        <small style="display:block; margin-top:6px; color:#6b7280;">Pilih tanggal lewat kalender, format yang tersimpan otomatis akan cocok dengan sistem.</small>
                    </div>
                    <div class="form-group">
                        <label>Keluhan (opsional)</label>
                        <textarea name="complaint" rows="3" placeholder="Ceritakan keluhan Anda..."><?= isset($_POST['complaint']) ? htmlspecialchars($_POST['complaint']) : '' ?></textarea>
                    </div>
                </div>

                <!-- STEP 3: Konfirmasi -->
                <div style="border-top:1px solid #e5e7eb;padding-top:24px;">
                    <h3 style="margin-bottom:16px;">Step 3 – Konfirmasi Booking</h3>
                    <div style="background:#f0fdfa;border-radius:10px;padding:16px;margin-bottom:20px;font-size:14px;">
                        <p style="margin-bottom:8px;">✅ Setelah submit, booking akan berstatus <strong>Menunggu Konfirmasi</strong></p>
                        <p>✅ Admin akan mengkonfirmasi booking Anda secepatnya</p>
                    </div>
                    <div style="display:flex;gap:10px;">
                        <a href="dashboard.php" class="btn btn-outline">Batal</a>
                        <button id="submitBtn" type="submit" name="submit_booking" class="btn btn-primary">Konfirmasi & Buat Booking</button>
                    </div>
                </div>
                <?php elseif ($selected_doctor && empty($schedules)): ?>
                <div class="alert alert-danger">Dokter ini belum memiliki jadwal praktik tersedia.</div>
                <?php endif; ?>

            </form>
        </div>
    </div>
</div>

</body>
</html>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const scheduleSelect = document.getElementById('schedule_select');
    const dateInput = document.getElementById('booking_date');
    const submitBtn = document.getElementById('submitBtn');
    const slotInfo = document.getElementById('slotInfo');

    async function checkSlot() {
        if (!scheduleSelect || !dateInput) return;
        const scheduleId = scheduleSelect.value;
        const date = dateInput.value;
        if (!scheduleId || !date) {
            if (slotInfo) slotInfo.innerHTML = '';
            if (submitBtn) submitBtn.disabled = false;
            return;
        }

        try {
            const form = new FormData();
            form.append('schedule_id', scheduleId);
            form.append('booking_date', date);

            const res = await fetch('check_slot.php', { method: 'POST', body: form });
            const data = await res.json();

            if (!data.ok) {
                if (slotInfo) slotInfo.innerHTML = '';
                if (submitBtn) submitBtn.disabled = false;
                return;
            }

            if (data.is_full) {
                if (slotInfo) slotInfo.innerHTML = '<div class="alert alert-info">Jadwal pada tanggal ini sudah penuh (' + data.current_count + '/' + data.max_patients + ').</div>';
                if (submitBtn) submitBtn.disabled = true;
            } else {
                if (slotInfo) slotInfo.innerHTML = '';
                if (submitBtn) submitBtn.disabled = false;
            }
        } catch (err) {
            console.error(err);
            if (slotInfo) slotInfo.innerHTML = '';
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    if (scheduleSelect) scheduleSelect.addEventListener('change', checkSlot);
    if (dateInput) dateInput.addEventListener('change', checkSlot);
    // run initial check in case form preserved values
    checkSlot();
});
</script>