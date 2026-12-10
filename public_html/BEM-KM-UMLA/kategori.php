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
$active_page = 'kategori-' . $kategori['slug'];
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

$sqlTotal = "SELECT COUNT(*) AS total
             FROM bem_post p
             JOIN bem_term_relation r ON p.id_post = r.id_post
             WHERE r.id_term = {$kategori['id_term']} AND p.status = 'published'";
$resultTotal  = $conn->query($sqlTotal);
$totalPost    = $resultTotal ? (int) $resultTotal->fetch_assoc()['total'] : 0;
$totalHalaman = (int) ceil($totalPost / $perHalaman);

// ==========================================
// DAFTAR ARTIKEL DALAM KATEGORI INI
// ==========================================
$sqlPost = "SELECT p.id_post, p.judul, p.slug, p.excerpt, p.gambar, p.views, p.published_at,
                   u.username
            FROM bem_post p
            JOIN bem_term_relation r ON p.id_post = r.id_post
            LEFT JOIN bem_user u ON p.id_user = u.id_user
            WHERE r.id_term = {$kategori['id_term']} AND p.status = 'published'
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


<div class="row g-4">

    <div class="col-lg-8">

        <div class="mb-4">
            <h1 class="h3 mb-1"><i class="fas fa-folder-open me-2" style="color:var(--bs-primary);"></i><?php echo htmlspecialchars($kategori['nama_term']); ?></h1>
            <?php if (!empty($kategori['deskripsi'])): ?>
                <p class="text-muted"><?php echo htmlspecialchars($kategori['deskripsi']); ?></p>
            <?php endif; ?>
            <p class="text-muted small mb-0"><?php echo $totalPost; ?> berita ditemukan</p>
        </div>

        <div class="row g-3">
            <?php if ($resultPost && $resultPost->num_rows > 0): ?>
                <?php while ($post = $resultPost->fetch_assoc()): ?>
                    <div class="col-md-6">
                        <div class="post-card">
                            <div class="post-img">
                                <img src="<?php echo !empty($post['gambar']) ? $baseurl . '/uploads/' . htmlspecialchars($post['gambar']) : 'https://via.placeholder.com/400x250'; ?>" alt="<?php echo htmlspecialchars($post['judul']); ?>" />
                                <span class="badge-category"><?php echo htmlspecialchars($kategori['nama_term']); ?></span>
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
                    <p class="text-muted text-center py-4">Belum ada berita dalam kategori ini.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($totalHalaman > 1): ?>
            <nav aria-label="Page navigation" class="mt-3">
                <ul class="pagination pagination-custom justify-content-center">
                    <li class="page-item <?php echo $halaman <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?slug=<?php echo urlencode($slug); ?>&page=<?php echo max(1, $halaman - 1); ?>" aria-label="Halaman sebelumnya"><span class="arrow-icon" aria-hidden="true"></span></a>
                    </li>
                    <?php for ($i = 1; $i <= $totalHalaman; $i++): ?>
                        <li class="page-item <?php echo $i === $halaman ? 'active' : ''; ?>">
                            <a class="page-link" href="?slug=<?php echo urlencode($slug); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $halaman >= $totalHalaman ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?slug=<?php echo urlencode($slug); ?>&page=<?php echo min($totalHalaman, $halaman + 1); ?>" aria-label="Halaman berikutnya"><span class="arrow-icon" aria-hidden="true"></span></a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

    </div>

    <?php include 'sidebar.php'; ?>

</div>

<?php
include 'footer.php';
?>