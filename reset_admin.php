<?php
require_once 'config/database.php';

$admin_email = 'admin@klinik.com';
$admin_password = 'admin123';
$admin_name  = 'Admin Klinik';
$admin_phone = '081234567890';

// Cek apakah sudah ada akun admin dengan email ini
$stmt = mysqli_prepare($conn, "SELECT id, role FROM users WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $admin_email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if ($user) {
    if ($user['role'] !== 'admin') {
        mysqli_query($conn, "UPDATE users SET role = 'admin' WHERE id = " . (int)$user['id']);
    }
    $hashed = password_hash($admin_password, PASSWORD_DEFAULT);
    mysqli_query($conn, "UPDATE users SET name = '" . mysqli_real_escape_string($conn, $admin_name) . "', password = '$hashed', phone = '" . mysqli_real_escape_string($conn, $admin_phone) . "' WHERE id = " . (int)$user['id']);
    echo "<h2>Akun admin berhasil diperbarui.</h2>";
} else {
    $hashed = password_hash($admin_password, PASSWORD_DEFAULT);
    $insert = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role, phone) VALUES (?, ?, ?, 'admin', ?)");
    mysqli_stmt_bind_param($insert, "ssss", $admin_name, $admin_email, $hashed, $admin_phone);
    mysqli_stmt_execute($insert);
    echo "<h2>Akun admin baru berhasil dibuat.</h2>";
}

echo "<p><strong>Login admin:</strong></p>";
echo "<ul>";
echo "<li>Email: <strong>$admin_email</strong></li>";
echo "<li>Password: <strong>$admin_password</strong></li>";
echo "</ul>";
echo "<p>Silakan buka <a href=\"auth/login.php\">auth/login.php</a> lalu masuk dengan kredensial di atas.</p>";
?>