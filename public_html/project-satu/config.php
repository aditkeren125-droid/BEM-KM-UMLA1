<?php
// config.php

$db_host = 'localhost'; // Sesuaikan dengan host database Anda
$db_user = 'u774924060_udbdevaditya';      // Sesuaikan dengan username database Anda
$db_pass = 'U=3ntNXSV';          // Sesuaikan dengan password database Anda (kosong jika XAMPP default)
$db_name = 'u774924060_dbdevaditya'; // Ganti dengan nama database Anda


// Membuat koneksi
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Mengecek koneksi
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>