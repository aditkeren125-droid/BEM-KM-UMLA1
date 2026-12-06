<?php
if (session_status() === PHP_SESSION_NONE) { session_name('bem_sid'); session_start(); }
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
// PROTEKSI ROLE: halaman ini khusus editor & admin
// ==========================================
$stmtRole = $conn->prepare(
    "SELECT r.nama_role
     FROM bem_user u
     LEFT JOIN bem_role r ON u.id_role = r.id_role
     WHERE u.id_user = ?"
);
$stmtRole->bind_param('i', $id_user_login);
$stmtRole->execute();
$dataRole  = $stmtRole->get_result()->fetch_assoc();
$nama_role = strtolower($dataRole['nama_role'] ?? '');

if (!in_array($nama_role, ['editor', 'admin'], true)) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$sukses = '';

// ==========================================
// PROSES AKSI (approve / tolak)
// CATATAN KETERBATASAN VERSI INI:
// - Skema bem_post belum punya kolom id_editor & catatan_revisi,
//   dan status belum punya state 'revisi'.
// - "Tolak" di sini cuma mengembalikan status ke 'draft', TANPA
//   menyimpan alasan penolakan. Kontributor perlu diberi tahu manual
//   (mis. lewat chat/luar sistem) sampai skema di-upgrade nanti.
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi      = $_POST['aksi'] ?? '';
    $id_post   = isset($_POST['id_post']) ? (int) $_POST['id_post'] : 0;

    if ($id_post <= 0) {
        $errors[] = 'Artikel tidak valid.';
    } else {

        if ($aksi === 'approve') {
            $stmt = $conn->prepare(
                "UPDATE bem_post SET status = 'published', published_at = NOW() WHERE id_post = ? AND status = 'pending'"
            );
            $stmt->bind_param('i', $id_post);
            $stmt->execute();
            $sukses = 'approve';

        } elseif ($aksi === 'tolak') {
            $stmt = $conn->prepare(
                "UPDATE bem_post SET status = 'draft' WHERE id_post = ? AND status = 'pending'"
            );
            $stmt->bind_param('i', $id_post);
            $stmt->execute();
            $sukses = 'tolak';
        }

        if (empty($errors) && $sukses !== '') {
            header('Location: pending_review.php?sukses=' . $sukses);
            exit;
        }
    }
}

// ==========================================
// AMBIL DAFTAR ARTIKEL BERSTATUS PENDING
// ==========================================
$sqlPending = "SELECT p.id_post, p.judul, p.slug, p.excerpt, p.created_at, u.username,
                      (SELECT t.nama_term
                       FROM bem_term_relation r
                       JOIN bem_term t ON r.id_term = t.id_term
                       WHERE r.id_post = p.id_post AND t.tipe = 'kategori'
                       LIMIT 1) AS nama_kategori
               FROM bem_post p
               LEFT JOIN bem_user u ON p.id_user = u.id_user
               WHERE p.status = 'pending'
               ORDER BY p.created_at ASC";
$resultPending = $conn->query($sqlPending);

$active_page = 'pending_review';
$page_title  = 'Perlu Direview';
$breadcrumb  = ['Home' => '#', 'Perlu Direview' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-hourglass-split"></i> <?php echo $page_title; ?>
        </h1>
    </div>

    <!--<div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i>
        Versi saat ini belum menyimpan alasan penolakan. Tombol "Tolak" akan mengembalikan artikel
        menjadi draf tanpa catatan — sampaikan alasannya ke penulis secara manual untuk saat ini.
    </div>-->

    <?php if (isset($_GET['sukses'])): ?>
        <?php
        $pesanSukses = [
            'approve' => 'Artikel berhasil disetujui dan diterbitkan.',
            'tolak'   => 'Artikel dikembalikan menjadi draf.',
        ];
        $teks = $pesanSukses[$_GET['sukses']] ?? 'Berhasil.';
        ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($teks); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?php echo htmlspecialchars($e); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-list-check"></i> Artikel Menunggu Review</span>
            <?php if ($resultPending && $resultPending->num_rows > 0): ?>
                <span class="badge bg-warning text-dark"><?php echo $resultPending->num_rows; ?> artikel</span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Penulis</th>
                            <th>Kategori</th>
                            <th>Diajukan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultPending && $resultPending->num_rows > 0): ?>
                            <?php while ($p = $resultPending->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php echo htmlspecialchars($p['judul']); ?>
                                        <?php if (!empty($p['excerpt'])): ?>
                                            <div class="text-muted small"><?php echo htmlspecialchars(mb_strimwidth($p['excerpt'], 0, 100, '...')); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($p['username'] ?? 'Unknown'); ?></td>
                                    <td>
                                        <?php if ($p['nama_kategori']): ?>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($p['nama_kategori']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d M Y H:i', strtotime($p['created_at'])); ?></td>
                                    <td class="text-nowrap">
                                        <a href="detail_artikel.php?id=<?php echo (int) $p['id_post']; ?>" class="btn btn-sm btn-info">
                                            <i class="bi bi-eye"></i> Lihat
                                        </a>

                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="aksi" value="approve">
                                            <input type="hidden" name="id_post" value="<?php echo (int) $p['id_post']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check-lg"></i> Setujui
                                            </button>
                                        </form>

                                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#tolakModal<?php echo (int) $p['id_post']; ?>">
                                            <i class="bi bi-x-lg"></i> Tolak
                                        </button>

                                        <!-- Modal konfirmasi tolak -->
                                        <div class="modal fade" id="tolakModal<?php echo (int) $p['id_post']; ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Tolak Artikel</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        Artikel <strong><?php echo htmlspecialchars($p['judul']); ?></strong> akan dikembalikan
                                                        menjadi draf. Penulis (<?php echo htmlspecialchars($p['username'] ?? 'Unknown'); ?>) perlu
                                                        diberi tahu alasannya secara manual, karena versi saat ini belum menyimpan catatan revisi.
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <form method="POST">
                                                            <input type="hidden" name="aksi" value="tolak">
                                                            <input type="hidden" name="id_post" value="<?php echo (int) $p['id_post']; ?>">
                                                            <button type="submit" class="btn btn-danger">Ya, Kembalikan ke Draf</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">Tidak ada artikel yang menunggu review.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php
include 'footer.php';
?>