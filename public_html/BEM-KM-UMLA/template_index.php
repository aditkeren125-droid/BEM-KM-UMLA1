<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Berita Online - Portal Resmi BEM-KM-UMLA</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

    <style>
        /* ============================================
           ROOT VARIABLES - Override Bootstrap
           ============================================ */
        :root {
            --bs-primary: #1a237e;
            --bs-primary-rgb: 26, 35, 126;
            --bs-secondary: #37474f;
            --bs-secondary-rgb: 55, 71, 79;
            --bs-success: #2e7d32;
            --bs-info: #00695c;
            --bs-warning: #e65100;
            --bs-danger: #b71c1c;
            --bs-light: #f5f5f5;
            --bs-dark: #212121;
            --bs-body-font-size: 14px;
            --bs-body-font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            --bs-body-color: #333;
            --bs-body-bg: #f8f9fa;
            --bs-border-color: #dee2e6;
            --bs-link-color: #1a237e;
            --bs-link-hover-color: #0d1442;
        }

        /* Container max-width 1000px */
        .container {
            max-width: 1000px;
        }

        /* ============================================
           GLOBAL STYLES
           ============================================ */
        body {
            font-size: 14px;
            background: #f8f9fa;
            color: #333;
            line-height: 1.6;
        }

        a {
            text-decoration: none;
            color: var(--bs-primary);
        }
        a:hover {
            color: var(--bs-link-hover-color);
        }
        .minimal-mark {
            display: inline-block;
            width: 8px;
            height: 8px;
            border: 1px solid currentColor;
            border-radius: 50%;
            vertical-align: middle;
        }
        .btn:not(.btn-link):not(.btn-close) {
            border-color: currentColor;
            background: transparent !important;
            color: var(--bs-body-color);
            transition: color 180ms ease, background-color 180ms ease, border-color 180ms ease, transform 180ms ease;
        }
        .btn:not(.btn-link):not(.btn-close):hover,
        .btn:not(.btn-link):not(.btn-close):focus-visible,
        .btn:not(.btn-link):not(.btn-close):active {
            border-color: #2a1135;
            background: #2a1135 !important;
            color: #f4cf5c !important;
        }
        .btn:not(.btn-link):not(.btn-close):hover {
            transform: translateY(-1px);
        }

        img {
            max-width: 100%;
            height: auto;
        }

        /* ============================================
           HEADER / NAVBAR
           ============================================ */
        .top-header {
            background: var(--bs-dark);
            color: #fff;
            padding: 6px 0;
            font-size: 12px;
        }
        .top-header a {
            color: #bbb;
        }
        .top-header a:hover {
            color: #fff;
        }

        .main-header {
            background: #fff;
            border-bottom: 1px solid var(--bs-border-color);
            padding: 16px 0;
        }
        .main-header .logo {
            font-size: 28px;
            font-weight: 700;
            color: var(--bs-primary);
            letter-spacing: -1px;
        }
        .main-header .logo span {
            color: var(--bs-secondary);
        }

        .navbar-main {
            background: var(--bs-primary);
            padding: 0;
        }
        .navbar-main .navbar-nav .nav-link {
            color: rgba(255, 255, 255, 0.85);
            padding: 12px 18px;
            font-weight: 500;
            font-size: 13px;
            border-right: 1px solid rgba(255, 255, 255, 0.08);
        }
        .navbar-main .navbar-nav .nav-link:hover,
        .navbar-main .navbar-nav .nav-link.active {
            color: #fff;
            background: rgba(255, 255, 255, 0.1);
        }
        .navbar-main .navbar-nav .nav-link:last-child {
            border-right: none;
        }

        .navbar-main .search-form {
            padding: 4px 0;
        }
        .navbar-main .search-form .form-control {
            border: none;
            border-radius: 0;
            font-size: 13px;
            padding: 6px 14px;
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            width: 200px;
        }
        .navbar-main .search-form .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }
        .navbar-main .search-form .btn-search {
            background: rgba(255, 255, 255, 0.15);
            border: none;
            color: #fff;
            padding: 6px 14px;
            border-radius: 0;
        }
        .navbar-main .search-form .btn-search:hover {
            background: rgba(255, 255, 255, 0.25);
        }

        /* ============================================
           BREADCRUMB
           ============================================ */
        .breadcrumb-custom {
            background: #fff;
            padding: 10px 0;
            border-bottom: 1px solid var(--bs-border-color);
            font-size: 12px;
        }
        .breadcrumb-custom .breadcrumb {
            margin: 0;
            background: transparent;
            padding: 0;
        }
        .breadcrumb-custom .breadcrumb-item a {
            color: var(--bs-secondary);
        }
        .breadcrumb-custom .breadcrumb-item.active {
            color: var(--bs-primary);
        }

        /* ============================================
           SWIPER SLIDER
           ============================================ */
        .swiper-berita {
            width: 100%;
            height: 380px;
            margin-bottom: 30px;
            border-radius: 4px;
            overflow: hidden;
        }
        .swiper-berita .swiper-slide {
            position: relative;
            background: #1a1a1a;
        }
        .swiper-berita .swiper-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.8;
        }
        .swiper-berita .slide-content {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 40px 40px 30px;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.85) 0%, transparent 100%);
            color: #fff;
        }
        .swiper-berita .slide-content .badge-category {
            display: inline-block;
            background: var(--bs-primary);
            color: #fff;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }
        .swiper-berita .slide-content h2 {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 8px;
            line-height: 1.3;
        }
        .swiper-berita .slide-content h2 a {
            color: #fff;
        }
        .swiper-berita .slide-content h2 a:hover {
            color: #ddd;
        }
        .swiper-berita .slide-content p {
            font-size: 14px;
            opacity: 0.85;
            margin-bottom: 6px;
        }
        .swiper-berita .slide-content .meta {
            font-size: 12px;
            opacity: 0.7;
        }
        .swiper-berita .slide-content .meta i {
            margin-right: 4px;
        }

        /* Swiper Pagination & Navigation */
        .swiper-berita .swiper-pagination-bullet {
            background: rgba(255, 255, 255, 0.5);
            opacity: 1;
        }
        .swiper-berita .swiper-pagination-bullet-active {
            background: #fff;
        }
        .swiper-berita .swiper-button-next,
        .swiper-berita .swiper-button-prev {
            color: rgba(255, 255, 255, 0.7);
            width: 40px;
            height: 40px;
            background: rgba(0, 0, 0, 0.4);
            border-radius: 50%;
        }
        .swiper-berita .swiper-button-next:hover,
        .swiper-berita .swiper-button-prev:hover {
            background: rgba(0, 0, 0, 0.7);
            color: #fff;
        }
        .swiper-berita .swiper-button-next::after,
        .swiper-berita .swiper-button-prev::after {
            font-size: 16px;
            font-weight: 700;
        }

        /* ============================================
           POST CARDS
           ============================================ */
        .post-card {
            background: #fff;
            border: 1px solid var(--bs-border-color);
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 24px;
            transition: box-shadow 0.15s ease;
        }
        .post-card:hover {
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
        }

        .post-card .post-img {
            position: relative;
            overflow: hidden;
            background: #e9ecef;
        }
        .post-card .post-img img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .post-card .post-img .badge-category {
            position: absolute;
            top: 12px;
            left: 12px;
            background: var(--bs-primary);
            color: #fff;
            font-size: 10px;
            font-weight: 600;
            padding: 3px 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .post-card .post-body {
            padding: 18px 20px 16px;
        }
        .post-card .post-body .post-title {
            font-size: 18px;
            font-weight: 700;
            line-height: 1.4;
            margin-bottom: 8px;
        }
        .post-card .post-body .post-title a {
            color: #222;
        }
        .post-card .post-body .post-title a:hover {
            color: var(--bs-primary);
        }
        .post-card .post-body .post-excerpt {
            font-size: 13px;
            color: #666;
            margin-bottom: 10px;
            line-height: 1.5;
        }
        .post-card .post-body .post-meta {
            font-size: 12px;
            color: #888;
        }
        .post-card .post-body .post-meta i {
            margin-right: 4px;
        }
        .post-card .post-body .post-meta .separator {
            margin: 0 8px;
            color: #ddd;
        }

        /* ============================================
           SIDEBAR
           ============================================ */
        .sidebar-widget {
            background: #fff;
            border: 1px solid var(--bs-border-color);
            border-radius: 4px;
            padding: 18px 20px 14px;
            margin-bottom: 24px;
        }
        .sidebar-widget .widget-title {
            font-size: 16px;
            font-weight: 700;
            color: #222;
            padding-bottom: 10px;
            margin-bottom: 14px;
            border-bottom: 2px solid var(--bs-primary);
            position: relative;
        }
        .sidebar-widget .widget-title::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 40px;
            height: 2px;
            background: var(--bs-primary);
        }

        /* Popular / Recent List */
        .list-post-side {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .list-post-side li {
            display: flex;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .list-post-side li:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .list-post-side li .thumb {
            flex: 0 0 70px;
            height: 50px;
            background: #e9ecef;
            overflow: hidden;
            border-radius: 3px;
        }
        .list-post-side li .thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .list-post-side li .info {
            flex: 1;
        }
        .list-post-side li .info .title {
            font-size: 13px;
            font-weight: 600;
            line-height: 1.3;
            margin-bottom: 2px;
        }
        .list-post-side li .info .title a {
            color: #222;
        }
        .list-post-side li .info .title a:hover {
            color: var(--bs-primary);
        }
        .list-post-side li .info .date {
            font-size: 11px;
            color: #999;
        }

        /* Category list */
        .category-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .category-list li {
            padding: 6px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .category-list li:last-child {
            border-bottom: none;
        }
        .category-list li a {
            display: flex;
            justify-content: space-between;
            color: #444;
            font-size: 13px;
        }
        .category-list li a:hover {
            color: var(--bs-primary);
        }
        .category-list li a .count {
            color: #999;
            font-size: 12px;
        }

        /* Tag Cloud */
        .tag-cloud {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .tag-cloud a {
            background: #f0f0f0;
            color: #555;
            padding: 4px 14px;
            font-size: 12px;
            border-radius: 3px;
            border: 1px solid #e8e8e8;
        }
        .tag-cloud a:hover {
            background: var(--bs-primary);
            color: #fff;
            border-color: var(--bs-primary);
        }

        /* ============================================
           PAGINATION
           ============================================ */
        .pagination-custom .page-link {
            color: var(--bs-secondary);
            border-color: var(--bs-border-color);
            font-size: 13px;
            padding: 6px 14px;
        }
        .pagination-custom .page-link:hover {
            background: var(--bs-primary);
            color: #fff;
            border-color: var(--bs-primary);
        }
        .pagination-custom .page-item.active .page-link {
            background: var(--bs-primary);
            border-color: var(--bs-primary);
            color: #fff;
        }

        /* ============================================
           FOOTER
           ============================================ */
        .footer-main {
            background: var(--bs-dark);
            color: #bbb;
            padding: 40px 0 20px;
            margin-top: 40px;
            border-top: 3px solid var(--bs-primary);
        }
        .footer-main h5 {
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 16px;
        }
        .footer-main a {
            color: #aaa;
            font-size: 13px;
        }
        .footer-main a:hover {
            color: #fff;
        }
        .footer-main .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .footer-main .footer-links li {
            padding: 4px 0;
        }
        .footer-main .footer-links li a {
            color: #aaa;
        }
        .footer-main .footer-links li a:hover {
            color: #fff;
            padding-left: 4px;
        }
        .footer-main .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            padding-top: 16px;
            margin-top: 24px;
            font-size: 12px;
            color: #777;
        }

        /* ============================================
           RESPONSIVE
           ============================================ */
        @media (max-width: 991px) {
            .navbar-main .navbar-nav .nav-link {
                border-right: none;
                border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            }
            .swiper-berita {
                height: 300px;
            }
            .swiper-berita .slide-content h2 {
                font-size: 20px;
            }
            .swiper-berita .slide-content {
                padding: 24px 20px 18px;
            }
        }

        @media (max-width: 767px) {
            .swiper-berita {
                height: 250px;
            }
            .swiper-berita .slide-content h2 {
                font-size: 17px;
            }
            .swiper-berita .slide-content p {
                font-size: 13px;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }
            .swiper-berita .swiper-button-next,
            .swiper-berita .swiper-button-prev {
                display: none;
            }
            .main-header .logo {
                font-size: 22px;
            }
            .post-card .post-img img {
                height: 180px;
            }
            .navbar-main .search-form .form-control {
                width: 140px;
            }
        }

        @media (max-width: 576px) {
            .swiper-berita {
                height: 220px;
            }
            .swiper-berita .slide-content h2 {
                font-size: 15px;
            }
            .swiper-berita .slide-content .meta {
                font-size: 10px;
            }
            .post-card .post-body .post-title {
                font-size: 16px;
            }
            .top-header {
                font-size: 11px;
                padding: 4px 0;
            }
        }
    </style>
</head>
<body>

    <!-- ==========================================
    TOP HEADER
    ========================================== -->
    <div class="top-header">
        <div class="container d-flex justify-content-between align-items-center">
            <span>
                <i class="far fa-calendar-alt me-1"></i> Selasa, 28 Juli 2026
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
            <div class="logo">
                Berita<span>Online</span>
            </div>
            <div class="text-end d-none d-md-block">
                <span class="text-muted" style="font-size:12px;">Portal Resmi BEM-KM-UMLA</span>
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
                    <li class="nav-item"><a class="nav-link active" href="#"><i class="fas fa-home me-1"></i> Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Politik</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Ekonomi</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Teknologi</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Olahraga</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Kesehatan</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Hiburan</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Internasional</a></li>
                </ul>
                <form class="search-form d-flex" role="search">
                    <input class="form-control" type="search" placeholder="Cari berita..." aria-label="Search" />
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
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Berita Terbaru</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- ==========================================
    MAIN CONTENT
    ========================================== -->
    <main class="py-4">
        <div class="container">

            <!-- ===== SWIPER SLIDER ===== -->
            <div class="swiper swiper-berita">
                <div class="swiper-wrapper">

                    <!-- Slide 1 -->
                    <div class="swiper-slide">
                        <img src="https://picsum.photos/seed/news1/1000/500" alt="Berita Utama" />
                        <div class="slide-content">
                            <span class="badge-category">Politik</span>
                            <h2><a href="#">Pemerintah Umumkan Kebijakan Baru untuk Pemulihan Ekonomi</a></h2>
                            <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</p>
                            <div class="meta">
                                <i class="far fa-user"></i> Admin &bull;
                                <i class="far fa-calendar-alt"></i> 28 Juli 2026 &bull;
                                <i class="far fa-eye"></i> 1.234
                            </div>
                        </div>
                    </div>

                    <!-- Slide 2 -->
                    <div class="swiper-slide">
                        <img src="https://picsum.photos/seed/news2/1000/500" alt="Berita Utama" />
                        <div class="slide-content">
                            <span class="badge-category">Teknologi</span>
                            <h2><a href="#">Inovasi AI Terbaru yang Mengubah Dunia Digital</a></h2>
                            <p>Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.</p>
                            <div class="meta">
                                <i class="far fa-user"></i> Redaksi &bull;
                                <i class="far fa-calendar-alt"></i> 27 Juli 2026 &bull;
                                <i class="far fa-eye"></i> 987
                            </div>
                        </div>
                    </div>

                    <!-- Slide 3 -->
                    <div class="swiper-slide">
                        <img src="https://picsum.photos/seed/news3/1000/500" alt="Berita Utama" />
                        <div class="slide-content">
                            <span class="badge-category">Olahraga</span>
                            <h2><a href="#">Timnas Indonesia Siap Hadapi Laga Kualifikasi Piala Dunia</a></h2>
                            <p>Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.</p>
                            <div class="meta">
                                <i class="far fa-user"></i> Sport Team &bull;
                                <i class="far fa-calendar-alt"></i> 26 Juli 2026 &bull;
                                <i class="far fa-eye"></i> 2.456
                            </div>
                        </div>
                    </div>

                    <!-- Slide 4 -->
                    <div class="swiper-slide">
                        <img src="https://picsum.photos/seed/news4/1000/500" alt="Berita Utama" />
                        <div class="slide-content">
                            <span class="badge-category">Ekonomi</span>
                            <h2><a href="#">Nilai Tukar Rupiah Menguat di Tengah Ketidakpastian Global</a></h2>
                            <p>Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.</p>
                            <div class="meta">
                                <i class="far fa-user"></i> Bisnis &bull;
                                <i class="far fa-calendar-alt"></i> 25 Juli 2026 &bull;
                                <i class="far fa-eye"></i> 1.876
                            </div>
                        </div>
                    </div>

                </div>
                <!-- Pagination & Navigation -->
                <div class="swiper-pagination"></div>
                <div class="swiper-button-next"></div>
                <div class="swiper-button-prev"></div>
            </div>

            <!-- ===== CONTENT ROW ===== -->
            <div class="row g-4">

                <!-- LEFT CONTENT -->
                <div class="col-lg-8">

                    <!-- Section Title -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold" style="font-size:18px; color:#222;">
                            <i class="fas fa-newspaper me-2" style="color:var(--bs-primary);"></i> Berita Terbaru
                        </h5>
                        <a href="#" class="text-muted" style="font-size:13px;">Lihat Semua <span class="minimal-mark ms-1" aria-hidden="true"></span></a>
                    </div>

                    <!-- Post List -->
                    <div class="row g-3">

                        <!-- Post 1 -->
                        <div class="col-md-6">
                            <div class="post-card">
                                <div class="post-img">
                                    <img src="https://picsum.photos/seed/post1/400/250" alt="Post" />
                                    <span class="badge-category">Politik</span>
                                </div>
                                <div class="post-body">
                                    <h3 class="post-title"><a href="#">DPR Sahkan RUU Baru untuk Perlindungan Data Pribadi</a></h3>
                                    <p class="post-excerpt">Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor...</p>
                                    <div class="post-meta">
                                        <i class="far fa-user"></i> Admin
                                        <span class="separator">|</span>
                                        <i class="far fa-calendar-alt"></i> 28 Juli 2026
                                        <span class="separator">|</span>
                                        <i class="far fa-eye"></i> 342
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Post 2 -->
                        <div class="col-md-6">
                            <div class="post-card">
                                <div class="post-img">
                                    <img src="https://picsum.photos/seed/post2/400/250" alt="Post" />
                                    <span class="badge-category">Teknologi</span>
                                </div>
                                <div class="post-body">
                                    <h3 class="post-title"><a href="#">Apple Luncurkan iPhone Terbaru dengan Fitur AI Canggih</a></h3>
                                    <p class="post-excerpt">Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi...</p>
                                    <div class="post-meta">
                                        <i class="far fa-user"></i> Redaksi
                                        <span class="separator">|</span>
                                        <i class="far fa-calendar-alt"></i> 27 Juli 2026
                                        <span class="separator">|</span>
                                        <i class="far fa-eye"></i> 521
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Post 3 -->
                        <div class="col-md-6">
                            <div class="post-card">
                                <div class="post-img">
                                    <img src="https://picsum.photos/seed/post3/400/250" alt="Post" />
                                    <span class="badge-category">Olahraga</span>
                                </div>
                                <div class="post-body">
                                    <h3 class="post-title"><a href="#">Jadwal Lengkap Pertandingan Liga Champions 2026/2027</a></h3>
                                    <p class="post-excerpt">Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore...</p>
                                    <div class="post-meta">
                                        <i class="far fa-user"></i> Sport Team
                                        <span class="separator">|</span>
                                        <i class="far fa-calendar-alt"></i> 26 Juli 2026
                                        <span class="separator">|</span>
                                        <i class="far fa-eye"></i> 789
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Post 4 -->
                        <div class="col-md-6">
                            <div class="post-card">
                                <div class="post-img">
                                    <img src="https://picsum.photos/seed/post4/400/250" alt="Post" />
                                    <span class="badge-category">Kesehatan</span>
                                </div>
                                <div class="post-body">
                                    <h3 class="post-title"><a href="#">Tips Menjaga Kesehatan di Musim Pancaroba</a></h3>
                                    <p class="post-excerpt">Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia...</p>
                                    <div class="post-meta">
                                        <i class="far fa-user"></i> Health Team
                                        <span class="separator">|</span>
                                        <i class="far fa-calendar-alt"></i> 25 Juli 2026
                                        <span class="separator">|</span>
                                        <i class="far fa-eye"></i> 234
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Post 5 -->
                        <div class="col-md-6">
                            <div class="post-card">
                                <div class="post-img">
                                    <img src="https://picsum.photos/seed/post5/400/250" alt="Post" />
                                    <span class="badge-category">Hiburan</span>
                                </div>
                                <div class="post-body">
                                    <h3 class="post-title"><a href="#">Film Indonesia Tembus 1 Juta Penonton di Hari Pertama</a></h3>
                                    <p class="post-excerpt">Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod...</p>
                                    <div class="post-meta">
                                        <i class="far fa-user"></i> Admin
                                        <span class="separator">|</span>
                                        <i class="far fa-calendar-alt"></i> 24 Juli 2026
                                        <span class="separator">|</span>
                                        <i class="far fa-eye"></i> 1.023
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Post 6 -->
                        <div class="col-md-6">
                            <div class="post-card">
                                <div class="post-img">
                                    <img src="https://picsum.photos/seed/post6/400/250" alt="Post" />
                                    <span class="badge-category">Internasional</span>
                                </div>
                                <div class="post-body">
                                    <h3 class="post-title"><a href="#">KTT G20 Sepakati Langkah Atasi Krisis Pangan Global</a></h3>
                                    <p class="post-excerpt">Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi...</p>
                                    <div class="post-meta">
                                        <i class="far fa-user"></i> Redaksi
                                        <span class="separator">|</span>
                                        <i class="far fa-calendar-alt"></i> 23 Juli 2026
                                        <span class="separator">|</span>
                                        <i class="far fa-eye"></i> 567
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Pagination -->
                    <nav aria-label="Page navigation" class="mt-3">
                        <ul class="pagination pagination-custom justify-content-center">
                            <li class="page-item disabled"><a class="page-link" href="#" aria-label="Halaman sebelumnya"><span class="minimal-mark" aria-hidden="true"></span></a></li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item"><a class="page-link" href="#">2</a></li>
                            <li class="page-item"><a class="page-link" href="#">3</a></li>
                            <li class="page-item"><a class="page-link" href="#">4</a></li>
                            <li class="page-item"><a class="page-link" href="#">5</a></li>
                            <li class="page-item"><a class="page-link" href="#" aria-label="Halaman berikutnya"><span class="minimal-mark" aria-hidden="true"></span></a></li>
                        </ul>
                    </nav>

                </div>

                <!-- SIDEBAR -->
                <div class="col-lg-4">

                    <!-- Search Widget -->
                    <div class="sidebar-widget">
                        <h5 class="widget-title">Cari Berita</h5>
                        <div class="input-group">
                            <input type="text" class="form-control" placeholder="Kata kunci..." style="font-size:13px;" />
                            <button class="btn btn-primary" type="button" style="font-size:13px; background:var(--bs-primary); border-color:var(--bs-primary);">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Popular Posts -->
                    <div class="sidebar-widget">
                        <h5 class="widget-title"><i class="fas fa-fire me-2" style="color:#e65100;"></i> Populer</h5>
                        <ul class="list-post-side">
                            <li>
                                <div class="thumb"><img src="https://picsum.photos/seed/pop1/100/70" alt="thumb" /></div>
                                <div class="info">
                                    <div class="title"><a href="#">Kebijakan Baru Pemerintah untuk UMKM di 2026</a></div>
                                    <div class="date"><i class="far fa-eye"></i> 3.456 views</div>
                                </div>
                            </li>
                            <li>
                                <div class="thumb"><img src="https://picsum.photos/seed/pop2/100/70" alt="thumb" /></div>
                                <div class="info">
                                    <div class="title"><a href="#">Tips Investasi Aman untuk Pemula di Tengah Inflasi</a></div>
                                    <div class="date"><i class="far fa-eye"></i> 2.891 views</div>
                                </div>
                            </li>
                            <li>
                                <div class="thumb"><img src="https://picsum.photos/seed/pop3/100/70" alt="thumb" /></div>
                                <div class="info">
                                    <div class="title"><a href="#">5 Destinasi Wisata Terbaik di Indonesia 2026</a></div>
                                    <div class="date"><i class="far fa-eye"></i> 2.345 views</div>
                                </div>
                            </li>
                            <li>
                                <div class="thumb"><img src="https://picsum.photos/seed/pop4/100/70" alt="thumb" /></div>
                                <div class="info">
                                    <div class="title"><a href="#">Perkembangan Kasus Hukum yang Sedang Viral</a></div>
                                    <div class="date"><i class="far fa-eye"></i> 1.987 views</div>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- Categories -->
                    <div class="sidebar-widget">
                        <h5 class="widget-title">Kategori</h5>
                        <ul class="category-list">
                            <li><a href="#">Politik <span class="count">(45)</span></a></li>
                            <li><a href="#">Ekonomi <span class="count">(38)</span></a></li>
                            <li><a href="#">Teknologi <span class="count">(52)</span></a></li>
                            <li><a href="#">Olahraga <span class="count">(29)</span></a></li>
                            <li><a href="#">Kesehatan <span class="count">(33)</span></a></li>
                            <li><a href="#">Hiburan <span class="count">(41)</span></a></li>
                            <li><a href="#">Internasional <span class="count">(27)</span></a></li>
                            <li><a href="#">Pendidikan <span class="count">(19)</span></a></li>
                        </ul>
                    </div>

                    <!-- Tag Cloud -->
                    <div class="sidebar-widget">
                        <h5 class="widget-title">Tag Populer</h5>
                        <div class="tag-cloud">
                            <a href="#">Breaking News</a>
                            <a href="#">Feature</a>
                            <a href="#">Opini</a>
                            <a href="#">Infografis</a>
                            <a href="#">Wawancara</a>
                            <a href="#">Viral</a>
                            <a href="#">Tren</a>
                            <a href="#">Analisis</a>
                            <a href="#">Resensi</a>
                        </div>
                    </div>

                    <!-- Newsletter -->
                    <div class="sidebar-widget" style="background:#f0f4f8; border-color:#dde4ec;">
                        <h5 class="widget-title"><i class="fas fa-envelope me-2"></i> Newsletter</h5>
                        <p style="font-size:13px; color:#555;">Dapatkan berita terbaru langsung di email Anda.</p>
                        <div class="input-group">
                            <input type="email" class="form-control" placeholder="Email Anda..." style="font-size:13px;" />
                            <button class="btn btn-primary" type="button" style="font-size:13px; background:var(--bs-primary); border-color:var(--bs-primary);">
                                Subscribe
                            </button>
                        </div>
                    </div>

                </div>

            </div>

        </div>
    </main>

    <!-- ==========================================
    FOOTER
    ========================================== -->
    <footer class="footer-main">
        <div class="container">
            <div class="row g-4">

                <div class="col-md-4">
                    <h5>Berita<span style="color:var(--bs-primary);">Online</span></h5>
                    <p style="font-size:13px; color:#999; line-height:1.7;">
                        Portal organisasi mahasiswa yang menyajikan informasi terkini dan akurat dari berbagai bidang.
                    </p>
                    <div style="margin-top:12px;">
                        <a href="#" class="me-3" style="color:#aaa;"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="me-3" style="color:#aaa;"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="me-3" style="color:#aaa;"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="me-3" style="color:#aaa;"><i class="fab fa-youtube"></i></a>
                        <a href="#" style="color:#aaa;"><i class="fab fa-tiktok"></i></a>
                    </div>
                </div>

                <div class="col-md-2">
                    <h5>Kategori</h5>
                    <ul class="footer-links">
                        <li><a href="#">Politik</a></li>
                        <li><a href="#">Ekonomi</a></li>
                        <li><a href="#">Teknologi</a></li>
                        <li><a href="#">Olahraga</a></li>
                    </ul>
                </div>

                <div class="col-md-2">
                    <h5>Tentang</h5>
                    <ul class="footer-links">
                        <li><a href="#">Tentang Kami</a></li>
                        <li><a href="#">Redaksi</a></li>
                        <li><a href="#">Karier</a></li>
                        <li><a href="#">Kontak</a></li>
                    </ul>
                </div>

                <div class="col-md-4">
                    <h5>Informasi</h5>
                    <ul class="footer-links">
                        <li><a href="#">Kebijakan Privasi</a></li>
                        <li><a href="#">Syarat & Ketentuan</a></li>
                        <li><a href="#">Pedoman Media Siber</a></li>
                        <li><a href="#">Disclaimer</a></li>
                    </ul>
                </div>

            </div>

            <div class="footer-bottom text-center">
                &copy; 2026 BeritaOnline. All rights reserved.
            </div>
        </div>
    </footer>

    <!-- ==========================================
    SCRIPTS
    ========================================== -->
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js">
    </script>
    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js">
    </script>

    <script>
        // ==========================================
        // INIT SWIPER
        // ==========================================
        const swiper = new Swiper('.swiper-berita', {
            loop: true,
            autoplay: {
                delay: 5000,
                disableOnInteraction: true,
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            effect: 'slide',
            speed: 600,
            breakpoints: {
                0: {
                    slidesPerView: 1,
                },
            },
        });
    </script>

</body>
</html>