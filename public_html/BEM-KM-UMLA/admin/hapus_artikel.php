<?php
if (session_status() === PHP_SESSION_NONE) { session_name('bem_sid'); session_start(); }
include '../config.php';
include '../function.php';
include '../baseurl.php';

// ==========================================
// PROTEKSI HALAMAN: hanya user yang login boleh akses
// ==========================================
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

$id_user_login = (int) $_SESSION['id_user'];

// ==========================================
// AMBIL ROLE USER YANG LOGIN
// ==========================================
$stmtRole = $conn->prepare(
    "SELECT r.nama_role
     FROM bem_user u
     LEFT JOIN bem_role r ON u.id_role = r.id_role
     WHERE u.id_user = ?"
);
$stmtRole->bind_param('i', $id_user_login);
$stmtRole->execute();
$dataRole  = $stmtRole->get_result()->fetch_assoc();
$nama_role = strtolower($dataRole['nama_role'] ?? '');
$isAdmin   = $nama_role === 'admin';

// ==========================================
// VALIDASI PARAMETER
// ==========================================
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: data_artikel.php?error=id_invalid');
    exit;
}
$id_post = (int) $_GET['id'];

// ==========================================
// AMBIL DATA ARTIKEL YANG MAU DIHAPUS
// (butuh id_user pemiliknya untuk cek hak akses, dan nama file gambar untuk dihapus dari disk)
// ==========================================
$stmtCek = $conn->prepare("SELECT id_post, id_user, gambar FROM bem_post WHERE id_post = ?");
$stmtCek->bind_param('i', $id_post);
$stmtCek->execute();
$post = $stmtCek->get_result()->fetch_assoc();

if (!$post) {
    header('Location: data_artikel.php?error=not_found');
    exit;
}

// ==========================================
// ATURAN HAK AKSES:
// - Admin: boleh hapus artikel siapa saja
// - Kontributor & editor: HANYA boleh hapus artikel miliknya sendiri
// ==========================================
$adalahPemilik = ((int) $post['id_user'] === $id_user_login);

if (!$isAdmin && !$adalahPemilik) {
    header('Location: data_artikel.php?error=forbidden');
    exit;
}

// ==========================================
// PROSES HAPUS
// Urutan: hapus data anak dulu (relasi kategori/tag), baru hapus bem_post.
// CATATAN: gambar & catatan bem_media SENGAJA TIDAK dihapus di sini.
// Gambar tetap tersimpan di galeri media (uploads/ + bem_media) supaya bisa
// dipakai ulang untuk artikel lain. Hapus gambar hanya bisa dilakukan
// manual lewat halaman media.php.
// ==========================================

// 1. Hapus relasi kategori/tag
$stmtRelasi = $conn->prepare("DELETE FROM bem_term_relation WHERE id_post = ?");
$stmtRelasi->bind_param('i', $id_post);
$stmtRelasi->execute();

// 2. Hapus baris artikelnya sendiri
$stmtHapus = $conn->prepare("DELETE FROM bem_post WHERE id_post = ?");
$stmtHapus->bind_param('i', $id_post);
$berhasil = $stmtHapus->execute();

// 3. Lepas kaitan gambar ini dari artikel (bukan hapus filenya) -- supaya
// kolom digunakan_di di bem_media tidak menunjuk ke artikel yang sudah tidak ada
if ($berhasil && !empty($post['gambar'])) {
    $digunakanDi = 'post:' . $id_post;
    $stmtLepasKaitan = $conn->prepare("UPDATE bem_media SET digunakan_di = NULL WHERE digunakan_di = ?");
    $stmtLepasKaitan->bind_param('s', $digunakanDi);
    $stmtLepasKaitan->execute();
}

if ($berhasil) {
    header('Location: data_artikel.php?sukses=hapus');
} else {
    header('Location: data_artikel.php?error=gagal_hapus');
}
exit;