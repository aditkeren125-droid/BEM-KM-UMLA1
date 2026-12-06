<?php
if (session_status() === PHP_SESSION_NONE) { session_name('bem_sid'); session_start(); }
include '../config.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$konfirmasiPassword = $_POST['confirm_password'] ?? '';

// ---------- Validasi dasar ----------
if ($username === '' || $email === '') {
    header("Location: profile.php?error=" . urlencode('Username dan email wajib diisi'));
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: profile.php?error=" . urlencode('Format email tidak valid'));
    exit;
}

// ---------- Password bersifat OPSIONAL: hanya diproses kalau field-nya diisi ----------
$gantiPassword = ($password !== '');

if ($gantiPassword) {
    if (strlen($password) < 6) {
        header("Location: profile.php?error=" . urlencode('Password minimal 6 karakter'));
        exit;
    }
    if ($password !== $konfirmasiPassword) {
        header("Location: profile.php?error=" . urlencode('Konfirmasi password tidak cocok'));
        exit;
    }
}

// ---------- Update ke database ----------
// Query dibuat dinamis: kolom password hanya ikut di-UPDATE kalau user memang mengisi password baru,
// supaya tidak menimpa password lama dengan string kosong kalau field-nya dikosongkan.
if ($gantiPassword) {
    // Pakai password_hash(); login.php juga masih menerima hash MD5 lama lalu otomatis mengganti ke hash ini
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE bem_user SET username = ?, email = ?, password = ? WHERE id_user = ?");
    $stmt->bind_param("sssi", $username, $email, $passwordHash, $id_user);
} else {
    $stmt = $conn->prepare("UPDATE bem_user SET username = ?, email = ? WHERE id_user = ?");
    $stmt->bind_param("ssi", $username, $email, $id_user);
}

if ($stmt->execute()) {
    $_SESSION['username'] = $username;
    $_SESSION['email']    = $email;
    header("Location: dashboard.php?success=" . urlencode('Profil berhasil diperbarui'));
    exit;
} else {
    header("Location: profile.php?error=" . urlencode('Gagal memperbarui profil'));
    exit;
}