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

$id_user_login  = (int) $_SESSION['id_user'];
$username_login = $_SESSION['username'] ?? '';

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

$bolehLangsungPublish = in_array($nama_role, ['editor', 'admin'], true);

$errors = [];
$isPostRequest = $_SERVER['REQUEST_METHOD'] === 'POST';

const MAKS_UKURAN_GAMBAR = 300 * 1024; // 300 KB

// ==========================================
// UPLOAD GAMBAR ARTIKEL (maks 300 KB, disimpan ke folder uploads/ di ROOT situs)
// ==========================================
if (!function_exists('bem_upload_gambar_artikel')) {
    function bem_upload_gambar_artikel(array $f): array
    {
        $kode = (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE || (int) ($f['size'] ?? 0) > MAKS_UKURAN_GAMBAR) {
            return ['ok' => false, 'error' => 'Ukuran gambar melebihi batas maksimal 300 KB.'];
        }
        if ($kode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Terjadi kesalahan saat mengunggah gambar (kode ' . $kode . ').'];
        }

        // Cek isi file yang sebenarnya (bukan hanya ekstensi)
        $info = @getimagesize($f['tmp_name']);
        $peta = [
            IMAGETYPE_JPEG => ['image/jpeg', 'jpg'],
            IMAGETYPE_PNG  => ['image/png',  'png'],
            IMAGETYPE_WEBP => ['image/webp', 'webp'],
        ];
        if (!$info || !isset($peta[$info[2]])) {
            return ['ok' => false, 'error' => 'Format gambar harus JPG, PNG, atau WEBP.'];
        }

        // Folder uploads ada di root situs (sejajar index.php), BUKAN di dalam admin/
        $folder = dirname(__DIR__) . '/uploads/';
        if (!is_dir($folder) && !@mkdir($folder, 0755, true)) {
            return ['ok' => false, 'error' => 'Folder uploads tidak ada dan gagal dibuat. Buat folder "uploads" di folder BEM-KM-UMLA.'];
        }
        if (!is_writable($folder)) {
            return ['ok' => false, 'error' => 'Folder uploads tidak bisa ditulis. Ubah izin folder uploads menjadi 755 (atau 775).'];
        }

        $nama = 'berita-' . bin2hex(random_bytes(8)) . '.' . $peta[$info[2]][1];
        if (!move_uploaded_file($f['tmp_name'], $folder . $nama)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan file gambar ke server.'];
        }

        return [
            'ok'      => true,
            'nama'    => $nama,
            'asli'    => (string) $f['name'],
            'tipe'    => $peta[$info[2]][0],
            'ukuran'  => (int) filesize($folder . $nama),
            'dimensi' => json_encode(['width' => $info[0], 'height' => $info[1]]),
        ];
    }
}

if (!function_exists('buatSlug')) {
    function buatSlug($string)
    {
        $slug = strtolower(trim($string));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
    }
}

// Slug unik, mengecualikan artikel ini sendiri
function slugUnikEdit($conn, $slug, $id_post_saat_ini)
{
    $slugAsli = $slug;
    $i        = 1;
    while (true) {
        $stmt = $conn->prepare("SELECT id_post FROM bem_post WHERE slug = ? AND id_post != ? LIMIT 1");
        $stmt->bind_param('si', $slug, $id_post_saat_ini);
        $stmt->execute();
        $hasil = $stmt->get_result();
        if ($hasil->num_rows === 0) {
            return $slug;
        }
        $slug = $slugAsli . '-' . $i;
        $i++;
    }
}

// ==========================================
// VALIDASI PARAMETER & AMBIL DATA ARTIKEL
// ==========================================
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: data_artikel.php?error=id_invalid');
    exit;
}
$id_post = (int) $_GET['id'];

$stmtPost = $conn->prepare("SELECT * FROM bem_post WHERE id_post = ?");
$stmtPost->bind_param('i', $id_post);
$stmtPost->execute();
$postLama = $stmtPost->get_result()->fetch_assoc();

if (!$postLama) {
    header('Location: data_artikel.php?error=not_found');
    exit;
}

// ==========================================
// ATURAN HAK AKSES: admin boleh edit siapa saja,
// kontributor & editor hanya boleh edit miliknya sendiri
// ==========================================
$adalahPemilik = ((int) $postLama['id_user'] === $id_user_login);
if (!$isAdmin && !$adalahPemilik) {
    header('Location: data_artikel.php?error=forbidden');
    exit;
}

// Kategori & tag yang sedang terpasang (untuk pre-fill)
$stmtKT = $conn->prepare(
    "SELECT t.id_term FROM bem_term_relation r JOIN bem_term t ON r.id_term = t.id_term
     WHERE r.id_post = ? AND t.tipe = 'kategori' LIMIT 1"
);
$stmtKT->bind_param('i', $id_post);
$stmtKT->execute();
$rowKategoriTerpilih = $stmtKT->get_result()->fetch_assoc();
$id_kategori = $rowKategoriTerpilih ? (int) $rowKategoriTerpilih['id_term'] : 0;

$stmtTT = $conn->prepare(
    "SELECT t.id_term FROM bem_term_relation r JOIN bem_term t ON r.id_term = t.id_term
     WHERE r.id_post = ? AND t.tipe = 'tag'"
);
$stmtTT->bind_param('i', $id_post);
$stmtTT->execute();
$resultTagTerpilih = $stmtTT->get_result();
$tagTerpilih = [];
while ($row = $resultTagTerpilih->fetch_assoc()) {
    $tagTerpilih[] = (int) $row['id_term'];
}

// Nilai default form dari data lama (dipakai kalau belum ada submit / GET request)
$judul   = $postLama['judul'];
$excerpt = $postLama['excerpt'];
$konten  = $postLama['konten'];
$gambarUntukPreview = $postLama['gambar'];

// ==========================================
// PROSES SIMPAN PERUBAHAN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $judul       = trim($_POST['judul'] ?? '');
    $excerpt     = trim($_POST['excerpt'] ?? '');
    $konten      = trim($_POST['konten'] ?? '');
    $id_kategori = isset($_POST['kategori']) ? (int) $_POST['kategori'] : 0;
    $tagTerpilih = isset($_POST['tags']) && is_array($_POST['tags']) ? array_map('intval', $_POST['tags']) : [];
    $aksi        = $_POST['aksi'] ?? 'draft';

    // Kontributor tidak boleh langsung publish
    if ($aksi === 'terbitkan' && !$bolehLangsungPublish) {
        $aksi = 'pending';
    }

    if ($judul === '') {
        $errors[] = 'Judul berita wajib diisi.';
    }
    if ($konten === '') {
        $errors[] = 'Isi berita wajib diisi.';
    }
    if ($id_kategori <= 0) {
        $errors[] = 'Kategori wajib dipilih.';
    }

    // ---------- Gambar baru / Galeri / Hapus (Sistem Tulis Berita) ----------
    $gambarFinal        = $postLama['gambar'];
    $statusGambar       = 'tetap'; // tetap, upload_baru, dari_galeri, hapus
    
    $namaFileGambarBaru = null;
    $gambarDariGaleri   = trim($_POST['gambar_existing'] ?? '');
    $adaFileBaru        = isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE;

    // Supaya preview tidak hilang saat gagal validasi
    $gambarUntukPreview = $adaFileBaru ? null : $gambarDariGaleri; 

    if ($adaFileBaru) {
        $up = bem_upload_gambar_artikel($_FILES['gambar']);
        if (!$up['ok']) {
            $errors[] = $up['error'];
        } else {
            $namaFileGambarBaru = $up['nama'];
            $statusGambar       = 'upload_baru';
            $gambarFinal        = $up['nama'];
            $namaAsliGambar     = $up['asli'];
            $tipeFileGambar     = $up['tipe'];
            $ukuranFileGambar   = $up['ukuran'];
            $dimensiGambar      = $up['dimensi'];
        }
    } else {
        // Jika tidak ada file upload baru, cek input gambar_existing (galeri)
        if ($gambarDariGaleri !== $postLama['gambar']) {
            if ($gambarDariGaleri === '') {
                // User menghapus pilihan gambar
                $gambarFinal = null;
                $statusGambar = 'hapus';
            } else {
                // User memilih gambar lain dari galeri
                $stmtCekGaleri = $conn->prepare("SELECT nama_file FROM bem_media WHERE nama_file = ? LIMIT 1");
                $stmtCekGaleri->bind_param('s', $gambarDariGaleri);
                $stmtCekGaleri->execute();
                if ($stmtCekGaleri->get_result()->fetch_assoc()) {
                    $gambarFinal = $gambarDariGaleri;
                    $statusGambar = 'dari_galeri';
                } else {
                    $errors[] = 'Gambar yang dipilih dari galeri tidak valid.';
                }
            }
        }
    }

    // ---------- Simpan Perubahan ke Database ----------
    if (empty($errors)) {
        $slug        = slugUnikEdit($conn, buatSlug($judul), $id_post);
        $status      = $aksi === 'terbitkan' ? 'published' : ($aksi === 'pending' ? 'pending' : 'draft');
        $publishedAt = $aksi === 'terbitkan' && empty($postLama['published_at']) ? date('Y-m-d H:i:s') : $postLama['published_at'];

        $stmt = $conn->prepare(
            "UPDATE bem_post
             SET judul = ?, slug = ?, konten = ?, excerpt = ?, gambar = ?, status = ?, published_at = ?
             WHERE id_post = ?"
        );
        $stmt->bind_param(
            'sssssssi',
            $judul, $slug, $konten, $excerpt, $gambarFinal, $status, $publishedAt, $id_post
        );

        if ($stmt->execute()) {

            // Update bem_media jika ada perubahan gambar
            if ($statusGambar !== 'tetap') {
                // 1. Lepaskan status 'digunakan_di' untuk gambar lama
                if (!empty($postLama['gambar'])) {
                    $digunakanDiLama = 'post:' . $id_post;
                    $stmtLepasKaitan = $conn->prepare("UPDATE bem_media SET digunakan_di = NULL WHERE digunakan_di = ? AND nama_file = ?");
                    $stmtLepasKaitan->bind_param('ss', $digunakanDiLama, $postLama['gambar']);
                    $stmtLepasKaitan->execute();
                }

                // 2. Jika upload baru, masukkan ke bem_media
                if ($statusGambar === 'upload_baru') {
                    $pathRelatif = 'uploads/' . $namaFileGambarBaru;
                    $digunakanDiBaru = 'post:' . $id_post;
                    $stmtMedia = $conn->prepare(
                        "INSERT INTO bem_media (id_user, nama_file, nama_asli, path, tipe_file, ukuran, dimensi, digunakan_di)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $stmtMedia->bind_param(
                        'issssiss',
                        $id_user_login, $namaFileGambarBaru, $namaAsliGambar, $pathRelatif,
                        $tipeFileGambar, $ukuranFileGambar, $dimensiGambar, $digunakanDiBaru
                    );
                    $stmtMedia->execute();
                } 
                // 3. Jika ambil dari galeri, kaitkan gambar galeri tersebut ke artikel ini
                elseif ($statusGambar === 'dari_galeri') {
                    $digunakanDiBaru = 'post:' . $id_post;
                    $stmtKaitGaleri = $conn->prepare("UPDATE bem_media SET digunakan_di = ? WHERE nama_file = ?");
                    $stmtKaitGaleri->bind_param('ss', $digunakanDiBaru, $gambarFinal);
                    $stmtKaitGaleri->execute();
                }
            }

            // Update Relasi Kategori & Tag
            $stmtHapusRelasi = $conn->prepare("DELETE FROM bem_term_relation WHERE id_post = ?");
            $stmtHapusRelasi->bind_param('i', $id_post);
            $stmtHapusRelasi->execute();

            $stmtRelasi = $conn->prepare("INSERT INTO bem_term_relation (id_post, id_term) VALUES (?, ?)");
            $stmtRelasi->bind_param('ii', $id_post, $id_kategori);
            $stmtRelasi->execute();

            foreach ($tagTerpilih as $id_tag) {
                if ($id_tag > 0) {
                    $stmtRelasi->bind_param('ii', $id_post, $id_tag);
                    $stmtRelasi->execute();
                }
            }

            header('Location: edit_artikel.php?id=' . $id_post . '&sukses=1');
            exit;
        } else {
            $errors[] = 'Gagal menyimpan perubahan ke database: ' . $stmt->error;
        }
    }
}

// ==========================================
// AMBIL DATA KATEGORI & TAG
// ==========================================
$sqlKategori    = "SELECT id_term, nama_term FROM bem_term WHERE tipe = 'kategori' AND is_active = 1 ORDER BY urutan ASC";
$resultKategori = $conn->query($sqlKategori);

$sqlTag    = "SELECT id_term, nama_term FROM bem_term WHERE tipe = 'tag' AND is_active = 1 ORDER BY nama_term ASC";
$resultTag = $conn->query($sqlTag);

// ==========================================
// AMBIL DAFTAR MEDIA UNTUK TAB "GALERI"
// ==========================================
$sqlMediaGaleri    = "SELECT nama_file, nama_asli FROM bem_media ORDER BY created_at DESC LIMIT 200";
$resultMediaGaleri = $conn->query($sqlMediaGaleri);

$active_page = 'Tulis Berita';
$page_title  = 'Edit Berita';
$breadcrumb  = ['Home' => '#', 'Edit Berita' => 'active'];

include '../header.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($page_title) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?php echo $baseurl; ?>/style.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="<?php echo $baseurl; ?>/admin/interactions.css?v=1">
<style>
    body{background:#f8f9fa;}
    .admin-topbar{
        background:var(--bs-primary);
        color:#fff;
        padding:14px 0;
        margin-bottom:24px;
    }
    .admin-topbar .brand{font-weight:700;font-size:18px;}
    .admin-topbar .writer{font-size:13px;opacity:.85;}
    .panel{
        background:#fff;
        border:1px solid var(--bs-border-color);
        border-radius:4px;
        padding:24px;
    }
    .form-label{font-weight:600;font-size:13px;color:#333;}
    .writer-field{
        background:#f0f0f0;
        font-weight:600;
    }
    .tag-picker{
        border:1px solid var(--bs-border-color);
        border-radius:4px;
        max-height:220px;
        overflow-y:auto;
        padding:10px 12px;
    }
    .tag-picker .form-check{margin-bottom:6px;}
    .tag-search{margin-bottom:10px;}
    .dropzone-img{
        border:2px dashed var(--bs-border-color);
        border-radius:4px;
        text-align:center;
        padding:26px 14px;
        cursor:pointer;
        position:relative;
        background:#fafafa;
    }
    .dropzone-img:hover{border-color:var(--bs-primary);}
    .dropzone-img input{position:absolute;inset:0;opacity:0;cursor:pointer;}
    .dropzone-img i{font-size:22px;color:#999;margin-bottom:6px;display:block;}
    .dropzone-img p{margin:0;font-size:13px;color:#555;}
    .dropzone-img small{color:#999;}
    .ukuran-info{font-size:12px;margin-top:6px;}
    .ukuran-ok{color:var(--bs-success);}
    .ukuran-lebih{color:var(--bs-danger);}
    .autosave-status{font-size:12px;color:#999;margin-top:8px;text-align:right;}
    .autosave-status.tersimpan{color:var(--bs-success);}

    /* ===== Gambar terpilih (preview di sidebar form) ===== */
    .gambar-terpilih-box{
        border:1px solid var(--bs-border-color);
        border-radius:4px;
        background:#fafafa;
    }
    .gambar-terpilih-box .gambar-kosong{color:#999;}
    .preview-gambar-terpilih img{
        width:100%;
        max-height:180px;
        object-fit:cover;
        border-radius:4px 4px 0 0;
    }
    .preview-gambar-terpilih .aksi-preview{padding:8px;}

    /* ===== Grid galeri di dalam modal ===== */
    .galeri-thumb{
        position:relative;
        border:2px solid transparent;
        border-radius:4px;
        overflow:hidden;
        cursor:pointer;
        aspect-ratio:1/1;
        background:#f0f0f0;
        margin-bottom:10px;
    }
    .galeri-thumb:hover{border-color:var(--bs-primary);}
    .galeri-thumb.dipilih{border-color:var(--bs-primary);box-shadow:0 0 0 2px var(--bs-primary) inset;}
    .galeri-thumb img{width:100%;height:100%;object-fit:cover;display:block;}
</style>
</head>
<body>

<div class="admin-topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <span class="brand"><i class="fas fa-pencil-alt me-2"></i>Edit Berita</span>
        <span>
            <span class="badge bg-light text-dark text-uppercase me-2"><?php echo htmlspecialchars($postLama['status']); ?></span>
            <span class="writer"><i class="far fa-user me-1"></i><?php echo htmlspecialchars($username_login); ?></span>
        </span>
    </div>
</div>

<div class="container pb-5">

    <?php if (isset($_GET['sukses'])): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>Perubahan berhasil disimpan.</div>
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

    <!-- Banner restore draf dari localStorage -->
    <div class="alert alert-info d-none align-items-center justify-content-between" id="draftRestoreAlert">
        <span>
            <i class="fas fa-clock-rotate-left me-2"></i>
            Ditemukan perubahan yang belum tersimpan ke server (<span id="draftRestoreWaktu"></span>).
        </span>
        <span>
            <button type="button" class="btn btn-sm btn-primary me-2" id="btnPulihkanDraft">Pulihkan</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnBuangDraft">Buang</button>
        </span>
    </div>

    <div class="row g-4">

        <!-- KIRI: AREA FORM BERITA (8 Kolom) -->
        <div class="col-lg-8">
            <form method="POST" enctype="multipart/form-data" id="formBerita">

                <div class="row g-4">

                    <!-- Kategori, Tag, Gambar -->
                    <div class="col-md-5 order-2 order-md-1">
                        <div class="sidebar-widget">
                            <div class="widget-title form-label">Kategori</div>
                            <select name="kategori" id="inputKategori" class="form-select mb-3" required>
                                <option value="">Pilih kategori</option>
                                <?php if ($resultKategori && $resultKategori->num_rows > 0): ?>
                                    <?php while ($kat = $resultKategori->fetch_assoc()): ?>
                                        <option value="<?php echo (int) $kat['id_term']; ?>"
                                            <?php echo ($id_kategori === (int) $kat['id_term']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($kat['nama_term']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <option value="" disabled>Belum ada kategori</option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="sidebar-widget mb-3">
                            <div class="widget-title form-label">Tag</div>
                            <input type="text" class="form-control tag-search" id="cariTag" placeholder="Cari tag...">
                            <div class="tag-picker" id="daftarTag">
                                <?php if ($resultTag && $resultTag->num_rows > 0): ?>
                                    <?php while ($tag = $resultTag->fetch_assoc()): ?>
                                        <div class="form-check">
                                            <input class="form-check-input tag-checkbox" type="checkbox" name="tags[]"
                                                   value="<?php echo (int) $tag['id_term']; ?>"
                                                   id="tag-<?php echo (int) $tag['id_term']; ?>"
                                                   <?php echo in_array((int) $tag['id_term'], $tagTerpilih, true) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="tag-<?php echo (int) $tag['id_term']; ?>">
                                                <?php echo htmlspecialchars($tag['nama_term']); ?>
                                            </label>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <p class="text-muted mb-0" style="font-size:13px;">Belum ada tag.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- ===== GAMBAR UTAMA: preview + modal (Adaptasi dari tulis_berita) ===== -->
                        <div class="sidebar-widget mb-3">
                            <div class="widget-title form-label">Gambar Utama</div>

                            <div class="gambar-terpilih-box" id="gambarTerpilihBox">
                                <div class="gambar-kosong text-center py-4" id="gambarKosongState"
                                     style="<?php echo !empty($gambarUntukPreview) ? 'display:none;' : ''; ?>">
                                    <i class="fas fa-image" style="font-size:26px;"></i>
                                    <p class="mb-0 small mt-2">Belum ada gambar dipilih</p>
                                </div>
                                <div class="preview-gambar-terpilih <?php echo !empty($gambarUntukPreview) ? '' : 'd-none'; ?>" id="previewGambarTerpilih">
                                    <img src="<?php echo !empty($gambarUntukPreview) ? $baseurl . '/uploads/' . htmlspecialchars($gambarUntukPreview) : ''; ?>"
                                         alt="Gambar terpilih" id="imgGambarTerpilih">
                                    <div class="aksi-preview">
                                        <button type="button" class="btn btn-sm btn-outline-danger w-100" id="btnHapusPilihanGambar">
                                            <i class="fas fa-times"></i> Hapus Gambar
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="btn btn-outline-primary btn-sm w-100 mt-2" data-bs-toggle="modal" data-bs-target="#modalPilihGambar">
                                <i class="fas fa-image me-1"></i> Pilih / Ganti Gambar
                            </button>

                            <!-- Ini yang dikirim ke form backend: nama file yang dipertahankan/dipilih -->
                            <input type="hidden" name="gambar_existing" id="inputGambarExisting"
                                   value="<?php echo htmlspecialchars($gambarUntukPreview ?? ''); ?>">

                            <div class="ukuran-info" id="infoUkuran"></div>
                        </div>

                        <div class="d-grid gap-2">
                            <?php if ($bolehLangsungPublish): ?>
                                <button type="submit" name="aksi" value="terbitkan" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-1"></i> Simpan &amp; Terbitkan
                                </button>
                            <?php else: ?>
                                <button type="submit" name="aksi" value="terbitkan" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-1"></i> Simpan &amp; Kirim untuk Direview
                                </button>
                            <?php endif; ?>
                            <button type="submit" name="aksi" value="draft" class="btn btn-outline-secondary">
                                Simpan sebagai draf
                            </button>
                            <a href="data_artikel.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times-circle me-1"></i> Batal
                            </a>
                        </div>
                    </div>

                    <!-- Judul, Excerpt, Konten -->
                    <div class="col-md-7 order-1 order-md-2 ">
                        <div class="panel h-100">
                            <div class="mb-3">
                                <label class="form-label">Nama Penulis</label>
                                <input type="text" class="form-control writer-field" value="<?php echo htmlspecialchars($username_login); ?>" readonly>
                                <div class="form-text">Terisi otomatis dari akun yang sedang login.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Judul Berita</label>
                                <input type="text" name="judul" id="inputJudul" class="form-control" placeholder="Tulis judul berita" required
                                       value="<?php echo htmlspecialchars($judul); ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Ringkasan (Excerpt)</label>
                                <textarea name="excerpt" id="inputExcerpt" class="form-control" rows="2" placeholder="Ringkasan singkat berita, tampil di daftar berita"><?php echo htmlspecialchars($excerpt ?? ''); ?></textarea>
                            </div>

                            <div class="mb-2">
                                <label class="form-label">Isi Berita</label>
                                <textarea name="konten" id="inputKonten" class="form-control" rows="14" placeholder="Tulis isi berita di sini..." required><?php echo htmlspecialchars($konten); ?></textarea>
                            </div>

                            <div class="autosave-status" id="autosaveStatus"></div>
                        </div>
                    </div>

                </div>

                <!-- ===== MODAL PILIH GAMBAR ===== -->
                <div class="modal fade" id="modalPilihGambar" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Pilih / Ganti Gambar Utama</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">

                                <ul class="nav nav-tabs mb-3">
                                    <li class="nav-item">
                                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabGaleri" type="button">
                                            <i class="fas fa-images me-1"></i> Galeri
                                        </button>
                                    </li>
                                    <li class="nav-item">
                                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabUpload" type="button">
                                            <i class="fas fa-cloud-upload-alt me-1"></i> Upload Baru
                                        </button>
                                    </li>
                                </ul>

                                <div class="tab-content">
                                    <!-- TAB GALERI -->
                                    <div class="tab-pane fade show active" id="tabGaleri">
                                        <input type="text" class="form-control form-control-sm mb-3" id="cariGaleri" placeholder="Cari nama file...">
                                        <div class="row g-2">
                                            <?php if ($resultMediaGaleri && $resultMediaGaleri->num_rows > 0): ?>
                                                <?php while ($med = $resultMediaGaleri->fetch_assoc()): ?>
                                                    <div class="col-4 col-md-3 item-galeri" data-nama="<?php echo htmlspecialchars(strtolower($med['nama_asli'] ?? $med['nama_file'])); ?>">
                                                        <div class="galeri-thumb <?php echo ($gambarUntukPreview === $med['nama_file']) ? 'dipilih' : ''; ?>" data-file="<?php echo htmlspecialchars($med['nama_file']); ?>">
                                                            <img src="<?php echo $baseurl; ?>/uploads/<?php echo htmlspecialchars($med['nama_file']); ?>"
                                                                 alt="<?php echo htmlspecialchars($med['nama_asli'] ?? ''); ?>" loading="lazy">
                                                        </div>
                                                    </div>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <p class="text-muted text-center py-4 mb-0">Belum ada gambar di galeri. Coba upload dulu lewat tab "Upload Baru".</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- TAB UPLOAD BARU -->
                                    <div class="tab-pane fade" id="tabUpload">
                                        <div class="dropzone-img" id="dropzoneGambar">
                                            <input type="file" name="gambar" id="inputGambar" accept="image/jpeg,image/png,image/webp">
                                            <i class="fas fa-cloud-upload-alt"></i>
                                            <p>Klik atau seret gambar ke sini</p>
                                            <small>JPG / PNG / WEBP — maks 300 KB</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>

            </form>
        </div>

        <!-- KANAN: SIDEBAR PUBLIK (4 Kolom) -->
        <?php include '../sidebar.php'; ?>

    </div>

</div>

<script>
    // Filter daftar tag
    const cariTag = document.getElementById('cariTag');
    const daftarTag = document.getElementById('daftarTag');
    cariTag.addEventListener('input', () => {
        const kata = cariTag.value.toLowerCase();
        daftarTag.querySelectorAll('.form-check').forEach(item => {
            const label = item.querySelector('.form-check-label').textContent.toLowerCase();
            item.style.display = label.includes(kata) ? '' : 'none';
        });
    });

    ['dragover', 'dragleave', 'drop'].forEach(evt => {
        const dz = document.getElementById('dropzoneGambar');
        dz.addEventListener(evt, (e) => {
            e.preventDefault();
            if (evt === 'drop' && e.dataTransfer.files.length) {
                document.getElementById('inputGambar').files = e.dataTransfer.files;
                document.getElementById('inputGambar').dispatchEvent(new Event('change'));
            }
        });
    });

    // ==========================================
    // PILIH GAMBAR: Galeri / Upload Baru -> update preview di luar modal
    // ==========================================
    (() => {
        const MAKS_UKURAN = 300 * 1024;

        const inputGambar         = document.getElementById('inputGambar');
        const inputGambarExisting = document.getElementById('inputGambarExisting');
        const infoUkuran          = document.getElementById('infoUkuran');

        const gambarKosongState     = document.getElementById('gambarKosongState');
        const previewGambarTerpilih = document.getElementById('previewGambarTerpilih');
        const imgGambarTerpilih     = document.getElementById('imgGambarTerpilih');
        const btnHapusPilihan       = document.getElementById('btnHapusPilihanGambar');

        // Fungsi aman untuk menutup modal meski JS Bootstrap dipanggil di footer
        function tutupModalPilihGambar() {
            const modalEl = document.getElementById('modalPilihGambar');
            if (typeof bootstrap !== 'undefined') {
                const modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modalInstance.hide();
            }
        }

        function tampilkanPreview(url) {
            imgGambarTerpilih.src = url;
            previewGambarTerpilih.classList.remove('d-none');
            gambarKosongState.style.display = 'none';
        }

        function kosongkanPilihan() {
            inputGambar.value = '';
            inputGambarExisting.value = ''; // Mengirim string kosong agar server tahu file dihapus
            infoUkuran.textContent = '';
            previewGambarTerpilih.classList.add('d-none');
            gambarKosongState.style.display = '';
            document.querySelectorAll('.galeri-thumb.dipilih').forEach(el => el.classList.remove('dipilih'));
        }

        // --- Klik thumbnail di tab Galeri ---
        document.querySelectorAll('.galeri-thumb').forEach(thumb => {
            thumb.addEventListener('click', () => {
                const namaFile = thumb.dataset.file;
                const url = thumb.querySelector('img').src;

                inputGambar.value = '';
                inputGambarExisting.value = namaFile;
                infoUkuran.textContent = '';

                document.querySelectorAll('.galeri-thumb.dipilih').forEach(el => el.classList.remove('dipilih'));
                thumb.classList.add('dipilih');

                tampilkanPreview(url);
                tutupModalPilihGambar();
            });
        });

        // --- Cari di tab Galeri ---
        const cariGaleri = document.getElementById('cariGaleri');
        if (cariGaleri) {
            cariGaleri.addEventListener('input', () => {
                const kata = cariGaleri.value.toLowerCase();
                document.querySelectorAll('.item-galeri').forEach(item => {
                    item.style.display = item.dataset.nama.includes(kata) ? '' : 'none';
                });
            });
        }

        // --- Upload baru (tab Upload Baru) ---
        inputGambar.addEventListener('change', () => {
            const file = inputGambar.files[0];
            if (!file) return;

            const ukuranKB = (file.size / 1024).toFixed(1);

            // Validasi ukuran file
            if (file.size > MAKS_UKURAN) {
                alert('GAGAL: Ukuran file ' + ukuranKB + ' KB. Batas maksimal adalah 300 KB!');
                infoUkuran.textContent = 'Ukuran file ' + ukuranKB + ' KB, melebihi batas 300 KB.';
                infoUkuran.className = 'ukuran-info ukuran-lebih';
                inputGambar.value = '';
                return;
            }

            inputGambarExisting.value = ''; // Timpa pilihan galeri
            document.querySelectorAll('.galeri-thumb.dipilih').forEach(el => el.classList.remove('dipilih'));

            infoUkuran.textContent = 'Ukuran file ' + ukuranKB + ' KB.';
            infoUkuran.className = 'ukuran-info ukuran-ok';

            const reader = new FileReader();
            reader.onload = (e) => {
                tampilkanPreview(e.target.result);
                tutupModalPilihGambar();
            };
            reader.readAsDataURL(file);
        });

        // --- Hapus pilihan ---
        btnHapusPilihan.addEventListener('click', kosongkanPilihan);
    })();

    // ==========================================
    // AUTO-SAVE PERUBAHAN KE LOCALSTORAGE
    // Key di-scope per artikel (id_post) + per user.
    // ==========================================
    (() => {
        const ID_USER    = <?php echo (int) $id_user_login; ?>;
        const ID_POST    = <?php echo (int) $id_post; ?>;
        const STORAGE_KEY = 'draft_edit_artikel_bemkmumla_' + ID_POST + '_' + ID_USER;
        const ADALAH_POST = <?php echo $isPostRequest ? 'true' : 'false'; ?>;

        const elJudul      = document.getElementById('inputJudul');
        const elExcerpt    = document.getElementById('inputExcerpt');
        const elKonten     = document.getElementById('inputKonten');
        const elKategori   = document.getElementById('inputKategori');
        const elStatus     = document.getElementById('autosaveStatus');
        const elAlert      = document.getElementById('draftRestoreAlert');
        const elAlertWaktu = document.getElementById('draftRestoreWaktu');
        const btnPulihkan  = document.getElementById('btnPulihkanDraft');
        const btnBuang     = document.getElementById('btnBuangDraft');

        function ambilTagTerpilih() {
            return Array.from(document.querySelectorAll('.tag-checkbox:checked')).map(cb => cb.value);
        }

        function bacaDraf() {
            try {
                const raw = localStorage.getItem(STORAGE_KEY);
                return raw ? JSON.parse(raw) : null;
            } catch (e) {
                return null;
            }
        }

        function simpanDraf() {
            const data = {
                judul: elJudul.value,
                excerpt: elExcerpt.value,
                konten: elKonten.value,
                kategori: elKategori.value,
                tags: ambilTagTerpilih(),
                savedAt: new Date().toISOString(),
            };
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
                const jam = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                elStatus.textContent = 'Tersimpan otomatis pukul ' + jam;
                elStatus.classList.add('tersimpan');
            } catch (e) {
                // abaikan diam-diam
            }
        }

        function hapusDraf() {
            localStorage.removeItem(STORAGE_KEY);
        }

        function pulihkanDraf(data) {
            elJudul.value   = data.judul || '';
            elExcerpt.value = data.excerpt || '';
            elKonten.value  = data.konten || '';
            if (data.kategori) elKategori.value = data.kategori;
            if (Array.isArray(data.tags)) {
                document.querySelectorAll('.tag-checkbox').forEach(cb => {
                    cb.checked = data.tags.includes(cb.value);
                });
            }
            elAlert.classList.add('d-none');
        }

        let timer = null;
        function jadwalkanSimpan() {
            clearTimeout(timer);
            timer = setTimeout(simpanDraf, 800);
        }

        [elJudul, elExcerpt, elKonten, elKategori].forEach(el => {
            el.addEventListener('input', jadwalkanSimpan);
            el.addEventListener('change', jadwalkanSimpan);
        });
        document.querySelectorAll('.tag-checkbox').forEach(cb => {
            cb.addEventListener('change', jadwalkanSimpan);
        });

        if (!ADALAH_POST) {
            const draf = bacaDraf();
            if (draf && (draf.judul || draf.konten)) {
                const waktu = draf.savedAt ? new Date(draf.savedAt).toLocaleString('id-ID') : '';
                elAlertWaktu.textContent = waktu;
                elAlert.classList.remove('d-none');
                elAlert.classList.add('d-flex');
            }
        }

        btnPulihkan.addEventListener('click', () => {
            const draf = bacaDraf();
            if (draf) pulihkanDraf(draf);
        });

        btnBuang.addEventListener('click', () => {
            hapusDraf();
            elAlert.classList.add('d-none');
        });

        document.getElementById('formBerita').addEventListener('submit', () => {
            hapusDraf();
        });

        if (new URLSearchParams(window.location.search).get('sukses')) {
            hapusDraf();
        }
    })();
</script>

</body>
</html>

<?php include '../footer.php'; ?>