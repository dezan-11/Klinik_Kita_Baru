<?php
require_once 'config/database.php';

echo "<h2>Membuat Jadwal Praktik Default...</h2>";

// Ambil semua ID dokter dari database
$dokters = mysqli_query($conn, "SELECT id FROM doctors");

$berhasil = 0;
while($d = mysqli_fetch_assoc($dokters)) {
    $doc_id = $d['id'];
    
    // Cek apakah dokter ini sudah punya jadwal, kalau belum kita buatkan
    $cek_jadwal = mysqli_query($conn, "SELECT id FROM schedules WHERE doctor_id = $doc_id");
    
    if(mysqli_num_rows($cek_jadwal) == 0) {
        // Suntikkan 3 jadwal praktik per dokter
        mysqli_query($conn, "INSERT INTO schedules (doctor_id, day_of_week, start_time, end_time, max_patients, is_available) VALUES ($doc_id, 'Senin', '09:00:00', '13:00:00', 10, 1)");
        
        mysqli_query($conn, "INSERT INTO schedules (doctor_id, day_of_week, start_time, end_time, max_patients, is_available) VALUES ($doc_id, 'Rabu', '10:00:00', '15:00:00', 15, 1)");
        
        mysqli_query($conn, "INSERT INTO schedules (doctor_id, day_of_week, start_time, end_time, max_patients, is_available) VALUES ($doc_id, 'Jumat', '13:00:00', '17:00:00', 12, 1)");
        
        $berhasil++;
    }
}

if($berhasil > 0) {
    echo "<p style='color: green;'>✅ Berhasil menambahkan jadwal praktik default untuk $berhasil dokter!</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Semua dokter sepertinya sudah memiliki jadwal di database.</p>";
}

echo "<br><p><strong>Selesai!</strong> Silakan refresh halaman Buat Reservasi Pasien atau Kelola Jadwal Admin.</p>";
?>