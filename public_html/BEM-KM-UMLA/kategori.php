<?php
// Query info kategori dulu (butuh $conn), SEBELUM include header.php,
// supaya breadcrumb & page_title bisa presisi (bukan cuma tebakan dari slug).
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';

if (!isset($_GET['slug']) || trim($_GET['slug']) === '') {
    header('Location: index.php');
    exit;
}
$slug = trim($_GET['slug']);

$stmtTerm = $conn->prepare("SELECT id_term, nama_term, slug, deskripsi FROM bem_term WHERE slug = ? AND tipe = 'kategori' AND is_active = 1");
$stmtTerm->bind_param('s', $slug);
$stmtTerm->execute();
$kategori = $stmtTerm->get_result()->fetch_assoc();

if (!$kategori) {
    header('Location: index.php');
    exit;
}

// ==========================================
// Variabel untuk header.php
// ==========================================
$active_page = 'artikel';
$page_title  = 'Kategori: ' . $kategori['nama_term'];
$breadcrumb  = [
    'Home' => 'index.php',
    $kategori['nama_term'] => 'active',
];

include 'header.php';

// ==========================================
// PAGINATION
// ==========================================
$perHalaman = 6;
$halaman    = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int) $_GET['page'] : 1;
$offset     = ($halaman - 1) * $perHalaman;

// Halaman induk "Artikel & Opini" (slug = artikel) menampilkan SEMUA artikel terbit
// dari semua kategori; kategori lain hanya menampilkan artikelnya sendiri.
$semuaArtikel = ($kategori['slug'] === 'artikel');
$joinKategori = $semuaArtikel ? '' : "JOIN bem_term_relation r ON p.id_post = r.id_post";
$whereKategori = $semuaArtikel ? "p.status = 'published'" : "r.id_term = " . (int) $kategori['id_term'] . " AND p.status = 'published'";

$sqlTotal = "SELECT COUNT(*) AS total
             FROM bem_post p
             $joinKategori
             WHERE $whereKategori";
$resultTotal  = $conn->query($sqlTotal);
$totalPost    = $resultTotal ? (int) $resultTotal->fetch_assoc()['total'] : 0;
$totalHalaman = (int) ceil($totalPost / $perHalaman);

// ==========================================
// DAFTAR ARTIKEL DALAM KATEGORI INI
// ==========================================
$sqlPost = "SELECT p.id_post, p.judul, p.slug, p.excerpt, p.gambar, p.views, p.published_at,
                   u.username,
                   (SELECT t.nama_term FROM bem_term_relation r2 JOIN bem_term t ON r2.id_term = t.id_term
                    WHERE r2.id_post = p.id_post AND t.tipe = 'kategori' LIMIT 1) AS nama_kategori
            FROM bem_post p
            $joinKategori
            LEFT JOIN bem_user u ON p.id_user = u.id_user
            WHERE $whereKategori
            ORDER BY p.published_at DESC
            LIMIT $perHalaman OFFSET $offset";
$resultPost = $conn->query($sqlPost);

if (!function_exists('formatTanggalIndo')) {
    function formatTanggalIndo($tanggal)
    {
        $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $waktu = strtotime($tanggal);
        return date('j', $waktu) . ' ' . $bulan[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);
    }
}
?>

<section class="page-hero article-page-hero">
    <div class="container">
        <p class="eyebrow">ARTIKEL &amp; OPINI</p>
        <h1><?php echo htmlspecialchars($kategori['nama_term']); ?></h1>
        <?php if (!empty($kategori['deskripsi'])): ?>
            <p><?php echo htmlspecialchars($kategori['deskripsi']); ?></p>
        <?php else: ?>
            <p>Kumpulan tulisan dan gagasan terbaru dari BEM-KM-UMLA.</p>
        <?php endif; ?>
        <span class="article-count"><?php echo $totalPost; ?> artikel ditemukan</span>
    </div>
</section>

<section class="section article-category-section">
    <div class="container article-category-layout">
        <div class="article-category-main">
            <div class="article-grid">
                <?php if ($resultPost && $resultPost->num_rows > 0): ?>
                    <?php while ($post = $resultPost->fetch_assoc()):
                        $gambarArtikel = !empty($post['gambar'])
                            ? $baseurl . '/uploads/' . htmlspecialchars($post['gambar'])
                            : $baseurl . '/logo.png';
                    ?>
                        <article class="post-card">
                            <a class="post-img" href="<?php echo $baseurl; ?>/detail_berita.php?slug=<?php echo urlencode($post['slug']); ?>">
                                <img src="<?php echo $gambarArtikel; ?>" alt="<?php echo htmlspecialchars($post['judul']); ?>" loading="lazy" />
                                <span class="badge-category"><?php echo htmlspecialchars($post['nama_kategori'] ?: $kategori['nama_term']); ?></span>
                            </a>
                            <div class="post-body">
                                <h2 class="post-title"><a href="<?php echo $baseurl; ?>/detail_berita.php?slug=<?php echo urlencode($post['slug']); ?>"><?php echo htmlspecialchars($post['judul']); ?></a></h2>
                                <?php if (!empty($post['excerpt'])): ?>
                                    <p class="post-excerpt"><?php echo htmlspecialchars($post['excerpt']); ?></p>
                                <?php endif; ?>
                                <div class="post-meta">
                                    <span><?php echo htmlspecialchars($post['username'] ?? 'Redaksi'); ?></span>
                                    <i aria-hidden="true"></i>
                                    <time datetime="<?php echo htmlspecialchars($post['published_at']); ?>"><?php echo formatTanggalIndo($post['published_at']); ?></time>
                                    <i aria-hidden="true"></i>
                                    <span><?php echo number_format($post['views'], 0, ',', '.'); ?> dibaca</span>
                                </div>
                            </div>
                        </article>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="article-empty">
                        <p>Belum ada artikel dalam kategori ini.</p>
                        <a class="text-action" href="<?php echo $baseurl; ?>/index.php">Kembali ke beranda</a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($totalHalaman > 1): ?>
                <nav aria-label="Navigasi halaman artikel" class="article-pagination">
                    <a class="page-link <?php echo $halaman <= 1 ? 'disabled' : ''; ?>" href="?slug=<?php echo urlencode($slug); ?>&page=<?php echo max(1, $halaman - 1); ?>" aria-label="Halaman sebelumnya">&larr; Sebelumnya</a>
                    <?php for ($i = 1; $i <= $totalHalaman; $i++): ?>
                        <a class="page-link <?php echo $i === $halaman ? 'active' : ''; ?>" href="?slug=<?php echo urlencode($slug); ?>&page=<?php echo $i; ?>" <?php echo $i === $halaman ? 'aria-current="page"' : ''; ?>><?php echo $i; ?></a>
                    <?php endfor; ?>
                    <a class="page-link <?php echo $halaman >= $totalHalaman ? 'disabled' : ''; ?>" href="?slug=<?php echo urlencode($slug); ?>&page=<?php echo min($totalHalaman, $halaman + 1); ?>" aria-label="Halaman berikutnya">Berikutnya &rarr;</a>
                </nav>
            <?php endif; ?>
        </div>

        <?php include 'sidebar.php'; ?>
    </div>
</section>

<?php
include 'footer.php';
?>