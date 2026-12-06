<?php
if (session_status() === PHP_SESSION_NONE) { session_name('bem_sid'); session_start(); }
include_once '../config.php';
include_once '../function.php';
include_once '../baseurl.php';
include_once '../helpers.php';

// ==========================================
// PROTEKSI HALAMAN: hanya user yang login boleh akses
// ==========================================
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

$id_user_login = (int) $_SESSION['id_user'];

// ==========================================
// AMBIL ROLE USER YANG LOGIN
// ==========================================
$dataRole = db_one(
    "SELECT r.nama_role
     FROM bem_user u
     LEFT JOIN bem_role r ON u.id_role = r.id_role
     WHERE u.id_user = ?",
    [$id_user_login]
);
$nama_role     = strtolower($dataRole['nama_role'] ?? '');
$isAdmin       = $nama_role === 'admin';
$isEditor      = $nama_role === 'editor';
$isKontributor = $nama_role === 'kontributor';

// Helper kecil: ambil angka COUNT dengan aman (0 jika query gagal)
function dash_hitung(string $sql, array $params = []): int
{
    $row = db_one($sql, $params);
    return $row ? (int) ($row['jumlah'] ?? 0) : 0;
}

// Default nilai agar tidak ada variabel yang belum terdefinisi
$jumlahDraftSaya      = 0;
$jumlahPendingSaya    = 0;
$jumlahPublishedSaya  = 0;
$beritaSaya           = [];
$jumlahPendingReview  = 0;
$jumlahAspirasiBaru   = 0;
$jumlahAspirasiProses = 0;
$jumlahKomentarPending = 0;
$komentarTerbaru      = [];
$totalPost            = ['draft' => 0, 'pending' => 0, 'published' => 0, 'total' => 0];
$jumlahUserPending    = 0;
$jumlahUserAktif      = 0;
$pendaftarBaru        = [];

// ==========================================
// STATISTIK "BERITA SAYA" -- untuk kontributor & editor
// ==========================================
if (!$isAdmin) {
    $jumlahDraftSaya     = dash_hitung("SELECT COUNT(*) AS jumlah FROM bem_post WHERE id_user = ? AND status = 'draft'", [$id_user_login]);
    $jumlahPendingSaya   = dash_hitung("SELECT COUNT(*) AS jumlah FROM bem_post WHERE id_user = ? AND status = 'pending'", [$id_user_login]);
    $jumlahPublishedSaya = dash_hitung("SELECT COUNT(*) AS jumlah FROM bem_post WHERE id_user = ? AND status = 'published'", [$id_user_login]);

    // 5 berita terbaru milik user ini
    $beritaSaya = db_all(
        "SELECT id_post, judul, status, created_at FROM bem_post WHERE id_user = ? ORDER BY created_at DESC LIMIT 5",
        [$id_user_login]
    );
}

// ==========================================
// "PERLU DIREVIEW" & "KOMENTAR" -- untuk editor & admin
// ==========================================
if ($isEditor || $isAdmin) {
    $jumlahPendingReview = dash_hitung("SELECT COUNT(*) AS jumlah FROM bem_post WHERE status = 'pending'");
    $jumlahAspirasiBaru  = dash_hitung("SELECT COUNT(*) AS jumlah FROM bem_aspirasi WHERE status = 'baru'");
    $jumlahAspirasiProses = dash_hitung("SELECT COUNT(*) AS jumlah FROM bem_aspirasi WHERE status = 'diproses'");

    // Komentar menunggu moderasi (editor: hanya komentar pada artikel miliknya)
    if ($isAdmin) {
        $jumlahKomentarPending = dash_hitung(
            "SELECT COUNT(*) AS jumlah
             FROM bem_komentar k
             JOIN bem_post p ON k.id_post = p.id_post
             WHERE k.status = 'pending'"
        );
    } else {
        $jumlahKomentarPending = dash_hitung(
            "SELECT COUNT(*) AS jumlah
             FROM bem_komentar k
             JOIN bem_post p ON k.id_post = p.id_post
             WHERE k.status = 'pending' AND p.id_user = ?",
            [$id_user_login]
        );
    }

    // Widget: komentar terbaru (5 terakhir)
    $komentarTerbaru = db_all(
        "SELECT k.id_komentar, k.nama, k.konten, k.status, k.created_at, p.id_post, p.judul
         FROM bem_komentar k
         JOIN bem_post p ON k.id_post = p.id_post
         ORDER BY k.created_at DESC
         LIMIT 5"
    );
}

// ==========================================
// KHUSUS ADMIN: statistik keseluruhan sistem
// ==========================================
if ($isAdmin) {
    $rowTotal = db_one(
        "SELECT
            COALESCE(SUM(status = 'draft'), 0) AS draft,
            COALESCE(SUM(status = 'pending'), 0) AS pending,
            COALESCE(SUM(status = 'published'), 0) AS published,
            COUNT(*) AS total
         FROM bem_post"
    );
    if ($rowTotal) {
        $totalPost = $rowTotal;
    }

    $jumlahUserPending = dash_hitung("SELECT COUNT(*) AS jumlah FROM bem_user WHERE is_approved = 0");
    $jumlahUserAktif   = dash_hitung("SELECT COUNT(*) AS jumlah FROM bem_user WHERE is_approved = 1");

    // 5 pendaftar terbaru yang masih menunggu approval
    $pendaftarBaru = db_all(
        "SELECT username, email, created_at FROM bem_user WHERE is_approved = 0 ORDER BY created_at ASC LIMIT 5"
    );
}

// Peta warna badge status (kompatibel PHP 7 & 8)
$mapBadge = [
    'published' => 'bg-success',
    'pending'   => 'bg-warning text-dark',
    'draft'     => 'bg-secondary',
];

$active_page = 'dashboard';
$page_title  = 'Dashboard';
$breadcrumb  = ['Home' => '#', 'Dashboard' => 'active'];
include_once 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-speedometer2"></i> <?php echo htmlspecialchars($page_title); ?>
        </h1>
        <a href="<?php echo htmlspecialchars($baseurl ?? ''); ?>/tulis_berita.php" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Tulis Berita Baru
        </a>
    </div>

    <?php if (empty($db_ready)): ?>
        <div class="alert alert-danger">Koneksi database gagal. Periksa kredensial di config.php.</div>
    <?php endif; ?>

    <?php echo flash_tampil(); ?>

    <p class="text-muted mb-4">
        Selamat datang kembali, <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></strong>
        (<?php echo htmlspecialchars(ucfirst($nama_role)); ?>).
    </p>

    <?php if (!$isAdmin): ?>
        <!-- STATISTIK BERITA SAYA (kontributor & editor) -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-secondary">
                    <div class="card-body">
                        <div class="text-muted small">Draf Saya</div>
                        <div class="h3 mb-0"><?php echo $jumlahDraftSaya; ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-warning">
                    <div class="card-body">
                        <div class="text-muted small">Menunggu Review</div>
                        <div class="h3 mb-0 text-warning"><?php echo $jumlahPendingSaya; ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-success">
                    <div class="card-body">
                        <div class="text-muted small">Sudah Terbit</div>
                        <div class="h3 mb-0 text-success"><?php echo $jumlahPublishedSaya; ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
        <!-- STATISTIK KESELURUHAN SISTEM (admin) -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-secondary">
                    <div class="card-body">
                        <div class="text-muted small">Total Artikel</div>
                        <div class="h3 mb-0"><?php echo (int) $totalPost['total']; ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-warning">
                    <div class="card-body">
                        <div class="text-muted small">Pending</div>
                        <div class="h3 mb-0 text-warning"><?php echo (int) $totalPost['pending']; ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-success">
                    <div class="card-body">
                        <div class="text-muted small">Published</div>
                        <div class="h3 mb-0 text-success"><?php echo (int) $totalPost['published']; ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-primary">
                    <div class="card-body">
                        <div class="text-muted small">User Aktif</div>
                        <div class="h3 mb-0 text-primary"><?php echo $jumlahUserAktif; ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isEditor || $isAdmin): ?>
        <!-- CARD PERINGATAN CEPAT -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <a href="pending_review.php" class="text-decoration-none">
                    <div class="card border-warning">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted small">Perlu Direview</div>
                                <div class="h4 mb-0"><?php echo $jumlahPendingReview; ?> artikel</div>
                            </div>
                            <i class="bi bi-hourglass-split fs-1 text-warning"></i>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-6">
                <a href="data_komentar.php" class="text-decoration-none">
                    <div class="card border-info">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted small">Komentar Menunggu Moderasi</div>
                                <div class="h4 mb-0"><?php echo $jumlahKomentarPending; ?> komentar</div>
                            </div>
                            <i class="bi bi-chat-square-text fs-1 text-info"></i>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isEditor || $isAdmin): ?>
        <!-- ASPIRASI MAHASISWA -->
        <div class="card border-danger mb-4">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <div class="text-muted small">Aspirasi Mahasiswa</div>
                    <div class="h4 mb-0">
                        <?php echo $jumlahAspirasiBaru; ?> baru
                        <span class="text-muted fs-6">· <?php echo $jumlahAspirasiProses; ?> sedang diproses</span>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="aspirasi.php?status=baru" class="btn btn-danger btn-sm"><i class="bi bi-megaphone"></i> Tangani</a>
                    <a href="export.php?jenis=aspirasi" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel"></i> Ekspor Excel</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isAdmin && $jumlahUserPending > 0): ?>
        <!-- NOTIFIKASI PENDAFTARAN BARU (admin) -->
        <div class="alert alert-warning d-flex justify-content-between align-items-center mb-4">
            <span>
                <i class="bi bi-person-plus"></i>
                Ada <strong><?php echo $jumlahUserPending; ?></strong> pendaftaran user baru yang menunggu persetujuan.
            </span>
            <a href="data_user.php" class="btn btn-sm btn-warning">Lihat Sekarang</a>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <?php if (!$isAdmin): ?>
            <!-- BERITA SAYA TERBARU (kontributor & editor) -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                        <h6 class="m-0 fw-bold"><i class="bi bi-file-earmark-text text-primary me-2"></i> Berita Saya Terbaru</h6>
                        <a href="data_artikel.php" class="small text-decoration-none">Lihat Semua</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (!empty($beritaSaya)): ?>
                            <table class="table table-hover align-middle mb-0">
                                <tbody>
                                    <?php foreach ($beritaSaya as $b): ?>
                                        <?php $badge = $mapBadge[$b['status']] ?? 'bg-light text-dark'; ?>
                                        <tr>
                                            <td class="px-3">
                                                <a href="edit_artikel.php?id=<?php echo (int) $b['id_post']; ?>" class="text-decoration-none text-dark fw-medium">
                                                    <?php echo htmlspecialchars($b['judul']); ?>
                                                </a>
                                                <div class="text-muted small mt-1"><?php echo date('d M Y', strtotime($b['created_at'])); ?></div>
                                            </td>
                                            <td class="text-end px-3">
                                                <span class="badge <?php echo $badge; ?> text-uppercase" style="font-size: 0.75em;"><?php echo htmlspecialchars($b['status']); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="bi bi-journal-text text-muted fs-1 d-block mb-2"></i>
                                <p class="text-muted mb-0">Anda belum menulis artikel apa pun.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
            <!-- PENDAFTAR BARU MENUNGGU APPROVAL (admin) -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                        <h6 class="m-0 fw-bold"><i class="bi bi-person-plus text-warning me-2"></i> Pendaftaran Menunggu Persetujuan</h6>
                        <a href="data_user.php" class="small text-decoration-none">Lihat Semua</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (!empty($pendaftarBaru)): ?>
                            <table class="table table-hover align-middle mb-0">
                                <tbody>
                                    <?php foreach ($pendaftarBaru as $u): ?>
                                        <tr>
                                            <td class="px-3">
                                                <div class="fw-medium text-dark"><?php echo htmlspecialchars($u['username']); ?></div>
                                                <div class="text-muted small"><i class="bi bi-envelope me-1"></i> <?php echo htmlspecialchars($u['email']); ?></div>
                                            </td>
                                            <td class="text-end text-muted small px-3">
                                                <?php echo date('d M Y', strtotime($u['created_at'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="bi bi-shield-check text-muted fs-1 d-block mb-2"></i>
                                <p class="text-muted mb-0">Tidak ada pendaftaran yang menunggu.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($isEditor || $isAdmin): ?>
            <!-- WIDGET KOMENTAR TERBARU -->
            <div class="col-lg-5">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                        <h6 class="m-0 fw-bold"><i class="bi bi-chat-dots text-info me-2"></i>Komentar Terbaru</h6>
                        <a href="data_komentar.php" class="small text-decoration-none">Lihat Semua</a>
                    </div>

                    <div class="card-body p-0">
                        <?php if (!empty($komentarTerbaru)): ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($komentarTerbaru as $komentar): ?>
                                    <div class="list-group-item list-group-item-action p-3">
                                        <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                                            <strong class="text-dark" style="font-size: 0.9em;">
                                                <i class="bi bi-person-circle text-secondary me-1"></i>
                                                <?php echo htmlspecialchars($komentar['nama'] ?? 'Anonim'); ?>
                                            </strong>
                                            <small class="text-muted" style="font-size: 0.75em;">
                                                <?php echo date('d M, H:i', strtotime($komentar['created_at'])); ?>
                                            </small>
                                        </div>

                                        <p class="mb-2 text-muted small text-truncate" style="max-width: 100%;">
                                            "<?php echo htmlspecialchars($komentar['konten'] ?? ''); ?>"
                                        </p>

                                        <div class="d-flex justify-content-between align-items-center mt-2">
                                            <a href="edit_artikel.php?id=<?php echo (int) $komentar['id_post']; ?>" class="text-primary small text-truncate text-decoration-none" style="max-width: 70%; font-size: 0.8em;" title="<?php echo htmlspecialchars($komentar['judul']); ?>">
                                                <i class="bi bi-file-text me-1"></i> <?php echo htmlspecialchars($komentar['judul']); ?>
                                            </a>

                                            <?php if ($komentar['status'] === 'pending'): ?>
                                                <span class="badge bg-warning text-dark" style="font-size: 0.7em;">Pending</span>
                                            <?php else: ?>
                                                <span class="badge bg-success" style="font-size: 0.7em;">Approved</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="bi bi-chat-square-text text-muted fs-1 d-block mb-2"></i>
                                <p class="text-muted mb-0">Belum ada komentar terbaru.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>

</div>

<?php
include_once 'footer.php';
