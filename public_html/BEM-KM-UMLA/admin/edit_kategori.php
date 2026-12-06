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
// VALIDASI PARAMETER & AMBIL DATA KATEGORI
// ==========================================
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: kategori.php?error=id_invalid');
    exit;
}
$id_term = (int) $_GET['id'];

$stmtKategori = $conn->prepare("SELECT * FROM bem_term WHERE id_term = ? AND tipe = 'kategori'");
$stmtKategori->bind_param('i', $id_term);
$stmtKategori->execute();
$kategoriLama = $stmtKategori->get_result()->fetch_assoc();

if (!$kategoriLama) {
    header('Location: kategori.php?error=not_found');
    exit;
}

$errors = [];
const MAKS_UKURAN_GAMBAR = 300 * 1024; // 300 KB

if (!function_exists('buatSlug')) {
    function buatSlug($string)
    {
        $slug = strtolower(trim($string));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
    }
}

// Slug unik lintas bem_term, mengecualikan kategori ini sendiri
function slugUnikTermEdit($conn, $slug, $id_term_saat_ini)
{
    $slugAsli = $slug;
    $i        = 1;
    while (true) {
        $stmt = $conn->prepare("SELECT id_term FROM bem_term WHERE slug = ? AND id_term != ? LIMIT 1");
        $stmt->bind_param('si', $slug, $id_term_saat_ini);
        $stmt->execute();
        $hasil = $stmt->get_result();
        if ($hasil->num_rows === 0) {
            return $slug;
        }
        $slug = $slugAsli . '-' . $i;
        $i++;
    }
}

// Nilai default form dari data lama
$nama_term = $kategoriLama['nama_term'];
$deskripsi = $kategoriLama['deskripsi'];
$urutan    = $kategoriLama['urutan'];
$is_active = $kategoriLama['is_active'];

// ==========================================
// PROSES SIMPAN PERUBAHAN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama_term = trim($_POST['nama_term'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $urutan    = isset($_POST['urutan']) ? (int) $_POST['urutan'] : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($nama_term === '') {
        $errors[] = 'Nama kategori wajib diisi.';
    }

    // ---------- Gambar baru (opsional) ----------
    $namaFileGambarBaru = null;
    $gantiGambar        = false;

    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Terjadi kesalahan saat mengunggah gambar.';
        } elseif ($_FILES['gambar']['size'] > MAKS_UKURAN_GAMBAR) {
            $errors[] = 'Ukuran gambar melebihi batas maksimal 300 KB.';
        } else {
            $tipeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'];
            $tipeFile      = mime_content_type($_FILES['gambar']['tmp_name']);

            if (!in_array($tipeFile, $tipeDiizinkan, true)) {
                $errors[] = 'Format gambar harus JPG, PNG, atau WEBP.';
            } else {
                $ekstensi           = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
                $namaFileGambarBaru = 'kategori-' . uniqid() . '.' . strtolower($ekstensi);
                $tujuanUpload       = __DIR__ . '/uploads/' . $namaFileGambarBaru;

                if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $tujuanUpload)) {
                    $errors[] = 'Gagal menyimpan file gambar baru ke server.';
                    $namaFileGambarBaru = null;
                } else {
                    $gantiGambar = true;
                }
            }
        }
    }

    if (empty($errors)) {
        $slug        = slugUnikTermEdit($conn, buatSlug($nama_term), $id_term);
        $gambarFinal = $gantiGambar ? $namaFileGambarBaru : $kategoriLama['gambar'];

        $stmt = $conn->prepare(
            "UPDATE bem_term SET nama_term = ?, slug = ?, deskripsi = ?, gambar = ?, urutan = ?, is_active = ? WHERE id_term = ?"
        );
        $stmt->bind_param('ssssiii', $nama_term, $slug, $deskripsi, $gambarFinal, $urutan, $is_active, $id_term);

        if ($stmt->execute()) {

            // Kalau ganti gambar, hapus file lama dari disk
            if ($gantiGambar && !empty($kategoriLama['gambar'])) {
                $pathLama = __DIR__ . '/uploads/' . $kategoriLama['gambar'];
                if (file_exists($pathLama)) {
                    @unlink($pathLama);
                }
            }

            header('Location: kategori.php?sukses=edit');
            exit;
        } else {
            $errors[] = 'Gagal menyimpan perubahan ke database.';
        }
    }
}

$active_page = 'kategori';
$page_title  = 'Edit Kategori';
$breadcrumb  = ['Home' => '#', 'Kategori' => 'kategori.php', 'Edit Kategori' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-pencil-square"></i> <?php echo $page_title; ?>
        </h1>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?php echo htmlspecialchars($e); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="row g-4">

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Kategori</label>
                            <input type="text" name="nama_term" class="form-control" required
                                   value="<?php echo htmlspecialchars($nama_term); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Deskripsi (opsional)</label>
                            <textarea name="deskripsi" class="form-control" rows="3"><?php echo htmlspecialchars($deskripsi ?? ''); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Urutan</label>
                            <input type="number" name="urutan" class="form-control" style="max-width:150px;"
                                   value="<?php echo (int) $urutan; ?>">
                            <div class="form-text">Angka lebih kecil tampil lebih dulu di navbar.</div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active"
                                   <?php echo $is_active ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">Aktif (tampil di navbar &amp; situs publik)</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <label class="form-label fw-semibold d-block mb-2">Gambar Kategori</label>
                        <?php if (!empty($kategoriLama['gambar'])): ?>
                            <img src="uploads/<?php echo htmlspecialchars($kategoriLama['gambar']); ?>" class="img-fluid rounded mb-2" alt="Gambar kategori saat ini">
                            <p class="text-muted mb-2" style="font-size:12px;">Gambar saat ini. Upload file baru untuk menggantinya.</p>
                        <?php else: ?>
                            <p class="text-muted mb-2" style="font-size:13px;">Belum ada gambar.</p>
                        <?php endif; ?>
                        <input type="file" name="gambar" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG / PNG / WEBP — maks 300 KB. Kosongkan jika tidak ingin mengganti.</div>
                    </div>
                </div>
            </div>

        </div>

        <div class="mt-3">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Simpan Perubahan
            </button>
            <a href="kategori.php" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i> Batal
            </a>
        </div>
    </form>

</div>

<?php
include 'footer.php';
?>