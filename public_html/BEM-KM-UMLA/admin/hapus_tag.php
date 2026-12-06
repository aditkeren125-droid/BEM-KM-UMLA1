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
// PROTEKSI ROLE: halaman ini khusus admin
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

if ($nama_role !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// ==========================================
// VALIDASI PARAMETER
// ==========================================
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: tag.php?error=id_invalid');
    exit;
}
$id_term = (int) $_GET['id'];

// Pastikan ini beneran tag (bukan kategori) sebelum dihapus
$stmtCek = $conn->prepare("SELECT id_term FROM bem_term WHERE id_term = ? AND tipe = 'tag'");
$stmtCek->bind_param('i', $id_term);
$stmtCek->execute();
$tagAda = $stmtCek->get_result()->fetch_assoc();

if (!$tagAda) {
    header('Location: tag.php?error=not_found');
    exit;
}

// ==========================================
// PROSES HAPUS
// Hapus relasi ke artikel dulu (bem_term_relation) -- ini TIDAK menghapus artikelnya,
// hanya melepas kaitan artikel tersebut dengan tag ini.
// ==========================================
$stmtRelasi = $conn->prepare("DELETE FROM bem_term_relation WHERE id_term = ?");
$stmtRelasi->bind_param('i', $id_term);
$stmtRelasi->execute();

$stmtHapus = $conn->prepare("DELETE FROM bem_term WHERE id_term = ? AND tipe = 'tag'");
$stmtHapus->bind_param('i', $id_term);
$berhasil = $stmtHapus->execute();

if ($berhasil) {
    header('Location: tag.php?sukses=hapus');
} else {
    header('Location: tag.php?error=gagal_hapus');
}
exit;