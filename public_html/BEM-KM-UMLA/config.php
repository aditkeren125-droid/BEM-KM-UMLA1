<?php
// config.php
// Konfigurasi BEM-KM-UMLA. Gunakan environment variable di server produksi.

// Guard: cegah file ini dieksekusi dua kali
if (defined('BEM_CONFIG_LOADED')) {
    return;
}
define('BEM_CONFIG_LOADED', true);

if (session_status() === PHP_SESSION_NONE) {
    session_name('bem_sid');
    session_start();
}

// ==========================================
// KREDENSIAL DATABASE
// ==========================================
// PENTING: isi password BARU di sini (password lama sudah bocor di chat).
$db_host = 'localhost'; // Sesuaikan dengan host database Anda
$db_user = 'u774924060_udbdevaditya';      // Sesuaikan dengan username database Anda
$db_pass = 'U=3ntNXSV';          // Sesuaikan dengan password database Anda (kosong jika XAMPP default)
$db_name = 'u774924060_dbdevaditya'; // Ganti dengan nama database Anda


// ==========================================
// KONEKSI
// ==========================================
mysqli_report(MYSQLI_REPORT_OFF);
$conn     = @mysqli_connect($db_host, $db_user, $db_pass, $db_name,);
$db_ready = $conn instanceof mysqli;

if ($db_ready) {
    $conn->set_charset('utf8mb4');
}

// ==========================================
// HELPER
// ==========================================

// Escape output HTML
if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// Ambil semua baris hasil query (prepared statement)
if (!function_exists('db_all')) {
    function db_all(string $sql, array $params = []): array
    {
        global $conn, $db_ready;

        if (!$db_ready) {
            return [];
        }

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return [];
        }

        if ($params) {
            $types = '';
            foreach ($params as $param) {
                $types .= is_int($param) ? 'i' : 's';
            }
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            return [];
        }

        $result = $stmt->get_result();

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }
}

// Ambil satu baris hasil query
if (!function_exists('db_one')) {
    function db_one(string $sql, array $params = []): ?array
    {
        $rows = db_all($sql, $params);

        return $rows[0] ?? null;
    }
}

// Format tanggal: 5 April 2026
if (!function_exists('format_tanggal_id')) {
    function format_tanggal_id(?string $date): string
    {
        if (!$date) {
            return '';
        }

        $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $time  = strtotime($date);

        if (!$time) {
            return '';
        }

        return date('j', $time) . ' ' . $bulan[(int) date('n', $time)] . ' ' . date('Y', $time);
    }
}