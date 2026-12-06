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
// VALIDASI PARAMETER & AMBIL DATA KATEGORI
// (butuh nama file gambar untuk dihapus dari disk sebelum baris di database dihapus)
// ==========================================
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: kategori.php?error=id_invalid');
    exit;
}
$id_term = (int) $_GET['id'];

$stmtCek = $conn->prepare("SELECT id_term, gambar FROM bem_term WHERE id_term = ? AND tipe = 'kategori'");
$stmtCek->bind_param('i', $id_term);
$stmtCek->execute();
$kategori = $stmtCek->get_result()->fetch_assoc();

if (!$kategori) {
    header('Location: kategori.php?error=not_found');
    exit;
}

// ==========================================
// PROSES HAPUS
// Hapus relasi ke artikel dulu (bem_term_relation) -- ini TIDAK menghapus artikelnya,
// hanya melepas kaitan artikel tersebut dengan kategori ini. Artikel yang tadinya
// pakai kategori ini akan tampil tanpa badge kategori di halaman publik.
// ==========================================
$stmtRelasi = $conn->prepare("DELETE FROM bem_term_relation WHERE id_term = ?");
$stmtRelasi->bind_param('i', $id_term);
$stmtRelasi->execute();

$stmtHapus = $conn->prepare("DELETE FROM bem_term WHERE id_term = ? AND tipe = 'kategori'");
$stmtHapus->bind_param('i', $id_term);
$berhasil = $stmtHapus->execute();

// Hapus file gambar fisik dari disk, HANYA setelah baris database berhasil dihapus
if ($berhasil && !empty($kategori['gambar'])) {
    $pathFile = __DIR__ . '/uploads/' . $kategori['gambar'];
    if (file_exists($pathFile)) {
        @unlink($pathFile);
    }
}

if ($berhasil) {
    header('Location: kategori.php?sukses=hapus');
} else {
    header('Location: kategori.php?error=gagal_hapus');
}
exit;