<?php
session_start();

include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';

// Halaman publik: tidak ada pengecekan login (guest boleh baca berita).
// $page_title, $active_page, $breadcrumb diisi oleh halaman yang meng-include
// header ini SEBELUM baris include, contoh di index.php:
//   $active_page = 'home';
//   $page_title  = 'Beranda';
//   $breadcrumb  = ['Home' => 'active'];
$page_title  = $page_title ?? 'Beranda';
$active_page = $active_page ?? '';
$breadcrumb  = $breadcrumb ?? ['Home' => 'active'];

// Ambil daftar kategori aktif untuk navbar, urut sesuai kolom `urutan`
$sqlNav    = "SELECT id_term, nama_term, slug
              FROM tb_term
              WHERE tipe = 'kategori' AND is_active = 1
              ORDER BY urutan ASC";
$resultNav = $conn->query($sqlNav);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($page_title); ?> | Pojok Logika - Portal Berita Terpercaya</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

    <!-- style css -->
    <link rel="stylesheet" href="<?php echo $baseurl; ?>/style.css?v=<?php echo time(); ?>" />
</head>
<body>

    <!-- ==========================================
    TOP HEADER
    ========================================== -->
    <div class="top-header">
        <div class="container d-flex justify-content-between align-items-center">
            <span>
                <i class="far fa-calendar-alt me-1"></i>
                <?php
                $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                $now   = time();
                echo $hari[date('w', $now)] . ', ' . date('j', $now) . ' ' . $bulan[(int) date('n', $now)] . ' ' . date('Y', $now);
                ?>
            </span>
            <div>
                <a href="#" class="me-3"><i class="fas fa-rss"></i></a>
                <a href="#" class="me-3"><i class="fab fa-facebook-f"></i></a>
                <a href="#" class="me-3"><i class="fab fa-twitter"></i></a>
                <a href="#" class="me-3"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
    </div>

    <!-- ==========================================
    MAIN HEADER
    ========================================== -->
    <header class="main-header">
        <div class="container d-flex justify-content-between align-items-center">
            <a href="<?php echo $baseurl; ?>/index.php" class="logo">
                Pojok<span>Logika</span>
            </a>
            <div class="text-end d-none d-md-block">
                <span class="text-muted" style="font-size:12px;">Portal Berita Terpercaya</span>
            </div>
        </div>
    </header>

    <!-- ==========================================
    NAVBAR
    ========================================== -->
    <nav class="navbar navbar-expand-lg navbar-main">
        <div class="container">
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $active_page === 'home' ? 'active' : ''; ?>" href="<?php echo $baseurl; ?>/index.php">
                            <i class="fas fa-home me-1"></i> Home
                        </a>
                    </li>
                    <?php if ($resultNav && $resultNav->num_rows > 0): ?>
                        <?php while ($nav = $resultNav->fetch_assoc()): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($active_page === 'kategori-' . $nav['slug']) ? 'active' : ''; ?>"
                                   href="<?php echo $baseurl; ?>/kategori.php?slug=<?php echo urlencode($nav['slug']); ?>">
                                    <?php echo htmlspecialchars($nav['nama_term']); ?>
                                </a>
                            </li>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </ul>
                <form class="search-form d-flex" role="search" action="<?php echo $baseurl; ?>/pencarian.php" method="GET">
                    <input class="form-control" type="search" name="q" placeholder="Cari berita..." aria-label="Search"
                           value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>" />
                    <button class="btn-search" type="submit"><i class="fas fa-search"></i></button>
                </form>
            </div>
        </div>
    </nav>

    <!-- ==========================================
    BREADCRUMB
    ========================================== -->
    <div class="breadcrumb-custom">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <?php
                    // Format $breadcrumb: ['Label' => 'url'] atau ['Label' => 'active'] untuk item terakhir
                    foreach ($breadcrumb as $label => $url):
                        if ($url === 'active'):
                    ?>
                        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($label); ?></li>
                    <?php else: ?>
                        <li class="breadcrumb-item"><a href="<?php echo htmlspecialchars($url); ?>"><?php echo htmlspecialchars($label); ?></a></li>
                    <?php
                        endif;
                    endforeach;
                    ?>
                </ol>
            </nav>
        </div>
    </div>

    <!-- ==========================================
    MAIN CONTENT (dibuka di sini, ditutup di footer.php)
    ========================================== -->
    <main class="py-4">
        <div class="container">