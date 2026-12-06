<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';

$active_page = '';
$page_title  = 'Syarat & Ketentuan';
$breadcrumb  = ['Home' => 'index.php', 'Syarat & Ketentuan' => 'active'];
include 'header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="sidebar-widget">
            <h1 class="h3 mb-3">Syarat &amp; Ketentuan</h1>
            <p class="text-muted">Terakhir diperbarui: <?php echo date('d F Y'); ?></p>

            <p>
                Dengan mengakses dan menggunakan situs BEM-KM-UMLA, Anda dianggap telah membaca, memahami,
                dan menyetujui syarat dan ketentuan berikut.
            </p>

            <h5 class="mt-4">1. Penggunaan Layanan</h5>
            <p>
                Anda setuju untuk menggunakan situs ini hanya untuk tujuan yang sah, dan tidak melakukan
                tindakan yang dapat merugikan situs, pengguna lain, atau pihak ketiga.
            </p>

            <h5 class="mt-4">2. Akun Pengguna</h5>
            <ul>
                <li>Pendaftaran akun (kontributor/editor) memerlukan persetujuan dari admin sebelum dapat digunakan.</li>
                <li>Anda bertanggung jawab menjaga kerahasiaan kata sandi akun Anda.</li>
                <li>Kami berhak menonaktifkan akun yang melanggar ketentuan ini.</li>
            </ul>

            <h5 class="mt-4">3. Konten Pengguna</h5>
            <p>
                Kontributor bertanggung jawab penuh atas keaslian dan keakuratan konten yang mereka kirimkan.
                Setiap artikel akan melalui proses peninjauan editorial sebelum dipublikasikan. Komentar yang
                dikirimkan pembaca akan melalui moderasi sebelum tampil secara publik.
            </p>

            <h5 class="mt-4">4. Larangan</h5>
            <p>Pengguna dilarang mengirimkan konten yang:</p>
            <ul>
                <li>Mengandung ujaran kebencian, fitnah, atau pelecehan.</li>
                <li>Melanggar hak cipta atau kekayaan intelektual pihak lain.</li>
                <li>Bersifat spam, penipuan, atau menyesatkan.</li>
                <li>Melanggar ketentuan hukum yang berlaku di Indonesia.</li>
            </ul>

            <h5 class="mt-4">5. Hak Kekayaan Intelektual</h5>
            <p>
                Seluruh konten yang dipublikasikan di situs ini, kecuali dinyatakan lain, adalah milik
                BEM-KM-UMLA atau penulis aslinya. Dilarang menyalin ulang tanpa izin.
            </p>

            <h5 class="mt-4">6. Perubahan Ketentuan</h5>
            <p>
                Kami berhak mengubah syarat dan ketentuan ini sewaktu-waktu. Penggunaan situs setelah
                perubahan dianggap sebagai persetujuan atas ketentuan yang baru.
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