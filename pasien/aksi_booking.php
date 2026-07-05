<?php
session_start();
require_once '../config/database.php';
/** @var mysqli $conn */

if (!isLoggedIn() || !hasRole('pasien')) redirect('../auth/login.php');

$user_id = (int) ($_SESSION['user_id'] ?? 0);
if ($user_id <= 0) {
    redirect('../auth/login.php');
}

$patientQuery = mysqli_query($conn, "SELECT id FROM patients WHERE user_id = $user_id");
$patient = mysqli_fetch_assoc($patientQuery);
if (!$patient) {
    $_SESSION['booking_message'] = 'Profil pasien belum lengkap.';
    $_SESSION['booking_message_type'] = 'danger';
    redirect('riwayat.php');
}
$patient_id = (int) $patient['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $booking_id = (int) ($_POST['booking_id'] ?? 0);

    if ($booking_id > 0) {
        $checkStmt = mysqli_prepare($conn, "SELECT id, status, patient_id FROM bookings WHERE id = ?");
        mysqli_stmt_bind_param($checkStmt, "i", $booking_id);
        mysqli_stmt_execute($checkStmt);
        mysqli_stmt_bind_result($checkStmt, $found_id, $found_status, $found_patient_id);
        mysqli_stmt_fetch($checkStmt);
        mysqli_stmt_close($checkStmt);

        if (!$found_id) {
            $_SESSION['booking_message'] = 'Booking tidak ditemukan.';
            $_SESSION['booking_message_type'] = 'danger';
        } elseif ((int) $found_patient_id !== $patient_id) {
            $_SESSION['booking_message'] = 'Anda tidak memiliki akses untuk membatalkan booking ini.';
            $_SESSION['booking_message_type'] = 'danger';
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE bookings SET status = 'dibatalkan' WHERE id = ? AND patient_id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $booking_id, $patient_id);
            $execOk = mysqli_stmt_execute($stmt);
            $affected = mysqli_stmt_affected_rows($stmt);
            $error = mysqli_error($conn);
            mysqli_stmt_close($stmt);

            if ($execOk && $affected > 0) {
                $res2 = mysqli_query($conn, "SELECT status FROM bookings WHERE id = $booking_id");
                $row2 = $res2 ? mysqli_fetch_assoc($res2) : null;
                $stored = $row2['status'] ?? '';
                $normalized = normalizeBookingStatus($stored);

                if ($normalized === 'dibatalkan') {
                    $_SESSION['booking_message'] = 'Booking berhasil dibatalkan.';
                    $_SESSION['booking_message_type'] = 'success';
                } else {
                    $_SESSION['booking_message'] = 'Booking dibatalkan, tapi status tersimpan adalah: ' . htmlspecialchars((string)$stored);
                    $_SESSION['booking_message_type'] = 'warning';
                }
            } else {
                $_SESSION['booking_message'] = 'Gagal membatalkan booking. ' . $error;
                $_SESSION['booking_message_type'] = 'danger';
            }
        }
    } else {
        $_SESSION['booking_message'] = 'Data booking tidak valid.';
        $_SESSION['booking_message_type'] = 'danger';
    }
}

redirect('riwayat.php');
