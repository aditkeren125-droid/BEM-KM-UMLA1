<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';

$active_page = '';
$page_title  = 'Disclaimer';
$breadcrumb  = ['Home' => 'index.php', 'Disclaimer' => 'active'];
include 'header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="sidebar-widget">
            <h1 class="h3 mb-3">Disclaimer</h1>
            <p class="text-muted">Terakhir diperbarui: <?php echo date('d F Y'); ?></p>

            <p>
                Informasi yang disajikan di BEM-KM-UMLA disusun dengan itikad baik dan mengedepankan akurasi.
                Meskipun demikian, mohon perhatikan hal-hal berikut:
            </p>

            <h5 class="mt-4">1. Tidak Ada Jaminan Mutlak</h5>
            <p>
                Kami tidak menjamin bahwa seluruh informasi di situs ini bebas dari kesalahan, kelalaian, atau
                keterlambatan pembaruan. Pembaca disarankan melakukan verifikasi tambahan untuk keputusan yang
                bersifat penting.
            </p>

            <h5 class="mt-4">2. Konten Pihak Ketiga</h5>
            <p>
                Komentar dan opini yang ditulis oleh pembaca merupakan tanggapan pribadi masing-masing, dan
                tidak mencerminkan pandangan resmi redaksi BEM-KM-UMLA.
            </p>

            <h5 class="mt-4">3. Tautan Eksternal</h5>
            <p>
                Situs ini mungkin memuat tautan menuju situs pihak ketiga. Kami tidak bertanggung jawab atas
                konten, kebijakan privasi, atau praktik dari situs eksternal tersebut.
            </p>

            <h5 class="mt-4">4. Bukan Nasihat Profesional</h5>
            <p>
                Artikel yang membahas topik kesehatan, hukum, atau keuangan disajikan untuk tujuan informasi
                umum dan bukan pengganti nasihat profesional. Selalu konsultasikan dengan ahli yang relevan
                sebelum mengambil keputusan penting.
            </p>

            <h5 class="mt-4">5. Perubahan Konten</h5>
            <p>
                Kami berhak mengubah, memperbarui, atau menghapus konten kapan saja tanpa pemberitahuan
                sebelumnya.
            </p>

            <div class="alert alert-warning mt-4">
                <strong>Catatan:</strong> Ini adalah draf umum, <u>bukan</u> nasihat hukum. Disarankan untuk
                ditinjau oleh pihak yang berkompeten sebelum digunakan secara resmi.
            </div>
        </div>
    </div>

    <?php include 'sidebar.php'; ?>
</div>

<?php include 'footer.php'; ?>