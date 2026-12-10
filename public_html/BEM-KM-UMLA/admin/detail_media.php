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
// PROTEKSI ROLE: khusus admin (samakan dengan media.php)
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

if ($nama_role !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// ==========================================
// VALIDASI PARAMETER
// ==========================================
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: media.php');
    exit;
}
$id_media = (int) $_GET['id'];

$errors = [];

// ==========================================
// PROSES UPDATE ALT TEXT & DESKRIPSI
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'update_info') {
    $altBaru  = trim($_POST['alt_text'] ?? '');
    $deskBaru = trim($_POST['deskripsi'] ?? '');

    $altParam  = $altBaru !== '' ? $altBaru : null;
    $deskParam = $deskBaru !== '' ? $deskBaru : null;

    $stmtUpdate = $conn->prepare("UPDATE bem_media SET alt_text = ?, deskripsi = ? WHERE id_media = ?");
    $stmtUpdate->bind_param('ssi', $altParam, $deskParam, $id_media);

    if ($stmtUpdate->execute()) {
        header('Location: media_detail.php?id=' . $id_media . '&sukses=update');
        exit;
    } else {
        $errors[] = 'Gagal menyimpan perubahan.';
    }
}

// ==========================================
// PROSES HAPUS MEDIA (sama seperti di media.php)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $stmtCek = $conn->prepare("SELECT nama_file FROM bem_media WHERE id_media = ?");
    $stmtCek->bind_param('i', $id_media);
    $stmtCek->execute();
    $mediaHapus = $stmtCek->get_result()->fetch_assoc();

    if ($mediaHapus) {
        $stmtHapus = $conn->prepare("DELETE FROM bem_media WHERE id_media = ?");
        $stmtHapus->bind_param('i', $id_media);

        if ($stmtHapus->execute()) {
            $pathFile = __DIR__ . '/../uploads/' . $mediaHapus['nama_file'];
            if (file_exists($pathFile)) {
                @unlink($pathFile);
            }
            header('Location: media.php?sukses=hapus');
            exit;
        } else {
            $errors[] = 'Gagal menghapus media.';
        }
    } else {
        $errors[] = 'Media tidak ditemukan.';
    }
}

// ==========================================
// AMBIL DATA MEDIA
// ==========================================
$stmtMedia = $conn->prepare(
    "SELECT m.*, u.username
     FROM bem_media m
     LEFT JOIN bem_user u ON m.id_user = u.id_user
     WHERE m.id_media = ?"
);
$stmtMedia->bind_param('i', $id_media);
$stmtMedia->execute();
$media = $stmtMedia->get_result()->fetch_assoc();

if (!$media) {
    header('Location: media.php');
    exit;
}

// ==========================================
// DAFTAR ARTIKEL YANG MEMAKAI GAMBAR INI
// ==========================================
$stmtArtikel = $conn->prepare(
    "SELECT id_post, judul, slug, status, published_at, created_at
     FROM bem_post
     WHERE gambar = ?
     ORDER BY created_at DESC"
);
$stmtArtikel->bind_param('s', $media['nama_file']);
$stmtArtikel->execute();
$resultArtikel = $stmtArtikel->get_result();
$daftarArtikel = $resultArtikel->fetch_all(MYSQLI_ASSOC);

// ==========================================
// DAFTAR KATEGORI YANG MEMAKAI GAMBAR INI
// ==========================================
$stmtKategori = $conn->prepare(
    "SELECT id_term, nama_term, slug, tipe
     FROM bem_term
     WHERE gambar = ?
     ORDER BY nama_term ASC"
);
$stmtKategori->bind_param('s', $media['nama_file']);
$stmtKategori->execute();
$resultKategori = $stmtKategori->get_result();
$daftarKategori = $resultKategori->fetch_all(MYSQLI_ASSOC);

$totalPakai = count($daftarArtikel) + count($daftarKategori);

// Helper badge status artikel
if (!function_exists('badgeStatusArtikel')) {
    function badgeStatusArtikel($status)
    {
        $peta = [
            'published' => ['bg-success', 'published'],
            'draft'     => ['bg-secondary', 'Draf'],
            'pending'   => ['bg-warning text-dark', 'Menunggu Review'],
        ];
        [$class, $label] = $peta[$status] ?? ['bg-light text-dark', $status];
        return '<span class="badge ' . $class . '">' . htmlspecialchars($label) . '</span>';
    }
}

if (!function_exists('formatUkuranFile')) {
    function formatUkuranFile($bytes)
    {
        if (!$bytes) {
            return '-';
        }
        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024), 2) . ' MB';
        }
        return round($bytes / 1024, 1) . ' KB';
    }
}

$dimensiInfo = null;
if (!empty($media['dimensi'])) {
    $decoded = json_decode($media['dimensi'], true);
    if (is_array($decoded) && isset($decoded['width'], $decoded['height'])) {
        $dimensiInfo = $decoded['width'] . ' × ' . $decoded['height'] . ' px';
    }
}

$active_page = 'media';
$page_title  = 'Detail Media';
$breadcrumb  = ['Home' => '#', 'Media' => 'media.php', 'Detail Media' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-info-circle"></i> <?php echo $page_title; ?>
        </h1>
        <a href="media.php" class="btn btn-outline-secondary btn-sm">
            Kembali ke Media
        </a>
    </div>

    <?php if (($_GET['sukses'] ?? '') === 'update'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> Perubahan berhasil disimpan.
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

    <div class="row g-4">

        <!-- KIRI: PREVIEW + INFO FILE -->
        <div class="col-lg-5">
            <div class="card">
                <img src="<?php echo $baseurl; ?>/uploads/<?php echo htmlspecialchars($media['nama_file']); ?>"
                     class="card-img-top" style="max-height:360px; object-fit:contain; background:#f0f0f0;"
                     alt="<?php echo htmlspecialchars($media['alt_text'] ?? $media['nama_asli']); ?>">
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr>
                                <th style="width:40%;">Nama Asli</th>
                                <td><?php echo htmlspecialchars($media['nama_asli']); ?></td>
                            </tr>
                            <tr>
                                <th>Nama File</th>
                                <td><code style="font-size:11px;"><?php echo htmlspecialchars($media['nama_file']); ?></code></td>
                            </tr>
                            <tr>
                                <th>Tipe</th>
                                <td><?php echo htmlspecialchars($media['tipe_file']); ?></td>
                            </tr>
                            <tr>
                                <th>Ukuran</th>
                                <td><?php echo formatUkuranFile($media['ukuran']); ?></td>
                            </tr>
                            <tr>
                                <th>Dimensi</th>
                                <td><?php echo $dimensiInfo ?? '-'; ?></td>
                            </tr>
                            <tr>
                                <th>Diunggah oleh</th>
                                <td><?php echo htmlspecialchars($media['username'] ?? 'Tidak diketahui'); ?></td>
                            </tr>
                            <tr>
                                <th>Tanggal Unggah</th>
                                <td><?php echo date('d/m/Y H:i', strtotime($media['created_at'])); ?></td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="d-flex gap-2 mt-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" id="btnSalinUrlDetail">
                            <i class="bi bi-clipboard"></i> Salin URL
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger flex-fill" data-bs-toggle="modal" data-bs-target="#modalHapusDetail">
                            <i class="bi bi-trash"></i> Hapus
                        </button>
                    </div>
                </div>
            </div>

            <!-- Form edit alt text & deskripsi -->
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="mb-3">Edit Info</h6>
                    <form method="POST">
                        <input type="hidden" name="aksi" value="update_info">
                        <div class="mb-2">
                            <label class="form-label small">Alt Text</label>
                            <input type="text" name="alt_text" class="form-control form-control-sm"
                                   value="<?php echo htmlspecialchars($media['alt_text'] ?? ''); ?>"
                                   placeholder="Deskripsi gambar untuk aksesibilitas">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control form-control-sm" rows="2"><?php echo htmlspecialchars($media['deskripsi'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="bi bi-save"></i> Simpan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- KANAN: DAFTAR PEMAKAIAN -->
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <h5 class="mb-1">
                        <i class="bi bi-link-45deg"></i> Terpakai di <?php echo $totalPakai; ?> Artikel
                    </h5>

                    <?php if ($totalPakai === 0): ?>
                        <div class="alert alert-secondary py-2 small mb-0">
                            <i class="bi bi-info-circle"></i> Gambar ini belum/tidak dipakai artikel atau kategori manapun. Aman untuk dihapus kalau memang sudah tidak diperlukan.
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($daftarArtikel)): ?>
                        <h6 class="mt-3 mb-2"><i class="bi bi-newspaper me-1"></i> Artikel (<?php echo count($daftarArtikel); ?>)</h6>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Judul</th>
                                        <th>Status</th>
                                        <th>Tanggal</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($daftarArtikel as $art): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($art['judul']); ?></td>
                                            <td><?php echo badgeStatusArtikel($art['status']); ?></td>
                                            <td class="small text-muted">
                                                <?php echo date('d/m/Y', strtotime($art['published_at'] ?? $art['created_at'])); ?>
                                            </td>
                                            <td>
                                                <a href="<?php echo $baseurl; ?>/detail_berita.php?slug=<?php echo urlencode($art['slug']); ?>"
                                                   target="_blank" class="btn btn-sm btn-outline-secondary" aria-label="Buka artikel">
                                                    <i class="bi bi-circle" aria-hidden="true"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($daftarKategori)): ?>
                        <h6 class="mt-3 mb-2"><i class="bi bi-tag me-1"></i> Kategori/Tag (<?php echo count($daftarKategori); ?>)</h6>
                        <ul class="list-group">
                            <?php foreach ($daftarKategori as $kat): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($kat['nama_term']); ?>
                                    <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($kat['tipe']); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Modal konfirmasi hapus -->
<div class="modal fade" id="modalHapusDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Hapus Media</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <img src="<?php echo $baseurl; ?>/uploads/<?php echo htmlspecialchars($media['nama_file']); ?>" class="img-fluid rounded mb-2">
                <?php if ($totalPakai > 0): ?>
                    <div class="alert alert-danger py-2 small mb-0">
                        <i class="bi bi-exclamation-triangle"></i>
                        Gambar ini <strong>masih dipakai di <?php echo $totalPakai; ?> tempat</strong>. Menghapusnya akan membuat gambar di tempat-tempat itu hilang (broken image).
                    </div>
                <?php else: ?>
                    <p class="mb-0">Hapus gambar ini secara permanen dari server?</p>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <form method="POST">
                    <input type="hidden" name="aksi" value="hapus">
                    <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('btnSalinUrlDetail').addEventListener('click', function () {
        const url = <?php echo json_encode($baseurl . '/uploads/' . $media['nama_file']); ?>;
        navigator.clipboard.writeText(url).then(() => {
            const asli = this.innerHTML;
            this.innerHTML = '<i class="bi bi-check"></i> Tersalin';
            setTimeout(() => { this.innerHTML = asli; }, 1500);
        }).catch(() => {
            alert('Gagal menyalin, URL: ' + url);
        });
    });
</script>

<?php include 'footer.php'; ?>