<?php
// Mulai sesi agar PHP tahu sesi mana yang sedang aktif
if (session_status() === PHP_SESSION_NONE) { session_name('bem_sid'); session_start(); }

// Hapus semua variabel sesi (seperti user_id, email, role)
session_unset();

// Hancurkan sesi sepenuhnya dari memori server
session_destroy();

// Arahkan pengguna kembali ke halaman index (router utama)
header("Location: login.php");
exit();
?>