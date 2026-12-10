<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';
include_once 'helpers.php';

// $page_title dan $active_page diisi oleh halaman yang meng-include
// header ini SEBELUM baris include, contoh di index.php:
//   $active_page = 'home';
//   $page_title  = 'Beranda';
$page_title  = $page_title ?? 'Beranda';
$active_page = $active_page ?? 'home';

// Pengumuman aktif (diatur dari admin) dan identitas kabinet
$pengumuman = db_one(
    "SELECT teks, label_tautan, tautan FROM bem_pengumuman
     WHERE is_active = 1
       AND (mulai IS NULL OR mulai <= CURDATE())
       AND (selesai IS NULL OR selesai >= CURDATE())
     ORDER BY id_pengumuman DESC LIMIT 1"
);
$namaKabinet  = setting('nama_kabinet', 'Kabinet Satu Arah');
$periodeAktif = setting('periode_aktif', '2026/2027');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Portal resmi Badan Eksekutif Mahasiswa Keluarga Mahasiswa Universitas Muhammadiyah Lamongan, <?php echo e($namaKabinet); ?> periode <?php echo e($periodeAktif); ?>." />
    <link rel="icon" type="image/png" href="<?php echo e($baseurl); ?>/logo.png" />
    <title><?php echo e($page_title); ?> | <?php echo e($sitename); ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />

    <!-- style css -->
    <link rel="stylesheet" href="<?php echo e($baseurl); ?>/style.css?v=6" />
</head>
<body>

    <!-- ==========================================
    ANNOUNCEMENT BAR
    ========================================== -->
    <div class="announcement">
        <div class="container announcement-inner">
            <?php if ($pengumuman): ?>
                <span><?php echo e($pengumuman['teks']); ?></span>
                <?php $tautanP = tautan_aman($pengumuman['tautan']); ?>
                <?php if ($tautanP !== ''): ?>
                    <a href="<?php echo e($tautanP); ?>"><?php echo e($pengumuman['label_tautan'] ?: 'Selengkapnya'); ?> <span class="arrow-icon" aria-hidden="true"></span></a>
                <?php endif; ?>
            <?php else: ?>
                <span><b><?php echo e(strtoupper($namaKabinet)); ?></b> · BEM-KM-UMLA <?php echo e($periodeAktif); ?></span>
                <a href="<?php echo e($baseurl); ?>/kontak.php">Hubungi kami <span class="arrow-icon" aria-hidden="true"></span></a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ==========================================
    MAIN HEADER
    ========================================== -->
    <header class="site-header">
        <div class="container nav-wrap">
            <a class="brand" href="<?php echo e($baseurl); ?>/index.php">
                <img class="brand-logo" src="<?php echo e($baseurl); ?>/logo.png" alt="Logo Kabinet Satu Arah" />
                <span>
                    <strong>BEM-KM</strong>
                    <small>Universitas Muhammadiyah Lamongan</small>
                </span>
            </a>

            <button class="menu-toggle" type="button" aria-label="Buka menu" onclick="document.body.classList.toggle('menu-open')">☰</button>

            <nav class="site-nav">
                <a class="<?php echo $active_page === 'home' ? 'active' : ''; ?>" href="<?php echo e($baseurl); ?>/index.php">Beranda</a>
                <a class="<?php echo $active_page === 'tentang' ? 'active' : ''; ?>" href="<?php echo e($baseurl); ?>/tentang_kami.php">Tentang Kami</a>
                <a class="<?php echo $active_page === 'kegiatan' ? 'active' : ''; ?>" href="<?php echo e($baseurl); ?>/kegiatan.php">Kegiatan</a>
                <a class="<?php echo $active_page === 'layanan' ? 'active' : ''; ?>" href="<?php echo e($baseurl); ?>/layanan.php">Layanan Mahasiswa</a>
                <a class="<?php echo $active_page === 'artikel' ? 'active' : ''; ?>" href="<?php echo e($baseurl); ?>/kategori.php?slug=artikel">Artikel &amp; Opini</a>
                <a class="nav-cta" href="<?php echo e($baseurl); ?>/layanan.php#aspirasi">Sampaikan Aspirasi <span class="arrow-icon" aria-hidden="true"></span></a>
            </nav>
        </div>
    </header>

    <main>
