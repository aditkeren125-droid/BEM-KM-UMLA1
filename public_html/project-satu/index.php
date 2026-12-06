<?php
$active_page = 'home';
$page_title  = 'Beranda';
$breadcrumb  = ['Home' => 'active'];
include 'header.php';


// ==========================================
// SLIDER: 4 berita published terbaru
// ==========================================
$sqlSlider = "SELECT p.id_post, p.judul, p.slug, p.excerpt, p.gambar, p.views, p.published_at,
                     u.username,
                     (SELECT t.nama_term
                      FROM tb_term_relation r
                      JOIN tb_term t ON r.id_term = t.id_term
                      WHERE r.id_post = p.id_post AND t.tipe = 'kategori'
                      LIMIT 1) AS nama_kategori
              FROM tb_post p
              LEFT JOIN tb_user u ON p.id_user = u.id_user
              WHERE p.status = 'published'
              ORDER BY p.published_at DESC
              LIMIT 4";
$resultSlider = $conn->query($sqlSlider);

// ==========================================
// GRID BERITA TERBARU + PAGINATION
// ==========================================
$perHalaman  = 6;
$halaman     = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int) $_GET['page'] : 1;
$offset      = ($halaman - 1) * $perHalaman;

$sqlTotal    = "SELECT COUNT(*) AS total FROM tb_post WHERE status = 'published'";
$resultTotal = $conn->query($sqlTotal);
$totalPost   = $resultTotal ? (int) $resultTotal->fetch_assoc()['total'] : 0;
$totalHalaman = (int) ceil($totalPost / $perHalaman);

$sqlPost = "SELECT p.id_post, p.judul, p.slug, p.excerpt, p.gambar, p.views, p.published_at,
                   u.username,
                   (SELECT t.nama_term
                    FROM tb_term_relation r
                    JOIN tb_term t ON r.id_term = t.id_term
                    WHERE r.id_post = p.id_post AND t.tipe = 'kategori'
                    LIMIT 1) AS nama_kategori
            FROM tb_post p
            LEFT JOIN tb_user u ON p.id_user = u.id_user
            WHERE p.status = 'published'
            ORDER BY p.published_at DESC
            LIMIT $perHalaman OFFSET $offset";
$resultPost = $conn->query($sqlPost);

// Helper kecil untuk format tanggal Indonesia (kalau belum ada di functions.php, dipakai versi lokal ini)
if (!function_exists('formatTanggalIndo')) {
    function formatTanggalIndo($tanggal)
    {
        $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $waktu = strtotime($tanggal);
        return date('j', $waktu) . ' ' . $bulan[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);
    }
}
?>

<!-- ===== SWIPER SLIDER ===== -->
<?php if ($resultSlider && $resultSlider->num_rows > 0): ?>
    <div class="swiper swiper-berita">
        <div class="swiper-wrapper">
            <?php while ($slide = $resultSlider->fetch_assoc()): ?>
                <div class="swiper-slide">
                    <img src="<?php echo !empty($slide['gambar']) ? $baseurl . '/uploads/' . htmlspecialchars($slide['gambar']) : 'https://via.placeholder.com/1000x500'; ?>" alt="<?php echo htmlspecialchars($slide['judul']); ?>" />
                    <div class="slide-content">
                        <?php if ($slide['nama_kategori']): ?>
                            <span class="badge-category"><?php echo htmlspecialchars($slide['nama_kategori']); ?></span>
                        <?php endif; ?>
                        <h2><a href="detail_berita.php?slug=<?php echo urlencode($slide['slug']); ?>"><?php echo htmlspecialchars($slide['judul']); ?></a></h2>
                        <?php if (!empty($slide['excerpt'])): ?>
                            <p><?php echo htmlspecialchars($slide['excerpt']); ?></p>
                        <?php endif; ?>
                        <div class="meta">
                            <i class="far fa-user"></i> <?php echo htmlspecialchars($slide['username'] ?? 'Unknown'); ?> &bull;
                            <i class="far fa-calendar-alt"></i> <?php echo formatTanggalIndo($slide['published_at']); ?> &bull;
                            <i class="far fa-eye"></i> <?php echo number_format($slide['views'], 0, ',', '.'); ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        <div class="swiper-pagination"></div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
    </div>
<?php endif; ?>

<!-- ===== CONTENT ROW ===== -->
<div class="row g-4">

    <!-- LEFT CONTENT -->
    <div class="col-lg-8">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold" style="font-size:18px; color:#222;">
                <i class="fas fa-newspaper me-2" style="color:var(--bs-primary);"></i> Berita Terbaru
            </h5>
        </div>

        <div class="row g-3">
            <?php if ($resultPost && $resultPost->num_rows > 0): ?>
                <?php while ($post = $resultPost->fetch_assoc()): ?>
                    <div class="col-md-6">
                        <div class="post-card">
                            <div class="post-img">
                                <img src="<?php echo !empty($post['gambar']) ? $baseurl . '/uploads/' . htmlspecialchars($post['gambar']) : 'https://via.placeholder.com/400x250'; ?>" alt="<?php echo htmlspecialchars($post['judul']); ?>" />
                                <?php if ($post['nama_kategori']): ?>
                                    <span class="badge-category"><?php echo htmlspecialchars($post['nama_kategori']); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="post-body">
                                <h3 class="post-title"><a href="detail_berita.php?slug=<?php echo urlencode($post['slug']); ?>"><?php echo htmlspecialchars($post['judul']); ?></a></h3>
                                <?php if (!empty($post['excerpt'])): ?>
                                    <p class="post-excerpt"><?php echo htmlspecialchars($post['excerpt']); ?></p>
                                <?php endif; ?>
                                <div class="post-meta">
                                    <i class="far fa-user"></i> <?php echo htmlspecialchars($post['username'] ?? 'Unknown'); ?>
                                    <span class="separator">|</span>
                                    <i class="far fa-calendar-alt"></i> <?php echo formatTanggalIndo($post['published_at']); ?>
                                    <span class="separator">|</span>
                                    <i class="far fa-eye"></i> <?php echo number_format($post['views'], 0, ',', '.'); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <p class="text-muted text-center py-4">Belum ada berita yang dipublikasikan.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalHalaman > 1): ?>
            <nav aria-label="Page navigation" class="mt-3">
                <ul class="pagination pagination-custom justify-content-center">
                    <li class="page-item <?php echo $halaman <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo max(1, $halaman - 1); ?>"><i class="fas fa-chevron-left"></i></a>
                    </li>
                    <?php for ($i = 1; $i <= $totalHalaman; $i++): ?>
                        <li class="page-item <?php echo $i === $halaman ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $halaman >= $totalHalaman ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo min($totalHalaman, $halaman + 1); ?>"><i class="fas fa-chevron-right"></i></a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

    </div>

    <!-- SIDEBAR -->
    <?php include 'sidebar.php'; ?>

</div>


<?php
include 'footer.php';
?>