<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';

$active_page = '';
$page_title  = 'Kontak';
$breadcrumb  = ['Home' => 'index.php', 'Kontak' => 'active'];
include 'header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="sidebar-widget">
            <h1 class="h3 mb-3">Hubungi Kami</h1>

            <p>
                Punya pertanyaan, kritik, saran, atau ingin melaporkan sesuatu terkait konten di
                PojokLogika? Silakan hubungi kami melalui informasi di bawah ini.
            </p>

            <ul class="list-unstyled mt-4">
                <li class="mb-2"><i class="fas fa-envelope me-2 text-primary"></i> redaksi@PojokLogika.example</li>
                <li class="mb-2"><i class="fas fa-phone me-2 text-primary"></i> (021) 000-0000</li>
                <li class="mb-2"><i class="fas fa-map-marker-alt me-2 text-primary"></i> Alamat kantor belum diisi</li>
            </ul>

            <p class="text-muted small mt-4">
                Informasi kontak di atas masih berupa placeholder — silakan ganti dengan data yang sebenarnya.
            </p>
        </div>
    </div>

    <?php include 'sidebar.php'; ?>
</div>

<?php include 'footer.php'; ?>