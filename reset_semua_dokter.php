<?php
require_once 'config/database.php';

// Daftar 3 Dokter dengan password sesuai spesialisasi
$dokters = [
    [
        'name' => 'dr. Siti Aulia',
        'email' => 'umum@klinik.com',
        'password' => 'dokterumum', // Sesuai spesialisasi
        'phone' => '08111111111',
        'specialization' => 'Dokter Umum'
    ],
    [
        'name' => 'dr. Arif Pratama',
        'email' => 'anak@klinik.com',
        'password' => 'dokteranak', // Sesuai spesialisasi
        'phone' => '08222222222',
        'specialization' => 'Dokter Anak'
    ],
    [
        'name' => 'dr. Nina Zahra',
        'email' => 'gigi@klinik.com',
        'password' => 'doktergigi', // Sesuai spesialisasi
        'phone' => '08333333333',
        'specialization' => 'Dokter Gigi'
    ]
];

echo "<h2>Proses Reset & Pembuatan 3 Akun Dokter...</h2>";

// Hapus semua akun dokter lama terlebih dahulu agar tidak muncul duplikat di landing page
mysqli_query($conn, "DELETE d FROM doctors d JOIN users u ON d.user_id = u.id WHERE u.role = 'dokter'");
mysqli_query($conn, "DELETE FROM users WHERE role = 'dokter'");

foreach ($dokters as $d) {
    // Hapus bersih akun lama kalau memang nyangkut (berdasarkan email)
    mysqli_query($conn, "DELETE FROM users WHERE email = '{$d['email']}'");
    
    // Enkripsi kata sandi
    $hashed = password_hash($d['password'], PASSWORD_DEFAULT);
    
    // Masukkan ke tabel users
    mysqli_query($conn, "INSERT INTO users (name, email, password, role, phone) VALUES ('{$d['name']}', '{$d['email']}', '$hashed', 'dokter', '{$d['phone']}')");
    
    $user_id = mysqli_insert_id($conn);
    
    // Masukkan ke tabel profil dokter
    mysqli_query($conn, "INSERT INTO doctors (user_id, specialization, is_active) VALUES ($user_id, '{$d['specialization']}', 1)");
    
    echo "<p style='color: green;'>✅ Berhasil me-reset dan membuat akun: <strong>{$d['name']}</strong></p>";
    echo "<ul style='margin-bottom: 20px;'>";
    echo "<li>Email Login: <strong>{$d['email']}</strong></li>";
    echo "<li>Kata Sandi: <strong>{$d['password']}</strong></li>";
    echo "</ul>";
}

echo "<br><p><strong>Beres!</strong> Sekarang ketiga dokter sudah terdaftar dengan rapi.</p>";
echo "<p><a href='index.php'>Kembali ke Halaman Depan</a></p>";
?>