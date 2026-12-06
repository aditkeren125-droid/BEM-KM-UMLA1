<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';

$active_page = '';
$page_title  = 'Tentang Kami';
$breadcrumb  = ['Home' => 'index.php', 'Tentang Kami' => 'active'];
include 'header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="sidebar-widget">
            <h1 class="h3 mb-3">Tentang Kami</h1>

            <p>
                <strong>PojokLogika</strong> adalah portal berita digital yang hadir untuk menyajikan informasi
                terkini, akurat, dan berimbang dari berbagai bidang — mulai dari politik, ekonomi, teknologi,
                olahraga, kesehatan, hingga hiburan.
            </p>
            <p>
                Kami percaya bahwa akses terhadap informasi yang jujur dan dapat dipercaya adalah hak setiap
                orang. Oleh karena itu, tim redaksi kami berkomitmen untuk terus menjaga kualitas pemberitaan
                melalui proses editorial yang ketat, mulai dari penulisan oleh kontributor, penyuntingan oleh
                editor, hingga persetujuan akhir sebelum sebuah berita dipublikasikan.
            </p>

            <h5 class="mt-4">Visi</h5>
            <p>Menjadi sumber informasi digital tepercaya bagi masyarakat Indonesia.</p>

            <h5 class="mt-4">Misi</h5>
            <ul>
                <li>Menyajikan berita yang akurat, berimbang, dan dapat dipertanggungjawabkan.</li>
                <li>Menjunjung tinggi etika jurnalistik dalam setiap proses pemberitaan.</li>
                <li>Membuka ruang partisipasi bagi kontributor dari berbagai latar belakang.</li>
                <li>Terus berinovasi dalam penyajian konten digital yang relevan bagi pembaca.</li>
            </ul>

            <!-- <p class="text-muted small mt-4">
                Halaman ini masih berupa draf umum — silakan sesuaikan dengan profil, sejarah, dan nilai-nilai
                yang sebenarnya dari organisasi Anda.
            </p> -->
        </div>
    </div>

    <?php include 'sidebar.php'; ?>
</div>

<?php include 'footer.php'; ?>