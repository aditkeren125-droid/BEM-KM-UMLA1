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
$isAdmin   = $nama_role === 'admin';

if (!in_array($nama_role, ['editor', 'admin'], true)) {
    header('Location: dashboard.php');
    exit;
}

// Editor hanya boleh moderasi komentar di artikel yang dia TULIS atau dia APPROVE (id_editor).
// Admin boleh moderasi semua komentar tanpa batasan.
$filterArtikel = '';
if (!$isAdmin) {
    $filterArtikel = " AND (p.id_user = $id_user_login ) ";
}

$errors = [];
$sukses = '';

// ==========================================
// PROSES AKSI (approve / spam / hapus)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi         = $_POST['aksi'] ?? '';
    $id_komentar  = isset($_POST['id_komentar']) ? (int) $_POST['id_komentar'] : 0;

    if ($id_komentar <= 0) {
        $errors[] = 'Komentar tidak valid.';
    } else {

        // Verifikasi komentar ini memang termasuk yang boleh dimoderasi oleh user ini
        // (penting untuk editor, supaya tidak bisa moderasi komentar di artikel orang lain
        // hanya dengan mengetik id_komentar secara manual di form)
        $sqlCek = "SELECT k.id_komentar
                   FROM bem_komentar k
                   JOIN bem_post p ON k.id_post = p.id_post
                   WHERE k.id_komentar = $id_komentar $filterArtikel";
        $resultCek = $conn->query($sqlCek);

        if (!$resultCek || $resultCek->num_rows === 0) {
            $errors[] = 'Anda tidak punya izin memoderasi komentar ini.';
        } else {

            if ($aksi === 'approve') {
                $stmt = $conn->prepare("UPDATE bem_komentar SET status = 'approved' WHERE id_komentar = ?");
                $stmt->bind_param('i', $id_komentar);
                $stmt->execute();
                $sukses = 'approve';

            } elseif ($aksi === 'spam') {
                $stmt = $conn->prepare("UPDATE bem_komentar SET status = 'spam' WHERE id_komentar = ?");
                $stmt->bind_param('i', $id_komentar);
                $stmt->execute();
                $sukses = 'spam';

            } elseif ($aksi === 'hapus') {
                // Hapus permanen -- termasuk balasan-balasannya (kalau ini komentar induk)
                $stmtHapusBalasan = $conn->prepare("DELETE FROM bem_komentar WHERE parent_id = ?");
                $stmtHapusBalasan->bind_param('i', $id_komentar);
                $stmtHapusBalasan->execute();

                $stmt = $conn->prepare("DELETE FROM bem_komentar WHERE id_komentar = ?");
                $stmt->bind_param('i', $id_komentar);
                $stmt->execute();
                $sukses = 'hapus';
            }

            if (empty($errors) && $sukses !== '') {
                header('Location: data_komentar.php?sukses=' . $sukses);
                exit;
            }
        }
    }
}

// ==========================================
// AMBIL DAFTAR KOMENTAR
// Dikelompokkan jadi 2: menunggu moderasi (pending), dan yang sudah disetujui (approved)
// ==========================================
$sqlPending = "SELECT k.id_komentar, k.nama, k.email, k.konten, k.parent_id, k.created_at,
                      p.judul, p.slug
               FROM bem_komentar k
               JOIN bem_post p ON k.id_post = p.id_post
               WHERE k.status = 'pending' $filterArtikel
               ORDER BY k.created_at ASC";
$resultPending = $conn->query($sqlPending);

$sqlApproved = "SELECT k.id_komentar, k.nama, k.email, k.konten, k.parent_id, k.created_at,
                       p.judul, p.slug
                FROM bem_komentar k
                JOIN bem_post p ON k.id_post = p.id_post
                WHERE k.status = 'approved' $filterArtikel
                ORDER BY k.created_at DESC
                LIMIT 50";
$resultApproved = $conn->query($sqlApproved);

$active_page = 'data_komentar';
$page_title  = 'Moderasi Komentar';
$breadcrumb  = ['Home' => '#', 'Moderasi Komentar' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-chat-square-text"></i> <?php echo $page_title; ?>
            <?php if (!$isAdmin): ?>
                <small class="text-muted fs-6">(artikel saya)</small>
            <?php endif; ?>
        </h1>
    </div>

    <?php if (isset($_GET['sukses'])): ?>
        <?php
        $pesanSukses = [
            'approve' => 'Komentar berhasil disetujui.',
            'spam'    => 'Komentar ditandai sebagai spam.',
            'hapus'   => 'Komentar berhasil dihapus.',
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

    <!-- ==========================================
    MENUNGGU MODERASI
    ========================================== -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-hourglass-split"></i> Menunggu Moderasi</span>
            <?php if ($resultPending && $resultPending->num_rows > 0): ?>
                <span class="badge bg-warning text-dark"><?php echo $resultPending->num_rows; ?> komentar</span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if ($resultPending && $resultPending->num_rows > 0): ?>
                <?php while ($k = $resultPending->fetch_assoc()): ?>
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between flex-wrap">
                            <div>
                                <strong><?php echo htmlspecialchars($k['nama']); ?></strong>
                                <span class="text-muted small">(<?php echo htmlspecialchars($k['email']); ?>)</span>
                                <?php if ($k['parent_id']): ?>
                                    <span class="badge bg-light text-dark border ms-1">Balasan</span>
                                <?php endif; ?>
                            </div>
                            <span class="text-muted small"><?php echo date('d M Y H:i', strtotime($k['created_at'])); ?></span>
                        </div>

                        <p class="mb-2 mt-2"><?php echo nl2br(htmlspecialchars($k['konten'])); ?></p>

                        <div class="text-muted small mb-2">
                            Pada artikel:
                            <a href="<?php echo $baseurl; ?>/detail_berita.php?slug=<?php echo urlencode($k['slug']); ?>" target="_blank">
                                <?php echo htmlspecialchars($k['judul']); ?> <i class="bi bi-box-arrow-up-right"></i>
                            </a>
                        </div>

                        <form method="POST" class="d-inline">
                            <input type="hidden" name="aksi" value="approve">
                            <input type="hidden" name="id_komentar" value="<?php echo (int) $k['id_komentar']; ?>">
                            <button type="submit" class="btn btn-sm btn-success">
                                <i class="bi bi-check-lg"></i> Setujui
                            </button>
                        </form>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="aksi" value="spam">
                            <input type="hidden" name="id_komentar" value="<?php echo (int) $k['id_komentar']; ?>">
                            <button type="submit" class="btn btn-sm btn-warning">
                                <i class="bi bi-flag"></i> Tandai Spam
                            </button>
                        </form>
                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#hapusModal<?php echo (int) $k['id_komentar']; ?>">
                            <i class="bi bi-trash"></i> Hapus
                        </button>

                        <!-- Modal konfirmasi hapus -->
                        <div class="modal fade" id="hapusModal<?php echo (int) $k['id_komentar']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Hapus Komentar</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        Hapus komentar dari <strong><?php echo htmlspecialchars($k['nama']); ?></strong> secara permanen?
                                        <?php if (!$k['parent_id']): ?>
                                            <br><small class="text-danger">Semua balasan pada komentar ini juga akan ikut terhapus.</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <form method="POST">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id_komentar" value="<?php echo (int) $k['id_komentar']; ?>">
                                            <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-muted mb-0 text-center py-3">Tidak ada komentar yang menunggu moderasi.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- ==========================================
    KOMENTAR TERSETUJUI (50 terbaru)
    ========================================== -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="bi bi-check-circle"></i> Komentar Tersetujui (Terbaru)
        </div>
        <div class="card-body">
            <?php if ($resultApproved && $resultApproved->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Komentar</th>
                                <th>Artikel</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($k = $resultApproved->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($k['nama']); ?></td>
                                    <td><?php echo htmlspecialchars(mb_strimwidth($k['konten'], 0, 60, '...')); ?></td>
                                    <td>
                                        <a href="<?php echo $baseurl; ?>/detail_berita.php?slug=<?php echo urlencode($k['slug']); ?>" target="_blank">
                                            <?php echo htmlspecialchars(mb_strimwidth($k['judul'], 0, 30, '...')); ?>
                                        </a>
                                    </td>
                                    <td><?php echo date('d M Y', strtotime($k['created_at'])); ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#hapusModalA<?php echo (int) $k['id_komentar']; ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>

                                        <div class="modal fade" id="hapusModalA<?php echo (int) $k['id_komentar']; ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Hapus Komentar</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        Hapus komentar dari <strong><?php echo htmlspecialchars($k['nama']); ?></strong> secara permanen?
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <form method="POST">
                                                            <input type="hidden" name="aksi" value="hapus">
                                                            <input type="hidden" name="id_komentar" value="<?php echo (int) $k['id_komentar']; ?>">
                                                            <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0 text-center py-3">Belum ada komentar yang disetujui.</p>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php
include 'footer.php';
?>