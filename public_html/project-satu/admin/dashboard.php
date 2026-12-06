<?php
session_start();
include '../config.php';
include '../function.php';
include '../baseurl.php';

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
$stmtRole = $conn->prepare(
    "SELECT r.nama_role
     FROM tb_user u
     LEFT JOIN tb_role r ON u.id_role = r.id_role
     WHERE u.id_user = ?"
);
$stmtRole->bind_param('i', $id_user_login);
$stmtRole->execute();
$dataRole  = $stmtRole->get_result()->fetch_assoc();
$nama_role = strtolower($dataRole['nama_role'] ?? '');
$isAdmin   = $nama_role === 'admin';
$isEditor  = $nama_role === 'editor';
$isKontributor = $nama_role === 'kontributor';

// ==========================================
// STATISTIK "BERITA SAYA" -- untuk kontributor & editor
// ==========================================
if (!$isAdmin) {
    $stmtDraft = $conn->prepare("SELECT COUNT(*) AS jumlah FROM tb_post WHERE id_user = ? AND status = 'draft'");
    $stmtDraft->bind_param('i', $id_user_login);
    $stmtDraft->execute();
    $jumlahDraftSaya = (int) $stmtDraft->get_result()->fetch_assoc()['jumlah'];

    $stmtPendingSaya = $conn->prepare("SELECT COUNT(*) AS jumlah FROM tb_post WHERE id_user = ? AND status = 'pending'");
    $stmtPendingSaya->bind_param('i', $id_user_login);
    $stmtPendingSaya->execute();
    $jumlahPendingSaya = (int) $stmtPendingSaya->get_result()->fetch_assoc()['jumlah'];

    $stmtPublishedSaya = $conn->prepare("SELECT COUNT(*) AS jumlah FROM tb_post WHERE id_user = ? AND status = 'published'");
    $stmtPublishedSaya->bind_param('i', $id_user_login);
    $stmtPublishedSaya->execute();
    $jumlahPublishedSaya = (int) $stmtPublishedSaya->get_result()->fetch_assoc()['jumlah'];

    // 5 berita terbaru milik user ini
    $stmtBeritaSaya = $conn->prepare(
        "SELECT id_post, judul, status, created_at FROM tb_post WHERE id_user = ? ORDER BY created_at DESC LIMIT 5"
    );
    $stmtBeritaSaya->bind_param('i', $id_user_login);
    $stmtBeritaSaya->execute();
    $resultBeritaSaya = $stmtBeritaSaya->get_result();
}

// ==========================================
// "PERLU DIREVIEW" & "KOMENTAR" -- untuk editor & admin
// ==========================================
if ($isEditor || $isAdmin) {
    $resultPendingReview = $conn->query("SELECT COUNT(*) AS jumlah FROM tb_post WHERE status = 'pending'");
    $jumlahPendingReview = $resultPendingReview ? (int) $resultPendingReview->fetch_assoc()['jumlah'] : 0;

    // Komentar Menunggu Moderasi
    $filterKomentar = '';
    if (!$isAdmin) {
        $filterKomentar = " AND p.id_user = $id_user_login ";
    }
    $sqlKomentarPending = "SELECT COUNT(*) AS jumlah
                           FROM tb_komentar k
                           JOIN tb_post p ON k.id_post = p.id_post
                           WHERE k.status = 'pending' $filterKomentar";
    $resultKomentarPending = $conn->query($sqlKomentarPending);
    $jumlahKomentarPending = $resultKomentarPending ? (int) $resultKomentarPending->fetch_assoc()['jumlah'] : 0;

    // WIDGET: KOMENTAR TERBARU (5 Terakhir)
    // PERBAIKAN: Menggunakan kolom 'konten' sesuai struktur database Anda
    $sqlKomentarTerbaru = "
        SELECT k.id_komentar, k.nama, k.konten, k.status, k.created_at, p.id_post, p.judul 
        FROM tb_komentar k
        JOIN tb_post p ON k.id_post = p.id_post
        ORDER BY k.created_at DESC
        LIMIT 5
    ";
    $resultKomentarTerbaru = $conn->query($sqlKomentarTerbaru);
}

// ==========================================
// KHUSUS ADMIN: statistik keseluruhan sistem
// ==========================================
if ($isAdmin) {
    $resultTotalPost = $conn->query(
        "SELECT
            SUM(status = 'draft') AS draft,
            SUM(status = 'pending') AS pending,
            SUM(status = 'published') AS published,
            COUNT(*) AS total
         FROM tb_post"
    );
    $totalPost = $resultTotalPost->fetch_assoc();

    $resultUserPending = $conn->query("SELECT COUNT(*) AS jumlah FROM tb_user WHERE is_approved = 0");
    $jumlahUserPending = (int) $resultUserPending->fetch_assoc()['jumlah'];

    $resultTotalUser = $conn->query("SELECT COUNT(*) AS jumlah FROM tb_user WHERE is_approved = 1");
    $jumlahUserAktif = (int) $resultTotalUser->fetch_assoc()['jumlah'];

    // 5 pendaftar terbaru yang masih menunggu approval
    $resultPendaftarBaru = $conn->query(
        "SELECT username, email, created_at FROM tb_user WHERE is_approved = 0 ORDER BY created_at ASC LIMIT 5"
    );
}

$active_page = 'dashboard';
$page_title  = 'Dashboard';
$breadcrumb  = ['Home' => '#', 'Dashboard' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-speedometer2"></i> <?php echo $page_title; ?>
        </h1>
        <a href="/project-satu/tulis_berita.php" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Tulis Berita Baru
        </a>
    </div>

    <p class="text-muted mb-4">
        Selamat datang kembali, <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></strong>
        (<?php echo htmlspecialchars(ucfirst($nama_role)); ?>).
    </p>

    <?php if (!$isAdmin): ?>
        <!-- ==========================================
        STATISTIK BERITA SAYA (kontributor & editor)
        ========================================== -->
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
        <!-- ==========================================
        STATISTIK KESELURUHAN SISTEM (admin)
        ========================================== -->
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
        <!-- ==========================================
        CARD PERINGATAN CEPAT: perlu direview & komentar pending
        ========================================== -->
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

    <?php if ($isAdmin && $jumlahUserPending > 0): ?>
        <!-- ==========================================
        NOTIFIKASI PENDAFTARAN BARU (admin)
        ========================================== -->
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
            <!-- ==========================================
            BERITA SAYA TERBARU (kontributor & editor)
            ========================================== -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                        <h6 class="m-0 fw-bold"><i class="bi bi-file-earmark-text text-primary me-2"></i> Berita Saya Terbaru</h6>
                        <a href="data_artikel.php" class="small text-decoration-none">Lihat Semua</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if ($resultBeritaSaya && $resultBeritaSaya->num_rows > 0): ?>
                            <table class="table table-hover align-middle mb-0">
                                <tbody>
                                    <?php while ($b = $resultBeritaSaya->fetch_assoc()): ?>
                                        <?php
                                        $badge = match ($b['status']) {
                                            'published' => 'bg-success',
                                            'pending'   => 'bg-warning text-dark',
                                            'draft'     => 'bg-secondary',
                                            default     => 'bg-light text-dark',
                                        };
                                        ?>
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
                                    <?php endwhile; ?>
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
            <!-- ==========================================
            PENDAFTAR BARU MENUNGGU APPROVAL (admin)
            ========================================== -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                        <h6 class="m-0 fw-bold"><i class="bi bi-person-plus text-warning me-2"></i> Pendaftaran Menunggu Persetujuan</h6>
                        <a href="data_user.php" class="small text-decoration-none">Lihat Semua</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if ($resultPendaftarBaru && $resultPendaftarBaru->num_rows > 0): ?>
                            <table class="table table-hover align-middle mb-0">
                                <tbody>
                                    <?php while ($u = $resultPendaftarBaru->fetch_assoc()): ?>
                                        <tr>
                                            <td class="px-3">
                                                <div class="fw-medium text-dark"><?php echo htmlspecialchars($u['username']); ?></div>
                                                <div class="text-muted small"><i class="bi bi-envelope me-1"></i> <?php echo htmlspecialchars($u['email']); ?></div>
                                            </td>
                                            <td class="text-end text-muted small px-3">
                                                <?php echo date('d M Y', strtotime($u['created_at'])); ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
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
        <!-- ==========================================
        WIDGET KOMENTAR TERBARU (Pengganti Quick Actions)
        ========================================== -->
        <div class="col-lg-5">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                    <h6 class="m-0 fw-bold"><i class="bi bi-chat-dots text-info me-2"></i>Komentar Terbaru</h6>
                    <a href="data_komentar.php" class="small text-decoration-none">Lihat Semua</a>
                </div>
                
                <div class="card-body p-0">
                    <?php 
                    // PERBAIKAN: Penambahan pengecekan error !== false
                    if (isset($resultKomentarTerbaru) && $resultKomentarTerbaru !== false && $resultKomentarTerbaru->num_rows > 0): 
                    ?>
                        <div class="list-group list-group-flush">
                            <?php while ($komentar = $resultKomentarTerbaru->fetch_assoc()): ?>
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
                                    
                                    <!-- Isi Komentar (PERBAIKAN: mengambil dari k.konten) -->
                                    <p class="mb-2 text-muted small text-truncate" style="max-width: 100%;">
                                        "<?php echo htmlspecialchars($komentar['konten']); ?>"
                                    </p>
                                    
                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                        <!-- Judul Artikel -->
                                        <a href="edit_artikel.php?id=<?php echo (int) $komentar['id_post']; ?>" class="text-primary small text-truncate text-decoration-none" style="max-width: 70%; font-size: 0.8em;" title="<?php echo htmlspecialchars($komentar['judul']); ?>">
                                            <i class="bi bi-file-text me-1"></i> <?php echo htmlspecialchars($komentar['judul']); ?>
                                        </a>
                                        
                                        <!-- Status Badge -->
                                        <?php if ($komentar['status'] === 'pending'): ?>
                                            <span class="badge bg-warning text-dark" style="font-size: 0.7em;">Pending</span>
                                        <?php else: ?>
                                            <span class="badge bg-success" style="font-size: 0.7em;">Approved</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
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
include 'footer.php';
?>