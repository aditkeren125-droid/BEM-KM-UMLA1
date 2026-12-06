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

$errors = [];

if (!function_exists('buatSlug')) {
    function buatSlug($string)
    {
        $slug = strtolower(trim($string));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
    }
}

// Slug unik lintas bem_term (kategori & tag berbagi 1 kolom slug yang sama di tabel ini)
function slugUnikTerm($conn, $slug)
{
    $slugAsli = $slug;
    $i        = 1;
    while (true) {
        $stmt = $conn->prepare("SELECT id_term FROM bem_term WHERE slug = ? LIMIT 1");
        $stmt->bind_param('s', $slug);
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
// PROSES SIMPAN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama_term = trim($_POST['nama_term'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $urutan    = isset($_POST['urutan']) ? (int) $_POST['urutan'] : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($nama_term === '') {
        $errors[] = 'Nama tag wajib diisi.';
    }

    if (empty($errors)) {
        $slug = slugUnikTerm($conn, buatSlug($nama_term));

        $stmt = $conn->prepare(
            "INSERT INTO bem_term (nama_term, slug, tipe, deskripsi, urutan, is_active)
             VALUES (?, ?, 'tag', ?, ?, ?)"
        );
        $stmt->bind_param('sssii', $nama_term, $slug, $deskripsi, $urutan, $is_active);

        if ($stmt->execute()) {
            header('Location: tag.php?sukses=tambah');
            exit;
        } else {
            $errors[] = 'Gagal menyimpan tag ke database.';
        }
    }

    // Kalau error, simpan input tadi biar form tidak kosong lagi
    $inputLama = ['nama_term' => $nama_term, 'deskripsi' => $deskripsi, 'urutan' => $urutan, 'is_active' => $is_active];
}

$active_page = 'tag';
$page_title  = 'Tambah Tag';
$breadcrumb  = ['Home' => '#', 'Tag Berita' => 'tag.php', 'Tambah Tag' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-tag"></i> <?php echo $page_title; ?>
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

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Tag</label>
                    <input type="text" name="nama_term" class="form-control" required
                           value="<?php echo htmlspecialchars($inputLama['nama_term'] ?? ''); ?>">
                    <div class="form-text">Slug akan dibuat otomatis dari nama tag ini.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Deskripsi (opsional)</label>
                    <textarea name="deskripsi" class="form-control" rows="3"><?php echo htmlspecialchars($inputLama['deskripsi'] ?? ''); ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Urutan</label>
                    <input type="number" name="urutan" class="form-control" style="max-width:150px;"
                           value="<?php echo htmlspecialchars($inputLama['urutan'] ?? 0); ?>">
                    <div class="form-text">Angka lebih kecil tampil lebih dulu.</div>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active"
                           <?php echo (!isset($inputLama) || $inputLama['is_active']) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="is_active">Aktif</label>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Simpan Tag
                </button>
                <a href="tag.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Batal
                </a>
            </form>
        </div>
    </div>

</div>

<?php
include 'footer.php';
?>