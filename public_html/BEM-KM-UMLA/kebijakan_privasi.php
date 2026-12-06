<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';

$active_page = '';
$page_title  = 'Kebijakan Privasi';
$breadcrumb  = ['Home' => 'index.php', 'Kebijakan Privasi' => 'active'];
include 'header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="sidebar-widget">
            <h1 class="h3 mb-3">Kebijakan Privasi</h1>
            <p class="text-muted">Terakhir diperbarui: <?php echo date('d F Y'); ?></p>

            <p>
                BEM-KM-UMLA menghargai privasi setiap pengunjung dan pengguna terdaftar. Kebijakan ini
                menjelaskan informasi apa saja yang kami kumpulkan, bagaimana informasi tersebut digunakan,
                dan hak Anda terkait data pribadi Anda.
            </p>

            <h5 class="mt-4">1. Informasi yang Kami Kumpulkan</h5>
            <ul>
                <li>Data akun: username, alamat email, dan kata sandi (tersimpan dalam bentuk terenkripsi).</li>
                <li>Data teknis: alamat IP, jenis perangkat/browser, dan waktu kunjungan.</li>
                <li>Konten yang Anda kirimkan: komentar, artikel (bagi kontributor), dan interaksi suka/tidak suka.</li>
            </ul>

            <h5 class="mt-4">2. Penggunaan Informasi</h5>
            <p>Informasi yang dikumpulkan digunakan untuk:</p>
            <ul>
                <li>Menyediakan dan meningkatkan layanan kami.</li>
                <li>Memproses pendaftaran akun dan proses editorial (kontributor/editor).</li>
                <li>Mencegah penyalahgunaan, seperti komentar spam atau upaya akses ilegal.</li>
                <li>Menyusun statistik penggunaan yang bersifat agregat (tidak mengidentifikasi individu).</li>
            </ul>

            <h5 class="mt-4">3. Berbagi Informasi</h5>
            <p>
                Kami tidak menjual atau menyewakan data pribadi Anda kepada pihak ketiga. Informasi hanya
                dibagikan jika diwajibkan oleh hukum atau diperlukan untuk melindungi hak dan keamanan
                platform.
            </p>

            <h5 class="mt-4">4. Keamanan Data</h5>
            <p>
                Kami menerapkan langkah-langkah teknis yang wajar untuk melindungi data Anda dari akses,
                perubahan, atau penghapusan yang tidak sah. Namun, tidak ada sistem yang benar-benar bebas
                risiko sepenuhnya.
            </p>

            <h5 class="mt-4">5. Hak Anda</h5>
            <p>
                Anda berhak meminta akses, perbaikan, atau penghapusan data pribadi Anda dengan menghubungi
                kami melalui halaman <a href="kontak.php">Kontak</a>.
            </p>

            <h5 class="mt-4">6. Perubahan Kebijakan</h5>
            <p>
                Kebijakan ini dapat diperbarui sewaktu-waktu. Perubahan akan diinformasikan melalui halaman ini.
            </p>

            <div class="alert alert-warning mt-4">
                <strong>Catatan:</strong> Ini adalah draf umum, <u>bukan</u> nasihat hukum. Disarankan untuk
                ditinjau oleh pihak yang berkompeten (mis. konsultan hukum) sebelum digunakan secara resmi,
                terutama terkait kepatuhan terhadap UU Perlindungan Data Pribadi (UU PDP) di Indonesia.
            </div>
        </div>
    </div>

    <?php include 'sidebar.php'; ?>
</div>

<?php include 'footer.php'; ?>