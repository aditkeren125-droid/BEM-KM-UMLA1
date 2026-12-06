<?php
// session_start();

include '../config.php';
//include '../baseurl.php';
//include '../function.php';


if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header('Location: login.php');
    exit;
} else {
    // Jika sudah login, arahkan ke halaman dashboard
    header('Location: dashboard.php');
    exit;
}