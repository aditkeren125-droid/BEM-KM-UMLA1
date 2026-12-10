<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';

// Kata kunci dari form search (navbar maupun sidebar) -> method GET, name="q"
$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';

// ==========================================
// Variabel untuk header.php
// ==========================================
$active_page = 'pencarian';
$page_title  = $keyword !== '' ? 'Hasil Pencarian: ' . $keyword : 'Pencarian';
$breadcrumb  = [
    'Home' => 'index.php',
    ($keyword !== '' ? 'Hasil Pencarian' : 'Pencarian') => 'active',
];

include 'header.php';

// ==========================================
// PAGINATION
// ==========================================
$perHalaman = 6;
$halaman    = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int) $_GET['page'] : 1;
$offset     = ($halaman - 1) * $perHalaman;

$totalPost    = 0;
$totalHalaman = 0;
$resultPost   = null;

// Kata kunci dari user WAJIB lewat prepared statement (beda dari id_term yang
// sebelumnya aman langsung ditulis di query, karena itu integer hasil validasi
// dari database, sedangkan kata kunci pencarian ini mentah dari input orang lain).
if ($keyword !== '') {

    // Escape karakter wildcard LIKE (% dan _) supaya tidak disalahgunakan sebagai pola pencarian
    $keywordAman = addcslashes($keyword, '%_');
    $likePattern = '%' . $keywordAman . '%';

    // Hitung total hasil
    $sqlTotal = "SELECT COUNT(*) AS total
                 FROM bem_post p
                 WHERE p.status = 'published'
                   AND (p.judul LIKE ? OR p.excerpt LIKE ? OR p.konten LIKE ?)";
    $stmtTotal = $conn->prepare($sqlTotal);
    $stmtTotal->bind_param('sss', $likePattern, $likePattern, $likePattern);
    $stmtTotal->execute();
    $totalPost    = (int) $stmtTotal->get_result()->fetch_assoc()['total'];
    $totalHalaman = (int) ceil($totalPost / $perHalaman);

    // Ambil datanya
    $sqlPost = "SELECT p.id_post, p.judul, p.slug, p.excerpt, p.gambar, p.views, p.published_at,
                       u.username,
                       (SELECT t.nama_term
                        FROM bem_term_relation r
                        JOIN bem_term t ON r.id_term = t.id_term
                        WHERE r.id_post = p.id_post AND t.tipe = 'kategori'
                        LIMIT 1) AS nama_kategori
                FROM bem_post p
                LEFT JOIN bem_user u ON p.id_user = u.id_user
                WHERE p.status = 'published'
                  AND (p.judul LIKE ? OR p.excerpt LIKE ? OR p.konten LIKE ?)
                ORDER BY p.published_at DESC
                LIMIT ? OFFSET ?";
    $stmtPost = $conn->prepare($sqlPost);
    $stmtPost->bind_param('sssii', $likePattern, $likePattern, $likePattern, $perHalaman, $offset);
    $stmtPost->execute();
    $resultPost = $stmtPost->get_result();
}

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
            <h1 class="h3 mb-1"><i class="fas fa-search me-2" style="color:var(--bs-primary);"></i>Pencarian</h1>

            <!-- Form pencarian, sekalian ditampilkan di halaman ini supaya bisa cari ulang -->
            <form action="pencarian.php" method="GET" class="d-flex mt-3" style="max-width:500px;">
                <input type="text" name="q" class="form-control me-2" placeholder="Cari berita..."
                       value="<?php echo htmlspecialchars($keyword); ?>">
                <button type="submit" class="btn btn-danger text-nowrap">
                    <i class="fas fa-search"></i> Cari
                </button>
            </form>

            <?php if ($keyword !== ''): ?>
                <p class="text-muted small mt-3 mb-0">
                    Menampilkan <?php echo $totalPost; ?> hasil untuk "<?php echo htmlspecialchars($keyword); ?>"
                </p>
            <?php endif; ?>
        </div>

        <?php if ($keyword === ''): ?>

            <p class="text-muted text-center py-4">Masukkan kata kunci untuk mencari berita.</p>

        <?php else: ?>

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
                        <p class="text-muted text-center py-4">
                            Tidak ada berita yang cocok dengan "<?php echo htmlspecialchars($keyword); ?>".
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($totalHalaman > 1): ?>
                <nav aria-label="Page navigation" class="mt-3">
                    <ul class="pagination pagination-custom justify-content-center">
                        <li class="page-item <?php echo $halaman <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?q=<?php echo urlencode($keyword); ?>&page=<?php echo max(1, $halaman - 1); ?>" aria-label="Halaman sebelumnya"><span class="arrow-icon" aria-hidden="true"></span></a>
                        </li>
                        <?php for ($i = 1; $i <= $totalHalaman; $i++): ?>
                            <li class="page-item <?php echo $i === $halaman ? 'active' : ''; ?>">
                                <a class="page-link" href="?q=<?php echo urlencode($keyword); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $halaman >= $totalHalaman ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?q=<?php echo urlencode($keyword); ?>&page=<?php echo min($totalHalaman, $halaman + 1); ?>" aria-label="Halaman berikutnya"><span class="arrow-icon" aria-hidden="true"></span></a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>

        <?php endif; ?>

    </div>

    <?php include 'sidebar.php'; ?>

</div>

<?php
include 'footer.php';
?>