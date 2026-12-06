<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';

$active_page = '';
$page_title  = 'Pedoman Media Siber';
$breadcrumb  = ['Home' => 'index.php', 'Pedoman Media Siber' => 'active'];
include 'header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="sidebar-widget">
            <h1 class="h3 mb-3">Pedoman Media Siber</h1>

            <p>
                PojokLogika berkomitmen menjalankan praktik jurnalistik yang bertanggung jawab, dengan mengacu
                pada prinsip-prinsip umum pemberitaan media siber yang berlaku di Indonesia. Berikut adalah
                ringkasan prinsip yang kami pegang:
            </p>

            <h5 class="mt-4">1. Verifikasi dan Keberimbangan</h5>
            <p>
                Setiap berita diupayakan melalui proses verifikasi dan mengedepankan prinsip keberimbangan
                (cover both sides) sebelum dipublikasikan.
            </p>

            <h5 class="mt-4">2. Koreksi dan Hak Jawab</h5>
            <p>
                Apabila terdapat kekeliruan dalam pemberitaan, kami berkomitmen untuk melakukan koreksi secara
                terbuka. Pihak yang merasa dirugikan oleh suatu pemberitaan dapat mengajukan hak jawab melalui
                halaman <a href="kontak.php">Kontak</a>.
            </p>

            <h5 class="mt-4">3. Konten Buatan Pengguna (User Generated Content)</h5>
            <p>
                Komentar pembaca merupakan tanggung jawab masing-masing penulis komentar. Kami menerapkan
                moderasi terhadap komentar yang mengandung ujaran kebencian, SARA, pornografi, atau konten
                yang melanggar hukum, dan berhak menghapusnya tanpa pemberitahuan sebelumnya.
            </p>

            <h5 class="mt-4">4. Independensi Editorial</h5>
            <p>
                Proses editorial — mulai dari penulisan oleh kontributor, penyuntingan oleh editor, hingga
                persetujuan publikasi — dilakukan secara independen dan tidak dipengaruhi kepentingan pihak
                tertentu di luar prinsip jurnalistik.
            </p>

            <h5 class="mt-4">5. Pencabutan Berita</h5>
            <p>
                Dalam kondisi tertentu (misalnya kesalahan fatal atau permintaan hukum yang sah), kami berhak
                mencabut suatu berita dari publikasi, disertai penjelasan alasan pencabutan bila memungkinkan.
            </p>

            <div class="alert alert-warning mt-4">
                <strong>Catatan:</strong> Halaman ini merupakan ringkasan umum prinsip jurnalistik siber, bukan
                salinan resmi dari pedoman lembaga pers manapun. Untuk kepatuhan formal, disarankan merujuk
                langsung pada pedoman resmi yang diterbitkan oleh Dewan Pers Indonesia.
            </div>
        </div>
    </div>

    <?php include 'sidebar.php'; ?>
</div>

<?php include 'footer.php'; ?>