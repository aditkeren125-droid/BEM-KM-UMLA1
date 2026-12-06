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
// AMBIL ROLE USER YANG LOGIN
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

// Kontributor & editor sama-sama "bukan admin", tapi bedanya:
// - kontributor hanya boleh LIHAT miliknya sendiri di tabel ini
// - editor boleh LIHAT semua artikel (perlu tau semua untuk review),
//   tapi tetap cuma boleh EDIT/HAPUS miliknya sendiri (dicek per baris di bawah)
$hanyaMilikSendiri = ($nama_role === 'kontributor');

$active_page = 'artikel';
$page_title  = 'Daftar Artikel';
$breadcrumb  = ['Home' => '#', 'Daftar Artikel' => 'active'];
include 'header.php';
?>

<!-- CONTENT -->
<div class="content-area container-fluid">

    <!-- Page Header -->
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-file-earmark-text"></i> <?php echo $page_title; ?>
            <?php if ($hanyaMilikSendiri): ?>
                <small class="text-muted fs-6">(artikel saya)</small>
            <?php endif; ?>
        </h1>
        <a href="<?php echo $baseurl; ?>/tulis_berita.php" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Tulis Artikel Baru
        </a>
    </div>

    <?php if (isset($_GET['sukses']) && $_GET['sukses'] === 'hapus'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> Artikel berhasil dihapus.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <?php
        $pesanError = [
            'forbidden'   => 'Anda tidak punya izin menghapus artikel tersebut.',
            'not_found'   => 'Artikel tidak ditemukan.',
            'gagal_hapus' => 'Gagal menghapus artikel.',
            'id_invalid'  => 'Permintaan tidak valid.',
        ];
        ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($pesanError[$_GET['error']] ?? 'Terjadi kesalahan.'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table align-middle table-striped">
            <thead>
                <tr>
                    <th scope="col">Id Post</th>
                    <th scope="col">Judul</th>
                    <?php if (!$hanyaMilikSendiri): ?>
                        <th scope="col">Penulis</th>
                    <?php endif; ?>
                    <th scope="col">Type Post</th>
                    <th scope="col">Status</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // bem_post
                // id_post, judul, slug, konten, excerpt, gambar, type_post, status, views, id_user, published_at, created_at, updated_at

                if ($hanyaMilikSendiri) {
                    $sql = "SELECT p.id_post, p.judul, p.type_post, p.status, p.id_user, u.username
                            FROM bem_post p
                            LEFT JOIN bem_user u ON p.id_user = u.id_user
                            WHERE p.type_post = 'artikel' AND p.id_user = ?
                            ORDER BY p.created_at DESC";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param('i', $id_user_login);
                    $stmt->execute();
                    $result = $stmt->get_result();
                } else {
                    // Editor & admin: lihat SEMUA artikel, siapa pun penulisnya
                    $sql = "SELECT p.id_post, p.judul, p.type_post, p.status, p.id_user, u.username
                            FROM bem_post p
                            LEFT JOIN bem_user u ON p.id_user = u.id_user
                            WHERE p.type_post = 'artikel'
                            ORDER BY p.created_at DESC";
                    $result = $conn->query($sql);
                }

                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $id       = htmlspecialchars($row["id_post"]);
                        $judul    = htmlspecialchars($row["judul"]);
                        $isOwner  = ((int) $row['id_user'] === $id_user_login);

                        // Aturan hak akses per baris (sama seperti edit_artikel.php & hapus_artikel.php):
                        // - Admin: boleh edit & hapus semua
                        // - Kontributor & editor: hanya boleh edit & hapus miliknya sendiri
                        $bolehEdit  = $isAdmin || $isOwner;
                        $bolehHapus = $isAdmin || $isOwner;
                        ?>
                        <tr>
                            <td><?php echo $id; ?></td>
                            <td><?php echo $judul; ?></td>
                            <?php if (!$hanyaMilikSendiri): ?>
                                <td><?php echo htmlspecialchars($row['username'] ?? 'Unknown'); ?></td>
                            <?php endif; ?>
                            <td><?php echo htmlspecialchars($row["type_post"]); ?></td>
                            <td>
                                <?php
                                $statusBadge = match ($row['status']) {
                                    'published' => 'bg-success',
                                    'pending'   => 'bg-warning text-dark',
                                    'draft'     => 'bg-secondary',
                                    default     => 'bg-light text-dark',
                                };
                                ?>
                                <span class="badge <?php echo $statusBadge; ?> text-uppercase"><?php echo htmlspecialchars($row["status"]); ?></span>
                            </td>
                            <td class="text-nowrap">
                                <a href="detail_artikel.php?id=<?php echo $id; ?>" class="btn btn-sm btn-info">Detail</a>

                                <?php if ($bolehEdit): ?>
                                    <a href="edit_artikel.php?id=<?php echo $id; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <?php endif; ?>

                                <?php if ($bolehHapus): ?>
                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#ActionModal<?php echo $id; ?>">
                                        Hapus
                                    </button>

                                    <!-- Modal -->
                                    <div class="modal fade" id="ActionModal<?php echo $id; ?>" tabindex="-1" aria-labelledby="ActionModalLabel<?php echo $id; ?>" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h1 class="modal-title fs-5" id="ActionModalLabel<?php echo $id; ?>">Konfirmasi Hapus</h1>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    "<?php echo $judul; ?>", apakah Anda yakin ingin menghapus data ini?
                                                </div>
                                                <div class="modal-footer">
                                                    <a href="hapus_artikel.php?id=<?php echo $id; ?>" class="btn btn-danger">Hapus</a>
                                                    <a href="#" class="btn btn-secondary" data-bs-dismiss="modal">Batal</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php
                    }
                } else {
                    $jumlahKolom = $hanyaMilikSendiri ? 5 : 6;
                    ?>
                    <tr>
                        <td colspan="<?php echo $jumlahKolom; ?>" class="text-center">
                            <?php echo $hanyaMilikSendiri ? 'Anda belum menulis artikel apa pun.' : '0 results'; ?>
                        </td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>
    </div>

</div>

<?php
include 'footer.php';
?>