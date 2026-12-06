<!-- ==========================================
SIDEBAR (di-include di semua halaman publik:
index.php, detail_berita.php, kategori.php, tag.php, pencarian.php)
========================================== -->
<div class="col-lg-4">

    <!-- Search Widget (statis dulu) -->
    <div class="sidebar-widget">
        <h5 class="widget-title">Cari Berita</h5>
        <form action="<?php echo $baseurl; ?>/pencarian.php" method="GET">
            <div class="input-group">
                <input type="text" name="q" class="form-control" placeholder="Kata kunci..." style="font-size:13px;"
                       value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>" />
                <button class="btn btn-primary" type="submit" style="font-size:13px; background:var(--bs-primary); border-color:var(--bs-primary);">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </form>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-bold">
            <i class="far fa-clock me-1"></i> Dibaca Hari Ini
        </div>
        <div class="card-body">
            <div id="riwayatBacaWidget">
                <p class="text-muted small mb-0">Memuat...</p>
            </div>
        </div>
    </div>
    <!-- Berita Terbaru (global, semua kategori, terbaru duluan) -->
    <div class="sidebar-widget">
        <h5 class="widget-title"><i class="fas fa-clock me-2" style="color:var(--bs-primary);"></i> Berita Terbaru</h5>
        <?php
        // Exclude berita yang sedang dibuka kalau widget ini dipanggil dari detail_berita.php
        $pengecualianTerbaru = isset($id_post) ? ' AND id_post != ' . (int) $id_post : '';

        $sqlTerbaru = "SELECT id_post, judul, slug, gambar, published_at
                       FROM bem_post
                       WHERE status = 'published' $pengecualianTerbaru
                       ORDER BY published_at DESC
                       LIMIT 5";
        $resultTerbaru = $conn->query($sqlTerbaru);
        ?>
        <?php if ($resultTerbaru && $resultTerbaru->num_rows > 0): ?>
            <ul class="list-post-side">
                <?php while ($terbaru = $resultTerbaru->fetch_assoc()): ?>
                    <li>
                        <div class="thumb">
                            <img src="<?php echo !empty($terbaru['gambar']) ? $baseurl . '/uploads/' . htmlspecialchars($terbaru['gambar']) : 'https://via.placeholder.com/100x70'; ?>" alt="thumb" />
                        </div>
                        <div class="info">
                            <div class="title">
                                <a href="<?php echo $baseurl; ?>/detail_berita.php?slug=<?php echo urlencode($terbaru['slug']); ?>">
                                    <?php echo htmlspecialchars($terbaru['judul']); ?>
                                </a>
                            </div>
                            <div class="date">
                                <i class="far fa-calendar-alt"></i>
                                <?php echo date('d/m/Y', strtotime($terbaru['published_at'])); ?>
                            </div>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted mb-0" style="font-size:13px;">Belum ada berita terbaru.</p>
        <?php endif; ?>
    </div>

    <!-- Popular Posts (rekap bulan berjalan berdasarkan views di bem_statistik) -->
    <div class="sidebar-widget">
        <h5 class="widget-title"><i class="fas fa-fire me-2" style="color:#e65100;"></i> Populer</h5>
        <?php
        $awalBulan = date('Y-m-01');
        $hariIni   = date('Y-m-d');

        $sqlPopuler = "SELECT p.id_post, p.judul, p.slug, p.gambar, SUM(s.views) AS total_views
                       FROM bem_post_statistik s
                       JOIN bem_post p ON s.id_post = p.id_post
                       WHERE p.status = 'published'
                         AND s.tanggal BETWEEN '$awalBulan' AND '$hariIni'
                       GROUP BY p.id_post
                       ORDER BY total_views DESC
                       LIMIT 4";
        $resultPopuler = $conn->query($sqlPopuler);
        ?>
        <?php if ($resultPopuler && $resultPopuler->num_rows > 0): ?>
            <ul class="list-post-side">
                <?php while ($pop = $resultPopuler->fetch_assoc()): ?>
                    <li>
                        <div class="thumb">
                            <img src="<?php echo !empty($pop['gambar']) ? $baseurl . '/uploads/' . htmlspecialchars($pop['gambar']) : 'https://via.placeholder.com/100x70'; ?>" alt="thumb" />
                        </div>
                        <div class="info">
                            <div class="title">
                                <a href="<?php echo $baseurl; ?>/detail_berita.php?slug=<?php echo urlencode($pop['slug']); ?>">
                                    <?php echo htmlspecialchars($pop['judul']); ?>
                                </a>
                            </div>
                            <div class="date"><i class="far fa-eye"></i> <?php echo number_format($pop['total_views'], 0, ',', '.'); ?> views</div>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted mb-0" style="font-size:13px;">Belum ada data berita populer bulan ini.</p>
        <?php endif; ?>
    </div>

    <!-- Categories (rekap bulan berjalan berdasarkan jumlah artikel published) -->
    <div class="sidebar-widget">
        <h5 class="widget-title">Kategori</h5>
        <?php
        $sqlKategori = "SELECT t.id_term, t.nama_term, t.slug, COUNT(r.id_post) AS jumlah
                        FROM bem_term t
                        JOIN bem_term_relation r ON t.id_term = r.id_term
                        JOIN bem_post p ON r.id_post = p.id_post
                        WHERE t.tipe = 'kategori'
                          AND t.is_active = 1
                          AND p.status = 'published'
                          AND p.published_at BETWEEN '$awalBulan' AND '$hariIni'
                        GROUP BY t.id_term
                        ORDER BY jumlah DESC";
        $resultKategori = $conn->query($sqlKategori);
        ?>
        <?php if ($resultKategori && $resultKategori->num_rows > 0): ?>
            <ul class="category-list">
                <?php while ($kat = $resultKategori->fetch_assoc()): ?>
                    <li>
                        <a href="<?php echo $baseurl; ?>/kategori.php?slug=<?php echo urlencode($kat['slug']); ?>">
                            <?php echo htmlspecialchars($kat['nama_term']); ?>
                            <span class="count">(<?php echo (int) $kat['jumlah']; ?>)</span>
                        </a>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted mb-0" style="font-size:13px;">Belum ada kategori dengan artikel bulan ini.</p>
        <?php endif; ?>
    </div>

    <!-- Tag Cloud (rekap bulan berjalan berdasarkan jumlah artikel published) -->
    <div class="sidebar-widget">
        <h5 class="widget-title">Tag Populer</h5>
        <?php
        $sqlTag = "SELECT t.id_term, t.nama_term, t.slug, COUNT(r.id_post) AS jumlah
                   FROM bem_term t
                   JOIN bem_term_relation r ON t.id_term = r.id_term
                   JOIN bem_post p ON r.id_post = p.id_post
                   WHERE t.tipe = 'tag'
                     AND t.is_active = 1
                     AND p.status = 'published'
                     AND p.published_at BETWEEN '$awalBulan' AND '$hariIni'
                   GROUP BY t.id_term
                   ORDER BY jumlah DESC
                   LIMIT 12";
        $resultTag = $conn->query($sqlTag);
        ?>
        <?php if ($resultTag && $resultTag->num_rows > 0): ?>
            <div class="tag-cloud">
                <?php while ($tag = $resultTag->fetch_assoc()): ?>
                    <a href="<?php echo $baseurl; ?>/tag.php?slug=<?php echo urlencode($tag['slug']); ?>">
                        <?php echo htmlspecialchars($tag['nama_term']); ?>
                    </a>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p class="text-muted mb-0" style="font-size:13px;">Belum ada tag populer bulan ini.</p>
        <?php endif; ?>
    </div>

    <!-- Newsletter (statis dulu, sesuai arahan) -->
    <div class="sidebar-widget" style="background:#f0f4f8; border-color:#dde4ec;">
        <h5 class="widget-title"><i class="fas fa-envelope me-2"></i> Newsletter</h5>
        <p style="font-size:13px; color:#555;">Dapatkan berita terbaru langsung di email Anda.</p>
        <div class="input-group">
            <input type="email" class="form-control" placeholder="Email Anda..." style="font-size:13px;" />
            <button class="btn btn-primary" type="button" style="font-size:13px; background:var(--bs-primary); border-color:var(--bs-primary);">
                Subscribe
            </button>
        </div>
    </div>

</div>