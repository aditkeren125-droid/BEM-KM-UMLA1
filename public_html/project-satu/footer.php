</div>
    </main>

    <!-- ==========================================
    FOOTER
    ========================================== -->
    <footer class="footer-main">
        <div class="container">
            <div class="row g-4">

                <div class="col-md-4">
                    <h5>Pojok<span style="color:var(--bs-primary);">Logika</span></h5>
                    <p style="font-size:13px; color:#999; line-height:1.7;">
                        Portal berita terpercaya yang menyajikan informasi terkini dan akurat dari berbagai bidang.
                    </p>
                    <div style="margin-top:12px;">
                        <a href="#" class="me-3" style="color:#aaa;"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="me-3" style="color:#aaa;"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="me-3" style="color:#aaa;"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="me-3" style="color:#aaa;"><i class="fab fa-youtube"></i></a>
                        <a href="#" style="color:#aaa;"><i class="fab fa-tiktok"></i></a>
                    </div>
                </div>

                <div class="col-md-2">
                    <h5>Kategori</h5>
                    <ul class="footer-links">
                        <?php
                        // Query ulang di sini, terpisah dari yang dipakai navbar di header.php
                        // (hasil query PHP cuma bisa di-loop sekali)
                        $sqlFooterKategori    = "SELECT nama_term, slug
                                                  FROM tb_term
                                                  WHERE tipe = 'kategori' AND is_active = 1
                                                  ORDER BY urutan ASC
                                                  LIMIT 4";
                        $resultFooterKategori = $conn->query($sqlFooterKategori);
                        ?>
                        <?php if ($resultFooterKategori && $resultFooterKategori->num_rows > 0): ?>
                            <?php while ($fk = $resultFooterKategori->fetch_assoc()): ?>
                                <li><a href="<?php echo $baseurl; ?>/kategori.php?slug=<?php echo urlencode($fk['slug']); ?>"><?php echo htmlspecialchars($fk['nama_term']); ?></a></li>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <li><a href="#">Belum ada kategori</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="col-md-2">
                    <h5>Tentang</h5>
                    <ul class="footer-links">
                        <li><a href="tentang_kami.php">Tentang Kami</a></li>
                        <li><a href="redaksi.php">Redaksi</a></li>
                        <li><a href="karier.php">Karier</a></li>
                        <li><a href="kontak.php">Kontak</a></li>
                    </ul>
                </div>

                <div class="col-md-4">
                    <h5>Informasi</h5>
                    <ul class="footer-links">
                        <li><a href="kebijakan_privasi.php">Kebijakan Privasi</a></li>
                        <li><a href="syarat_ketentuan.php">Syarat &amp; Ketentuan</a></li>
                        <li><a href="pedoman_media_siber.php">Pedoman Media Siber</a></li>
                        <li><a href="disclaimer.php">Disclaimer</a></li>
                    </ul>
                </div>

            </div>

            <div class="footer-bottom text-center">
                &copy; <?php echo date('Y'); ?> PojokLogika. All rights reserved.
            </div>
        </div>
    </footer>

    <!-- ==========================================
    SCRIPTS
    ========================================== -->
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

    <script>
        // ==========================================
        // INIT SWIPER (hanya jika elemen slider ada di halaman ini,
        // supaya tidak error di halaman tanpa slider seperti
        // detail_berita.php, kategori.php, tag.php, dst)
        // ==========================================
        if (document.querySelector('.swiper-berita')) {
            const swiper = new Swiper('.swiper-berita', {
                loop: true,
                autoplay: {
                    delay: 5000,
                    disableOnInteraction: true,
                },
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true,
                },
                navigation: {
                    nextEl: '.swiper-button-next',
                    prevEl: '.swiper-button-prev',
                },
                effect: 'slide',
                speed: 600,
                breakpoints: {
                    0: {
                        slidesPerView: 1,
                    },
                },
            });
        }
    </script>

    <script>
        // ==========================================
        // WIDGET "DIBACA HARI INI" (localStorage, key: "riwayat-baca-devaditya")
        // Ditaruh di footer.php supaya jalan di SEMUA halaman yang punya widget
        // #riwayatBacaWidget di sidebar.php (index.php, kategori.php, detail_berita.php, dst).
        // detail_berita.php yang menulis data barunya, lalu memanggil ulang
        // window.renderRiwayatBacaWidget() supaya widget di halaman itu langsung update.
        // ==========================================
        (function () {
            const STORAGE_KEY = 'riwayat-baca-devaditya';
            const baseurlJs   = '<?php echo rtrim($baseurl, '/'); ?>';

            function tanggalHariIni() {
                const d = new Date();
                const pad = n => String(n).padStart(2, '0');
                return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
            }

            function escapeHtml(teks) {
                const div = document.createElement('div');
                div.textContent = teks ?? '';
                return div.innerHTML;
            }

            // Format ISO string waktu -> "14:05" (jam:menit sesuai waktu lokal browser)
            function formatJamMenit(isoString) {
                const d = new Date(isoString);
                if (isNaN(d.getTime())) return '';
                const pad = n => String(n).padStart(2, '0');
                return pad(d.getHours()) + ':' + pad(d.getMinutes());
            }

            window.renderRiwayatBacaWidget = function () {
                const container = document.getElementById('riwayatBacaWidget');
                if (!container) return; // halaman ini tidak punya widget di sidebar-nya, aman diabaikan

                let semuaData = {};
                try {
                    semuaData = JSON.parse(localStorage.getItem(STORAGE_KEY)) || {};
                } catch (e) {
                    semuaData = {};
                }

                const daftar = Array.isArray(semuaData[tanggalHariIni()]) ? semuaData[tanggalHariIni()] : [];

                if (daftar.length === 0) {
                    container.innerHTML = '<p class="text-muted small mb-0">Belum ada artikel yang dibaca hari ini.</p>';
                    return;
                }

                let html = '<ul class="list-unstyled mb-0">';
                daftar.forEach(item => {
                    const gambarSrc = item.gambar
                        ? baseurlJs + '/uploads/' + item.gambar
                        : baseurlJs + '/assets/img/no-image.jpg';
                    const urlArtikel = 'detail_berita.php?slug=' + encodeURIComponent(item.slug);

                    html += '<li class="d-flex gap-2 mb-3">'
                        + '<a href="' + urlArtikel + '" class="flex-shrink-0">'
                        + '<img src="' + escapeHtml(gambarSrc) + '" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:4px;" onerror="this.style.display=\'none\'">'
                        + '</a>'
                        + '<div class="d-flex flex-column">'
                        + '<a href="' + urlArtikel + '" class="text-decoration-none text-dark small" style="line-height:1.3;">'
                        + escapeHtml(item.judul)
                        + '</a>'
                        + '<span class="text-muted" style="font-size:11px;"><i class="far fa-clock me-1"></i>' + formatJamMenit(item.waktu) + '</span>'
                        + '</div>'
                        + '</li>';
                });
                html += '</ul>';
                container.innerHTML = html;
            };

            window.renderRiwayatBacaWidget();
        })();
    </script>

</body>
</html>