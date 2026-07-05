<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

$schedule_id = isset($_POST['schedule_id']) ? (int) $_POST['schedule_id'] : 0;
$booking_date = isset($_POST['booking_date']) ? trim($_POST['booking_date']) : '';

if ($schedule_id <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_date)) {
    echo json_encode(['ok' => false, 'error' => 'invalid_input']);
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT max_patients FROM schedules WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $schedule_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $max_patients);
if (!mysqli_stmt_fetch($stmt)) {
    echo json_encode(['ok' => false, 'error' => 'schedule_not_found']);
    exit;
}
mysqli_stmt_close($stmt);

$countStmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM bookings WHERE schedule_id = ? AND booking_date = ? AND status NOT IN ('ditolak','dibatalkan')");
mysqli_stmt_bind_param($countStmt, "is", $schedule_id, $booking_date);
mysqli_stmt_execute($countStmt);
mysqli_stmt_bind_result($countStmt, $current_count);
mysqli_stmt_fetch($countStmt);
mysqli_stmt_close($countStmt);

$is_full = ($current_count >= (int) $max_patients);

echo json_encode([
    'ok' => true,
    'is_full' => (bool) $is_full,
    'current_count' => (int) $current_count,
    'max_patients' => (int) $max_patients,
]);

?>
