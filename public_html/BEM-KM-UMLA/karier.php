<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';

$active_page = '';
$page_title  = 'Karier';
$breadcrumb  = ['Home' => 'index.php', 'Karier' => 'active'];
include 'header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="sidebar-widget">
            <h1 class="h3 mb-3">Karier di BEM-KM-UMLA</h1>

            <p>
                Kami selalu terbuka untuk bekerja sama dengan individu-individu berbakat yang memiliki minat
                di dunia jurnalistik dan media digital — baik sebagai kontributor, editor, maupun posisi
                pendukung lainnya.
            </p>

            <h5 class="mt-4">Menjadi Kontributor</h5>
            <p>
                Siapa pun dapat mendaftar sebagai kontributor melalui halaman
                <a href="<?php echo $baseurl; ?>/admin/register.php">pendaftaran akun</a>. Setelah akun disetujui oleh admin, kontributor
                dapat mulai menulis dan mengirimkan artikel untuk ditinjau oleh tim redaksi.
            </p>

            <h5 class="mt-4">Lowongan Saat Ini</h5>
            <p class="text-muted">
                Belum ada lowongan formal yang dibuka saat ini. Silakan kembali lagi nanti, atau hubungi kami
                melalui halaman <a href="kontak.php">Kontak</a> untuk informasi lebih lanjut.
            </p>

            <p class="text-muted small mt-4">
                Halaman ini masih berupa draf umum — silakan isi dengan informasi lowongan aktual jika ada.
            </p>
        </div>
    </div>

    <?php include 'sidebar.php'; ?>
</div>

<?php include 'footer.php'; ?>