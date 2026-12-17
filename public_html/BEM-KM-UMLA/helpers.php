<?php
// helpers.php
// Fungsi bantu bersama untuk situs publik dan panel admin.
// Dimuat lewat include_once SETELAH config.php (butuh $conn, e(), db_all(), db_one()).
// Kompatibel PHP 7.4 sampai 8.x.

if (defined('BEM_HELPERS_LOADED')) {
    return;
}
define('BEM_HELPERS_LOADED', true);

if (session_status() === PHP_SESSION_NONE) {
    session_name('bem_sid');
    session_start();
}

// ==========================================
// TEKS
// ==========================================

// Potong teks UTF-8 maksimal $n karakter (tanpa butuh ekstensi mbstring)
if (!function_exists('teks_potong')) {
    function teks_potong(?string $s, int $n): string
    {
        $s = (string) $s;
        return preg_match('/^.{0,' . $n . '}/us', $s, $m) ? $m[0] : substr($s, 0, $n);
    }
}

// Panjang teks UTF-8
if (!function_exists('teks_panjang')) {
    function teks_panjang(string $s): int
    {
        return preg_match_all('/./us', $s);
    }
}

// Ubah baris baru menjadi <br> setelah di-escape
if (!function_exists('e_br')) {
    function e_br($value): string
    {
        return nl2br(e($value));
    }
}

// Izinkan hanya tautan http(s), mailto, jalur relatif, atau anchor (cegah javascript:)
if (!function_exists('tautan_aman')) {
    function tautan_aman(?string $u): string
    {
        $u = trim((string) $u);
        if ($u === '') {
            return '';
        }
        return preg_match('~^(https?://|mailto:|/|#)~i', $u) ? $u : '';
    }
}

// ==========================================
// PENGATURAN SITUS
// ==========================================
if (!function_exists('setting')) {
    function setting(string $kunci, string $default = ''): string
    {
        if (!isset($GLOBALS['_bem_setting'])) {
            $GLOBALS['_bem_setting'] = [];
            foreach (db_all("SELECT kunci, nilai FROM bem_pengaturan") as $r) {
                $GLOBALS['_bem_setting'][$r['kunci']] = (string) $r['nilai'];
            }
        }
        return array_key_exists($kunci, $GLOBALS['_bem_setting']) ? $GLOBALS['_bem_setting'][$kunci] : $default;
    }
}

if (!function_exists('setting_simpan')) {
    function setting_simpan(string $kunci, string $nilai): bool
    {
        global $conn, $db_ready;
        if (!$db_ready) {
            return false;
        }
        $stmt = $conn->prepare(
            "INSERT INTO bem_pengaturan (kunci, nilai) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)"
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('ss', $kunci, $nilai);
        $ok = $stmt->execute();
        if ($ok) {
            setting('_'); // pastikan cache terisi
            $GLOBALS['_bem_setting'][$kunci] = $nilai;
        }
        return $ok;
    }
}

// ==========================================
// KEAMANAN: CSRF, IP, PEMBATAS LAJU
// ==========================================
if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
    }

    function csrf_cek(): bool
    {
        $t = $_POST['csrf'] ?? '';
        return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
    }
}

if (!function_exists('ip_klien')) {
    function ip_klien(): string
    {
        return teks_potong($_SERVER['REMOTE_ADDR'] ?? '', 45);
    }
}

// Catat satu kejadian untuk pembatas laju (jenis: login, aspirasi, tiket)
if (!function_exists('batas_catat')) {
    function batas_catat(string $jenis): void
    {
        global $conn, $db_ready;
        if (!$db_ready) {
            return;
        }
        $ip   = ip_klien();
        $stmt = $conn->prepare("INSERT INTO bem_pembatas (jenis, ip_address) VALUES (?, ?)");
        if ($stmt) {
            $stmt->bind_param('ss', $jenis, $ip);
            $stmt->execute();
        }
        // Bersihkan data lama sesekali
        if (random_int(1, 50) === 1) {
            $conn->query("DELETE FROM bem_pembatas WHERE created_at < (NOW() - INTERVAL 2 DAY)");
        }
    }

    function batas_hitung(string $jenis, int $menit): int
    {
        $row = db_one(
            "SELECT COUNT(*) AS jumlah FROM bem_pembatas
             WHERE jenis = ? AND ip_address = ? AND created_at > (NOW() - INTERVAL ? MINUTE)",
            [$jenis, ip_klien(), $menit]
        );
        return $row ? (int) $row['jumlah'] : 0;
    }

    function batas_reset(string $jenis): void
    {
        global $conn, $db_ready;
        if (!$db_ready) {
            return;
        }
        $ip   = ip_klien();
        $stmt = $conn->prepare("DELETE FROM bem_pembatas WHERE jenis = ? AND ip_address = ?");
        if ($stmt) {
            $stmt->bind_param('ss', $jenis, $ip);
            $stmt->execute();
        }
    }
}

// ==========================================
// LOG AKTIVITAS
// ==========================================
if (!function_exists('catat_log')) {
    function catat_log(string $aksi, string $objek = '', ?int $id_objek = null, string $ket = ''): void
    {
        global $conn, $db_ready;
        if (!$db_ready) {
            return;
        }
        $stmt = $conn->prepare(
            "INSERT INTO bem_log_aktivitas (id_user, username, aksi, objek, id_objek, keterangan, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        if (!$stmt) {
            return;
        }
        $uid   = isset($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : null;
        $uname = isset($_SESSION['username']) ? teks_potong((string) $_SESSION['username'], 80) : null;
        $aksi  = teks_potong($aksi, 40);
        $objek = teks_potong($objek, 60);
        $ket   = teks_potong($ket, 255);
        $ip    = ip_klien();
        $stmt->bind_param('isssiss', $uid, $uname, $aksi, $objek, $id_objek, $ket, $ip);
        $stmt->execute();
    }
}

// ==========================================
// PESAN FLASH (tampil sekali setelah redirect)
// ==========================================
if (!function_exists('flash_set')) {
    function flash_set(string $tipe, string $pesan): void
    {
        $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
    }

    function flash_tampil(): string
    {
        if (empty($_SESSION['flash'])) {
            return '';
        }
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $tipe = in_array($f['tipe'], ['success', 'danger', 'warning', 'info'], true) ? $f['tipe'] : 'info';
        return '<div class="alert alert-' . $tipe . ' alert-dismissible fade show" role="alert">'
            . e($f['pesan'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
    }
}

// ==========================================
// UPLOAD GAMBAR (jpg / png / webp, maks 2 MB)
// Mengembalikan ['ok'=>bool, 'file'=>'sub/nama.jpg' atau '', 'error'=>string]
// ==========================================
if (!function_exists('upload_gambar')) {
    function upload_gambar(string $field, string $subdir, int $maks = 2097152): array
    {
        if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'file' => '', 'error' => ''];
        }

        $f = $_FILES[$field];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'file' => '', 'error' => 'Upload gambar gagal (kode ' . (int) $f['error'] . ').'];
        }
        if ($f['size'] > $maks) {
            return ['ok' => false, 'file' => '', 'error' => 'Ukuran gambar maksimal ' . ($maks >= 1048576 ? round($maks / 1048576) . ' MB' : round($maks / 1024) . ' KB') . '.'];
        }
        if (!is_uploaded_file($f['tmp_name'])) {
            return ['ok' => false, 'file' => '', 'error' => 'File upload tidak valid.'];
        }

        $info = @getimagesize($f['tmp_name']);
        $peta = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];
        if (defined('IMAGETYPE_WEBP')) {
            $peta[IMAGETYPE_WEBP] = 'webp';
        }
        if (!$info || !isset($peta[$info[2]])) {
            return ['ok' => false, 'file' => '', 'error' => 'Format gambar harus JPG, PNG, atau WEBP.'];
        }

        $subdir = preg_replace('/[^a-z0-9_-]/', '', strtolower($subdir));
        $folder = __DIR__ . '/uploads/' . $subdir;
        if (!is_dir($folder) && !@mkdir($folder, 0755, true)) {
            return ['ok' => false, 'file' => '', 'error' => 'Folder uploads tidak bisa dibuat. Periksa izin folder.'];
        }

        $nama = bin2hex(random_bytes(10)) . '.' . $peta[$info[2]];
        if (!@move_uploaded_file($f['tmp_name'], $folder . '/' . $nama)) {
            return ['ok' => false, 'file' => '', 'error' => 'Gagal menyimpan gambar ke server.'];
        }

        return ['ok' => true, 'file' => $subdir . '/' . $nama, 'error' => ''];
    }

    // Hapus file hasil upload_gambar() (path divalidasi ketat)
    function hapus_upload(?string $rel): void
    {
        if ($rel && preg_match('~^[a-z0-9_-]+/[a-f0-9]{20}\.(jpg|png|webp)$~', $rel)) {
            $path = __DIR__ . '/uploads/' . $rel;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}

// ==========================================
// DAFTAR LABEL (aspirasi, bulan)
// ==========================================
if (!function_exists('aspirasi_kategori')) {
    function aspirasi_kategori(): array
    {
        return [
            'ukt'           => 'UKT & Keuangan',
            'fasilitas'     => 'Fasilitas Kampus',
            'akademik'      => 'Akademik',
            'kemahasiswaan' => 'Kemahasiswaan',
            'lainnya'       => 'Lainnya',
        ];
    }

    // status => [label, kelas badge bootstrap]
    function aspirasi_status(): array
    {
        return [
            'baru'     => ['Baru', 'bg-danger'],
            'diproses' => ['Diproses', 'bg-warning text-dark'],
            'selesai'  => ['Selesai', 'bg-success'],
            'ditolak'  => ['Ditolak', 'bg-secondary'],
        ];
    }

    function aspirasi_prioritas(): array
    {
        return [
            'rendah' => ['Rendah', 'bg-light text-dark border'],
            'sedang' => ['Sedang', 'bg-info text-dark'],
            'tinggi' => ['Tinggi', 'bg-danger'],
        ];
    }
}

if (!function_exists('bulan_singkat')) {
    function bulan_singkat(int $n): string
    {
        $b = ['', 'JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
        return $b[$n] ?? '';
    }
}

// "12 Maret 2026" atau "12 - 14 Maret 2026" bila ada tanggal selesai
if (!function_exists('tanggal_rentang')) {
    function tanggal_rentang(?string $mulai, ?string $selesai = null): string
    {
        if (!$mulai) {
            return '';
        }
        if (!$selesai || $selesai === $mulai) {
            return format_tanggal_id($mulai);
        }
        return format_tanggal_id($mulai) . ' - ' . format_tanggal_id($selesai);
    }
}

// Tanggal + jam: 5 April 2026, 14:30
if (!function_exists('format_waktu_id')) {
    function format_waktu_id(?string $dt): string
    {
        if (!$dt) {
            return '';
        }
        $t = strtotime($dt);
        return $t ? format_tanggal_id($dt) . ', ' . date('H:i', $t) : '';
    }
}

// URL gambar hasil upload (atau '' bila kosong)
if (!function_exists('url_upload')) {
    function url_upload(?string $rel): string
    {
        global $baseurl;
        return $rel ? rtrim((string) $baseurl, '/') . '/uploads/' . $rel : '';
    }
}


// ==========================================
// CEK AKUN ADMIN OTOMATIS
// Setiap halaman di folder /admin/ (termasuk halaman lama seperti data_artikel.php,
// tulis_berita.php, dll.) akan memastikan akun yang sedang login masih ada,
// sudah disetujui, dan tidak dinonaktifkan. Jika tidak, sesi dihentikan.
// ==========================================
if (!function_exists('bem_ambil_akun')) {
    // Ambil data akun + role. Tetap jalan walau kolom is_active belum dimigrasi.
    function bem_ambil_akun(int $id): ?array
    {
        $sql = "SELECT u.id_user, u.username, u.is_approved, %s AS is_active, r.nama_role
                FROM bem_user u LEFT JOIN bem_role r ON u.id_role = r.id_role
                WHERE u.id_user = ?";
        $u = db_one(sprintf($sql, 'u.is_active'), [$id]);
        if ($u === null) {
            $u = db_one(sprintf($sql, '1'), [$id]);
        }
        return $u;
    }

    function bem_cek_akun_admin(): void
    {
        global $db_ready;

        if (empty($_SESSION['id_user']) || !$db_ready) {
            return;
        }
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        if (!preg_match('~/admin/[^/]+\.php$~', $script)
            || in_array(basename($script), ['login.php', 'register.php', 'logout.php'], true)) {
            return;
        }

        $u = bem_ambil_akun((int) $_SESSION['id_user']);
        if (!$u || (int) $u['is_approved'] !== 1 || (int) $u['is_active'] !== 1) {
            $_SESSION = [];
            session_destroy();
            if (!headers_sent()) {
                header('Location: login.php?info=nonaktif');
            }
            exit;
        }
    }

    bem_cek_akun_admin();
}
