<?php
// admin/_lib.php
// Pustaka bersama halaman admin: proteksi login + role, paginasi, query string.
// Pemakaian di awal halaman admin (SEBELUM include 'header.php'):
//
//   require_once '_lib.php';
//   $me = admin_gate(['admin']);          // hanya admin
//   $me = admin_gate(['admin', 'editor']); // admin atau editor
//   $me = admin_gate();                    // semua user yang login
//
// $me berisi: id, username, role, isAdmin, isEditor

if (defined('BEM_ADMIN_LIB')) {
    return;
}
define('BEM_ADMIN_LIB', true);

if (session_status() === PHP_SESSION_NONE) {
    session_name('bem_sid');
    session_start();
}

include_once __DIR__ . '/../config.php';
include_once __DIR__ . '/../baseurl.php';
include_once __DIR__ . '/../helpers.php';

if (!function_exists('admin_gate')) {
    function admin_gate(array $roleBoleh = []): array
    {
        global $db_ready;

        if (empty($_SESSION['id_user'])) {
            header('Location: login.php');
            exit;
        }

        if (!$db_ready) {
            http_response_code(503);
            exit('Database tidak tersambung. Periksa pengaturan di config.php.');
        }

        $id = (int) $_SESSION['id_user'];
        $u  = bem_ambil_akun($id);

        // Akun dihapus / belum disetujui / dinonaktifkan -> keluarkan paksa
        if (!$u || (int) $u['is_approved'] !== 1 || (int) $u['is_active'] !== 1) {
            $_SESSION = [];
            session_destroy();
            header('Location: login.php?info=nonaktif');
            exit;
        }

        $role = strtolower((string) ($u['nama_role'] ?? ''));

        if ($roleBoleh && !in_array($role, $roleBoleh, true)) {
            flash_set('danger', 'Anda tidak memiliki akses ke halaman tersebut.');
            header('Location: dashboard.php');
            exit;
        }

        return [
            'id'       => (int) $u['id_user'],
            'username' => (string) $u['username'],
            'role'     => $role,
            'isAdmin'  => $role === 'admin',
            'isEditor' => $role === 'editor',
        ];
    }
}

// Query string saat ini dengan beberapa parameter diganti/dihapus (nilai null = hapus)
if (!function_exists('qs')) {
    function qs(array $ubah = []): string
    {
        $q = $_GET;
        foreach ($ubah as $k => $v) {
            if ($v === null) {
                unset($q[$k]);
            } else {
                $q[$k] = $v;
            }
        }
        return http_build_query($q);
    }
}

// Nomor halaman aktif dari ?page=
if (!function_exists('halaman_aktif')) {
    function halaman_aktif(): int
    {
        $h = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        return $h > 0 ? $h : 1;
    }
}

// HTML paginasi Bootstrap; mempertahankan filter lain di query string
if (!function_exists('paginasi')) {
    function paginasi(int $total, int $perHal, int $hal): string
    {
        $jmlHal = (int) ceil($total / max(1, $perHal));
        if ($jmlHal <= 1) {
            return '';
        }

        $awal  = max(1, $hal - 2);
        $akhir = min($jmlHal, $hal + 2);
        $out   = '<nav aria-label="Halaman"><ul class="pagination pagination-sm mb-0">';

        $item = function (int $n, string $label, bool $aktif = false, bool $mati = false): string {
            $kelas = 'page-item' . ($aktif ? ' active' : '') . ($mati ? ' disabled' : '');
            $href  = $mati ? '#' : '?' . e(qs(['page' => $n]));
            return '<li class="' . $kelas . '"><a class="page-link" href="' . $href . '">' . $label . '</a></li>';
        };

        $out .= $item($hal - 1, '&laquo;', false, $hal <= 1);
        for ($i = $awal; $i <= $akhir; $i++) {
            $out .= $item($i, (string) $i, $i === $hal);
        }
        $out .= $item($hal + 1, '&raquo;', false, $hal >= $jmlHal);

        return $out . '</ul></nav>';
    }
}

// Cek apakah sebuah kolom ada di tabel (dipakai agar halaman tetap jalan sebelum migrasi)
if (!function_exists('kolom_ada')) {
    function kolom_ada(string $tabel, string $kolom): bool
    {
        global $conn;
        $tabel = preg_replace('/[^a-z0-9_]/i', '', $tabel);
        $r     = $conn->query("SHOW COLUMNS FROM `$tabel` LIKE '" . $conn->real_escape_string($kolom) . "'");
        return $r && $r->num_rows > 0;
    }
}

// Susun WHERE + parameter filter aspirasi dari $_GET (dipakai daftar aspirasi DAN ekspor Excel)
// Alias tabel: a = bem_aspirasi
if (!function_exists('aspirasi_filter')) {
    function aspirasi_filter(array $src): array
    {
        $w = ['1=1'];
        $p = [];

        $q = trim((string) ($src['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $w[]  = "(a.judul LIKE ? OR a.isi LIKE ? OR a.kode_tiket LIKE ? OR a.nama LIKE ?)";
            array_push($p, $like, $like, $like, $like);
        }

        $status = (string) ($src['status'] ?? '');
        if (isset(aspirasi_status()[$status])) {
            $w[] = 'a.status = ?';
            $p[] = $status;
        }

        $kategori = (string) ($src['kategori'] ?? '');
        if (isset(aspirasi_kategori()[$kategori])) {
            $w[] = 'a.kategori = ?';
            $p[] = $kategori;
        }

        $prioritas = (string) ($src['prioritas'] ?? '');
        if (isset(aspirasi_prioritas()[$prioritas])) {
            $w[] = 'a.prioritas = ?';
            $p[] = $prioritas;
        }

        $dari = (string) ($src['dari'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
            $w[] = 'a.created_at >= ?';
            $p[] = $dari . ' 00:00:00';
        }

        $sampai = (string) ($src['sampai'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
            $w[] = 'a.created_at <= ?';
            $p[] = $sampai . ' 23:59:59';
        }

        return [implode(' AND ', $w), $p];
    }
}
