<?php
$active_page = 'kontak';
$page_title  = 'Kontak';
include 'header.php';

$emailK = setting('email_kontak', 'bemkm@umla.ac.id');
?>

<!-- ==========================================
HERO
========================================== -->
<section class="page-hero">
    <div class="container">
        <p class="eyebrow">HUBUNGI KAMI</p>
        <h1>Mari mulai<br><em>percakapan.</em></h1>
        <p>Ada pertanyaan, ide, atau ingin berkolaborasi? Sampaikan melalui kanal resmi BEM-KM-UMLA.</p>
        <a class="btn btn-primary" href="mailto:<?php echo e($emailK); ?>">Kirim email <span class="arrow-icon" aria-hidden="true"></span></a>
    </div>
</section>

<!-- ==========================================
KANAL KONTAK
========================================== -->
<section class="section">
    <div class="container service-grid">
        <div class="service-card">
            <span class="service-kicker">EMAIL</span>
            <h3><?php echo e($emailK); ?></h3>
            <p>Untuk aspirasi, kolaborasi, media, dan kebutuhan kelembagaan.</p>
        </div>

        <div class="service-card">
            <span class="service-kicker">SEKRETARIAT</span>
            <h3><?php echo e(setting('nama_sekretariat', 'Griya Mahasiswa')); ?></h3>
            <p><?php echo e_br(setting('alamat_sekretariat', 'Universitas Muhammadiyah Lamongan, Lamongan, Jawa Timur')); ?></p>
        </div>

        <div class="service-card">
            <span class="service-kicker">MEDIA SOSIAL</span>
            <h3><?php echo e(setting('instagram', '@bemkm.umla')); ?></h3>
            <p>Ikuti kabar dan agenda terbaru BEM-KM-UMLA.</p>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
