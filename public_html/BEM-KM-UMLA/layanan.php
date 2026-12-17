<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';
include_once 'helpers.php';

$active_page = 'layanan';
$page_title  = 'Layanan Mahasiswa';
include 'header.php';
$emailL = setting('email_kontak', 'bemkm@umla.ac.id');
?>
<section class="page-hero">
    <div class="container">
        <p class="eyebrow">LAYANAN MAHASISWA</p>
        <h1>Suaramu,<br><em>gerakan kami.</em></h1>
        <p>
            Gunakan kanal layanan BEM-KM-UMLA untuk melapor lewat LaporPres, bergabung sebagai volunteer,
            atau mengajukan kolaborasi.
        </p>
    </div>
</section>

<section class="section">
    <div class="container service-grid">
        <div class="service-card service-main">
            <span class="service-kicker">ADVOKASI</span>
            <h3>LaporPres</h3>
            <p>Formulir digital untuk laporan UKT, fasilitas kampus, akademik, kemahasiswaan, dan isu lain yang perlu dikawal.</p>
            <a class="btn btn-dark" href="laporpres.php">Buka LaporPres</a>
        </div>

        <div id="volunteer" class="service-card">
            <span class="service-icon">✦</span>
            <span class="service-kicker">KONTRIBUSI</span>
            <h3>Volunteer</h3>
            <p>Daftarkan diri untuk terlibat dalam aksi sosial, kepanitiaan, dan program pemberdayaan.</p>
            <a class="text-action" href="mailto:<?php echo e($emailL); ?>?subject=Pendaftaran%20Volunteer">Daftar volunteer</a>
        </div>

        <div id="kolaborasi" class="service-card">
            <span class="service-icon">⌁</span>
            <span class="service-kicker">KOLABORASI</span>
            <h3>Ruang Kolaborasi</h3>
            <p>Ormawa dan komunitas dapat mengajukan gagasan program bersama BEM-KM-UMLA.</p>
            <a class="text-action" href="mailto:<?php echo e($emailL); ?>?subject=Pengajuan%20Kolaborasi">Ajukan kolaborasi</a>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
