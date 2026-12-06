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
// PROTEKSI ROLE: halaman ini khusus admin
// (kontributor/editor upload/pilih gambar lewat tulis_berita.php,
// tapi pengelolaan/penghapusan galeri terpusat di sini, khusus admin)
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

$errors = [];

const MAKS_UKURAN_MEDIA = 300 * 1024; // 300 KB

// ==========================================
// PROSES UPLOAD MEDIA BARU
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_upload'])) {

    $alt_text  = trim($_POST['alt_text'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if (!isset($_FILES['file_media']) || $_FILES['file_media']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Pilih file yang mau diunggah.';
    } elseif ($_FILES['file_media']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Terjadi kesalahan saat mengunggah file.';
    } elseif ($_FILES['file_media']['size'] > MAKS_UKURAN_MEDIA) {
        $errors[] = 'Ukuran file melebihi batas maksimal 300 KB.';
    } else {
        $tipeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'];
        $tipeFile      = mime_content_type($_FILES['file_media']['tmp_name']);

        if (!in_array($tipeFile, $tipeDiizinkan, true)) {
            $errors[] = 'Format file harus JPG, PNG, atau WEBP.';
        } else {
            $ekstensi = strtolower(pathinfo($_FILES['file_media']['name'], PATHINFO_EXTENSION));
            $namaAsli = $_FILES['file_media']['name'];
            $namaFile = 'media-' . uniqid() . '.' . $ekstensi;
            $tujuan   = __DIR__ . '/../uploads/' . $namaFile;

            if (!move_uploaded_file($_FILES['file_media']['tmp_name'], $tujuan)) {
                $errors[] = 'Gagal menyimpan file ke server.';
            } else {
                $ukuran     = filesize($tujuan);
                $infoGambar = @getimagesize($tujuan);
                $dimensi    = $infoGambar ? json_encode(['width' => $infoGambar[0], 'height' => $infoGambar[1]]) : null;
                $path       = 'uploads/' . $namaFile;

                $stmt = $conn->prepare(
                    "INSERT INTO bem_media (id_user, nama_file, nama_asli, path, tipe_file, ukuran, dimensi, alt_text, deskripsi)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $altParam       = $alt_text !== '' ? $alt_text : null;
                $deskripsiParam = $deskripsi !== '' ? $deskripsi : null;

                $stmt->bind_param(
                    'issssisss',
                    $id_user_login,
                    $namaFile,
                    $namaAsli,
                    $path,
                    $tipeFile,
                    $ukuran,
                    $dimensi,
                    $altParam,
                    $deskripsiParam
                );

                if ($stmt->execute()) {
                    header('Location: media.php?sukses=upload');
                    exit;
                } else {
                    $errors[] = 'Gagal menyimpan data media ke database.';
                }
            }
        }
    }
}

// ==========================================
// PROSES HAPUS MEDIA (manual, satu-satunya cara gambar benar-benar hilang dari server)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $id_media = isset($_POST['id_media']) ? (int) $_POST['id_media'] : 0;

    if ($id_media > 0) {
        $stmtCek = $conn->prepare("SELECT nama_file FROM bem_media WHERE id_media = ?");
        $stmtCek->bind_param('i', $id_media);
        $stmtCek->execute();
        $media = $stmtCek->get_result()->fetch_assoc();

        if ($media) {
            $stmtHapus = $conn->prepare("DELETE FROM bem_media WHERE id_media = ?");
            $stmtHapus->bind_param('i', $id_media);

            if ($stmtHapus->execute()) {
                $pathFile = __DIR__ . '/../uploads/' . $media['nama_file'];
                if (file_exists($pathFile)) {
                    @unlink($pathFile);
                }
                header('Location: media.php?sukses=hapus');
                exit;
            } else {
                $errors[] = 'Gagal menghapus media dari database.';
            }
        } else {
            $errors[] = 'Media tidak ditemukan.';
        }
    }
}

// ==========================================
// AMBIL SEMUA MEDIA + HITUNG PEMAKAIAN SECARA DINAMIS
// (COUNT dari bem_post.gambar & bem_term.gambar yang cocok dengan nama_file,
// BUKAN dari kolom digunakan_di -- supaya tetap akurat walau 1 gambar
// dipakai di banyak artikel/kategori sekaligus lewat fitur "Pilih dari Galeri")
// ==========================================
$filter = $_GET['filter'] ?? 'semua';

$sqlDasar = "
    SELECT m.*, u.username,
           (SELECT COUNT(*) FROM bem_post p WHERE p.gambar = m.nama_file) AS dipakai_post,
           (SELECT COUNT(*) FROM bem_term t WHERE t.gambar = m.nama_file) AS dipakai_term,
           (SELECT GROUP_CONCAT(p.judul SEPARATOR '|') FROM bem_post p WHERE p.gambar = m.nama_file) AS daftar_judul_post,
           (SELECT GROUP_CONCAT(t.nama_term SEPARATOR '|') FROM bem_term t WHERE t.gambar = m.nama_file) AS daftar_nama_kategori
    FROM bem_media m
    LEFT JOIN bem_user u ON m.id_user = u.id_user
";

$sqlWrapper = "
    SELECT x.*, (x.dipakai_post + x.dipakai_term) AS total_pakai
    FROM ($sqlDasar) AS x
";

if ($filter === 'terpakai') {
    $sqlWrapper .= " HAVING total_pakai > 0";
} elseif ($filter === 'tidak_terpakai') {
    $sqlWrapper .= " HAVING total_pakai = 0";
}
$sqlWrapper .= " ORDER BY created_at DESC";

$resultMedia = $conn->query($sqlWrapper);

// Total untuk badge di tab (dihitung terpisah, tidak terpengaruh filter yang sedang aktif)
$resultTotalSemua = $conn->query("SELECT COUNT(*) AS jumlah FROM bem_media");
$totalSemua = (int) $resultTotalSemua->fetch_assoc()['jumlah'];

$sqlHitungTidakTerpakai = "
    SELECT COUNT(*) AS jumlah FROM (
        SELECT m.id_media,
               (SELECT COUNT(*) FROM bem_post p WHERE p.gambar = m.nama_file) +
               (SELECT COUNT(*) FROM bem_term t WHERE t.gambar = m.nama_file) AS total_pakai
        FROM bem_media m
    ) AS y
    WHERE y.total_pakai = 0
";
$resultTotalTidakTerpakai = $conn->query($sqlHitungTidakTerpakai);
$totalTidakTerpakai = (int) $resultTotalTidakTerpakai->fetch_assoc()['jumlah'];

$active_page = 'media';
$page_title  = 'Media';
$breadcrumb  = ['Home' => '#', 'Media' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-images"></i> <?php echo $page_title; ?>
        </h1>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalUpload">
            <i class="bi bi-upload"></i> Unggah Media
        </button>
    </div>

    <?php if (($_GET['sukses'] ?? '') === 'hapus'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> Media berhasil dihapus.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php elseif (($_GET['sukses'] ?? '') === 'upload'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> Media berhasil diunggah.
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

    <?php if ($totalTidakTerpakai > 0): ?>
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i>
            Ada <strong><?php echo $totalTidakTerpakai; ?></strong> gambar yang sudah tidak dipakai artikel/kategori manapun
            (kemungkinan bekas artikel yang dihapus, atau gambar yang diganti saat edit).
            Gambar ini <strong>tidak otomatis terhapus</strong> supaya bisa dipakai ulang. Hapus manual di bawah kalau memang sudah tidak diperlukan.
        </div>
    <?php endif; ?>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link <?php echo $filter === 'semua' ? 'active' : ''; ?>" href="media.php?filter=semua">
                Semua <span class="badge bg-secondary"><?php echo $totalSemua; ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $filter === 'terpakai' ? 'active' : ''; ?>" href="media.php?filter=terpakai">
                Terpakai
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $filter === 'tidak_terpakai' ? 'active' : ''; ?>" href="media.php?filter=tidak_terpakai">
                Tidak Terpakai <span class="badge bg-warning text-dark"><?php echo $totalTidakTerpakai; ?></span>
            </a>
        </li>
    </ul>

    <div class="row g-3">
        <?php if ($resultMedia && $resultMedia->num_rows > 0): ?>
            <?php while ($m = $resultMedia->fetch_assoc()): ?>
                <?php
                $totalPakai = (int) $m['total_pakai'];

                // Gabungkan judul artikel + nama kategori yang memakai gambar ini jadi satu daftar untuk tooltip
                $daftarPemakai = [];
                if (!empty($m['daftar_judul_post'])) {
                    $daftarPemakai = array_merge($daftarPemakai, explode('|', $m['daftar_judul_post']));
                }
                if (!empty($m['daftar_nama_kategori'])) {
                    $daftarPemakai = array_merge($daftarPemakai, array_map(fn($n) => $n . ' (kategori)', explode('|', $m['daftar_nama_kategori'])));
                }
                $tooltipPemakai = htmlspecialchars(implode(', ', $daftarPemakai));
                ?>
                <div class="col-md-3 col-sm-4 col-6">
                    <div class="card h-100">
                        <img src="<?php echo $baseurl; ?>/uploads/<?php echo htmlspecialchars($m['nama_file']); ?>"
                             class="card-img-top" style="height:140px; object-fit:cover;"
                             alt="<?php echo htmlspecialchars($m['nama_asli']); ?>">
                        <div class="card-body p-2">
                            <p class="mb-1 small text-truncate" title="<?php echo htmlspecialchars($m['nama_asli']); ?>">
                                <?php echo htmlspecialchars($m['nama_asli']); ?>
                            </p>
                            <p class="mb-1 small text-muted">
                                <?php echo $m['ukuran'] ? number_format($m['ukuran'] / 1024, 1) . ' KB' : '-'; ?>
                            </p>
                            <?php if ($totalPakai > 0): ?>
                                <span class="badge bg-success d-block mb-1" style="font-size:11px;">
                                    <i class="bi bi-link-45deg"></i> Terpakai <?php echo $totalPakai; ?>x
                                </span>
                                <ul class="mb-0 ps-3" style="font-size:10.5px; color:#555; max-height:54px; overflow-y:auto;">
                                    <?php foreach ($daftarPemakai as $namaPemakai): ?>
                                        <li class="text-truncate" title="<?php echo htmlspecialchars($namaPemakai); ?>">
                                            <?php echo htmlspecialchars($namaPemakai); ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="badge bg-secondary d-block">Tidak terpakai</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer p-2 bg-white border-top-0 d-flex gap-1">
                            <a href="detail_media.php?id=<?php echo (int) $m['id_media']; ?>" class="btn btn-sm btn-outline-primary flex-fill">
                                <i class="bi bi-info-circle"></i> Detail
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-danger flex-fill" data-bs-toggle="modal" data-bs-target="#hapusModal<?php echo (int) $m['id_media']; ?>">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </div>
                    </div>

                    <!-- Modal konfirmasi hapus -->
                    <div class="modal fade" id="hapusModal<?php echo (int) $m['id_media']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Hapus Media</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <img src="<?php echo $baseurl; ?>/uploads/<?php echo htmlspecialchars($m['nama_file']); ?>" class="img-fluid rounded mb-2">
                                    <?php if ($totalPakai > 0): ?>
                                        <div class="alert alert-danger py-2 small mb-0">
                                            <i class="bi bi-exclamation-triangle"></i>
                                            Gambar ini <strong>masih dipakai di <?php echo $totalPakai; ?> tempat</strong>
                                            (<?php echo $tooltipPemakai; ?>). Menghapusnya akan membuat gambar di tempat-tempat itu hilang (broken image).
                                        </div>
                                    <?php else: ?>
                                        <p class="mb-0">Hapus gambar ini secara permanen dari server?</p>
                                    <?php endif; ?>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <form method="POST">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_media" value="<?php echo (int) $m['id_media']; ?>">
                                        <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <p class="text-muted text-center py-4">Belum ada media yang diupload.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- Modal Upload Media -->
<div class="modal fade" id="modalUpload" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title">Unggah Media</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="aksi_upload" value="1">
                    <div class="mb-3">
                        <label class="form-label">File (JPG/PNG/WEBP, maks 300 KB)</label>
                        <input type="file" name="file_media" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alt Text (opsional)</label>
                        <input type="text" name="alt_text" class="form-control" placeholder="Deskripsi gambar untuk aksesibilitas">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi (opsional)</label>
                        <textarea name="deskripsi" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-upload me-1"></i> Unggah
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    <?php if (!empty($errors)): ?>
    // Buka lagi modal upload kalau ada error validasi, biar user tidak perlu klik ulang
    document.addEventListener('DOMContentLoaded', function () {
        const modal = new bootstrap.Modal(document.getElementById('modalUpload'));
        modal.show();
    });
    <?php endif; ?>
</script>

<?php
include 'footer.php';
?>