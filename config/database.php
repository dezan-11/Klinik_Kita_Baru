<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'klinik_kita');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
/** @var mysqli $conn */

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8");

function ensureBookingStatusEnum() {
    global $conn;

    $result = mysqli_query($conn, "SHOW COLUMNS FROM bookings LIKE 'status'");
    if (!$result) {
        return;
    }

    $column = mysqli_fetch_assoc($result);
    if (!$column) {
        return;
    }

    if (stripos($column['Type'], 'dibatalkan') !== false) {
        mysqli_query($conn, "UPDATE bookings SET status = 'menunggu' WHERE status IS NULL OR status = ''");
        return;
    }

    mysqli_query($conn, "ALTER TABLE bookings MODIFY COLUMN status ENUM('menunggu','dikonfirmasi','ditolak','selesai','dibatalkan') DEFAULT 'menunggu'");
    mysqli_query($conn, "UPDATE bookings SET status = 'menunggu' WHERE status IS NULL OR status = ''");
}

ensureBookingStatusEnum();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function isPatientProfileComplete($user_id) {
    global $conn;

    $stmt = mysqli_prepare($conn, "SELECT u.name, u.phone, p.date_of_birth, p.gender, p.address FROM patients p JOIN users u ON p.user_id = u.id WHERE p.user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $name, $phone, $date_of_birth, $gender, $address);
    if (!mysqli_stmt_fetch($stmt)) {
        return false;
    }

    return !empty(trim((string) $name))
        && !empty(trim((string) $phone))
        && !empty($date_of_birth)
        && !empty(trim((string) $gender))
        && !empty(trim((string) $address));
}

function normalizeBookingStatus($status) {
    $status = strtolower(trim((string) ($status ?? '')));

    $map = [
        'menunggu' => 'menunggu',
        'pending' => 'menunggu',
        'dikonfirmasi' => 'dikonfirmasi',
        'confirmed' => 'dikonfirmasi',
        'ditolak' => 'ditolak',
        'tolak' => 'ditolak',
        'rejected' => 'ditolak',
        'selesai' => 'selesai',
        'done' => 'selesai',
        'finished' => 'selesai',
        'completed' => 'selesai',
        'dibatalkan' => 'dibatalkan',
        'batal' => 'dibatalkan',
        'cancel' => 'dibatalkan',
        'cancelled' => 'dibatalkan',
        'canceled' => 'dibatalkan',
    ];

    if (isset($map[$status])) {
        return $map[$status];
    }

    if (preg_match('/batal|cancel/i', $status)) {
        return 'dibatalkan';
    }
    if (preg_match('/konfirm|confirm|approved/i', $status)) {
        return 'dikonfirmasi';
    }
    if (preg_match('/tolak|reject|decline/i', $status)) {
        return 'ditolak';
    }
    if (preg_match('/selesai|done|complete|finish/i', $status)) {
        return 'selesai';
    }
    if (preg_match('/menunggu|pending|wait/i', $status)) {
        return 'menunggu';
    }

    return 'menunggu';
}

function getBookingStatusLabel($status) {
    $labels = [
        'menunggu' => 'Menunggu',
        'dikonfirmasi' => 'Dikonfirmasi',
        'ditolak' => 'Ditolak',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    return $labels[normalizeBookingStatus($status)] ?? 'Status Tidak Dikenal';
}

function getBookingStatusBadge($status) {
    $badges = [
        'menunggu' => 'badge-warning',
        'dikonfirmasi' => 'badge-success',
        'ditolak' => 'badge-danger',
        'selesai' => 'badge-secondary',
        'dibatalkan' => 'badge-secondary',
    ];

    return $badges[normalizeBookingStatus($status)] ?? 'badge-secondary';
}

function redirect($url) {
    if (preg_match('~^(https?:)?//~', $url) || strpos($url, '/') === 0) {
        $target = $url;
    } else {
        $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
        $scriptDir = $scriptDir === '.' ? '' : $scriptDir;
        $combined = $scriptDir . '/' . $url;
        $combined = str_replace('\\', '/', $combined);

        $segments = explode('/', trim($combined, '/'));
        $stack = [];

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                if (!empty($stack)) {
                    array_pop($stack);
                }
                continue;
            }
            $stack[] = $segment;
        }

        $target = '/' . implode('/', $stack);
    }

    header("Location: $target");
    exit();
}
?>