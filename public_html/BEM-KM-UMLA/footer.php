    </main>

    <!-- ==========================================
    FOOTER
    ========================================== -->
    <footer class="site-footer">
        <div class="container footer-grid">
            <div>
                <a class="brand footer-brand" href="<?php echo e($baseurl); ?>/index.php">
                    <img class="brand-logo" src="<?php echo e($baseurl); ?>/logo.png" alt="Logo Kabinet Satu Arah" />
                    <span>
                        <strong>BEM-KM</strong>
                        <small>Universitas Muhammadiyah Lamongan</small>
                    </span>
                </a>
                <p><?php echo e(setting('tagline_footer', 'Menjadi ruang tumbuh, ruang bersuara, dan ruang bergerak bagi seluruh mahasiswa UMLA.')); ?></p>
            </div>

            <div>
                <h4>Jelajahi</h4>
                <a href="<?php echo e($baseurl); ?>/tentang_kami.php">Tentang Kami</a>
                <a href="<?php echo e($baseurl); ?>/kegiatan.php">Kegiatan</a>
                <a href="<?php echo e($baseurl); ?>/struktur.php">Struktur Kabinet</a>
                <a href="<?php echo e($baseurl); ?>/kategori.php?slug=artikel">Artikel &amp; Opini</a>
            </div>

            <div>
                <h4>Layanan</h4>
                <a href="<?php echo e($baseurl); ?>/layanan.php#aspirasi">Lapor Aspirasi</a>
                <a href="<?php echo e($baseurl); ?>/aspirasi_cek.php">Cek Status Aspirasi</a>
                <a href="<?php echo e($baseurl); ?>/layanan.php#volunteer">Volunteer</a>
                <a href="<?php echo e($baseurl); ?>/layanan.php#kolaborasi">Kolaborasi</a>
            </div>

            <div>
                <h4>Sekretariat</h4>
                <p><?php echo e_br(setting('alamat_sekretariat', 'Universitas Muhammadiyah Lamongan, Lamongan, Jawa Timur')); ?></p>
                <?php $emailF = setting('email_kontak', 'bemkm@umla.ac.id'); ?>
                <a href="mailto:<?php echo e($emailF); ?>"><?php echo e($emailF); ?></a>
            </div>
        </div>

        <div class="container footer-bottom">
            <span>© <?php echo date('Y'); ?> BEM-KM-UMLA · <?php echo e(setting('nama_kabinet', 'Kabinet Satu Arah')); ?> <?php echo e(setting('periode_aktif', '2026/2027')); ?>. Dibangun untuk mahasiswa.</span>
            <span><?php echo e(setting('instagram', '@bemkm.umla')); ?> · <?php echo e(setting('hashtag', '#BersamaBergerak')); ?></span>
        </div>
    </footer>

    <!-- Smooth scroll untuk tautan anchor (#) -->
    <script>
        document.querySelectorAll('a[href^="#"]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                var href = a.getAttribute('href');
                if (href === '#') {
                    return;
                }

                var target = document.querySelector(href);
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    </script>

</body>
</html>
