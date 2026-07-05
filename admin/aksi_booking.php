<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('admin')) redirect('../auth/login.php');

$id   = (int) $_GET['id'];
$aksi = $_GET['aksi'];

$status_map = [
    'konfirmasi' => 'dikonfirmasi',
    'tolak'      => 'ditolak',
    'selesai'    => 'selesai',
];

if (array_key_exists($aksi, $status_map)) {
    $status = $status_map[$aksi];
    $stmt = mysqli_prepare($conn, "UPDATE bookings SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $status, $id);
    mysqli_stmt_execute($stmt);
}

redirect('dashboard.php');
?>